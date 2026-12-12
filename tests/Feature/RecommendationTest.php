<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\SavedSearch;
use App\Models\Skill;
use App\Models\User;
use App\Models\UserSkill;
use App\Services\RecommendationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecommendationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recommendations_page_requires_freelancer_role(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client     = User::factory()->create(['role' => 'client']);

        $this->get(route('recommendations.index'))->assertRedirect('/login');
        $this->actingAs($client)->get(route('recommendations.index'))->assertForbidden();
        $this->actingAs($freelancer)->get(route('recommendations.index'))->assertOk();
    }

    public function test_cold_start_shows_helpful_message_when_freelancer_has_no_skills(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $this->actingAs($freelancer)
            ->get(route('recommendations.index'))
            ->assertOk()
            ->assertSee('Add your skills to get personalized project recommendations')
            ->assertSee(route('freelancer.profile.edit'), false);
    }

    public function test_empty_states_for_no_open_projects_and_min_score_filter(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client     = User::factory()->create(['role' => 'client']);
        $php        = Skill::create(['name' => 'PHP', 'category' => 'Web Development']);

        UserSkill::create(['user_id' => $freelancer->id, 'skill_id' => $php->id, 'proficiency' => 3]);

        // Empty state (b): no open projects
        $this->actingAs($freelancer)
            ->get(route('recommendations.index'))
            ->assertOk()
            ->assertSee('No open projects are currently available to recommend');

        // Add one open project, then filter with min_score=99 -> empty state (c)
        Project::create([
            'client_id' => $client->id,
            'title'     => 'Small Task',
            'status'    => 'open',
        ]);

        $this->actingAs($freelancer)
            ->get(route('recommendations.index', ['min_score' => 99]))
            ->assertOk()
            ->assertSee('No recommendations meet your minimum score');
    }

    public function test_closed_expired_and_already_applied_projects_are_excluded(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $laravel    = Skill::create(['name' => 'Laravel', 'category' => 'Web Development']);

        UserSkill::create(['user_id' => $freelancer->id, 'skill_id' => $laravel->id, 'proficiency' => 5]);

        $openValid = Project::create([
            'client_id' => $client->id,
            'title'     => 'Open Valid Project',
            'deadline'  => now()->addDays(10)->toDateString(),
            'status'    => 'open',
        ]);

        Project::create([
            'client_id' => $client->id,
            'title'     => 'Closed Project',
            'deadline'  => now()->addDays(10)->toDateString(),
            'status'    => 'closed',
        ]);

        Project::create([
            'client_id' => $client->id,
            'title'     => 'Expired Project',
            'deadline'  => now()->subDay()->toDateString(),
            'status'    => 'open',
        ]);

        $withdrawnProject = Project::create([
            'client_id' => $client->id,
            'title'     => 'Withdrawn Proposal Project',
            'deadline'  => now()->addDays(10)->toDateString(),
            'status'    => 'open',
        ]);
        Proposal::create([
            'project_id'    => $withdrawnProject->id,
            'freelancer_id' => $freelancer->id,
            'bid_amount'    => 10000,
            'deadline'      => now()->addDays(7)->toDateString(),
            'cover_note'    => 'Applied earlier',
            'status'        => 'withdrawn',
            'last_offer_by' => 'freelancer',
        ]);

        $rejectedProject = Project::create([
            'client_id' => $client->id,
            'title'     => 'Rejected Proposal Project',
            'deadline'  => now()->addDays(10)->toDateString(),
            'status'    => 'open',
        ]);
        Proposal::create([
            'project_id'    => $rejectedProject->id,
            'freelancer_id' => $freelancer->id,
            'bid_amount'    => 10000,
            'deadline'      => now()->addDays(7)->toDateString(),
            'cover_note'    => 'Rejected earlier',
            'status'        => 'rejected',
            'last_offer_by' => 'freelancer',
        ]);

        $result = app(RecommendationService::class)->recommendForFreelancer($freelancer);

        $this->assertCount(1, $result['recommendations']);
        $this->assertSame($openValid->id, $result['recommendations'][0]['project']->id);
    }

    public function test_recommendation_service_ranks_projects_with_known_inputs_and_neutral_no_skills(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $laravel    = Skill::create(['name' => 'Laravel', 'category' => 'Web Development']);
        $vue        = Skill::create(['name' => 'Vue.js', 'category' => 'Web Development']);
        $python     = Skill::create(['name' => 'Python', 'category' => 'Data Science']);

        FreelancerProfile::create([
            'user_id'          => $freelancer->id,
            'availability'     => 'full_time',
            'years_experience' => 5,
        ]);
        UserSkill::create(['user_id' => $freelancer->id, 'skill_id' => $laravel->id, 'proficiency' => 5]);
        UserSkill::create(['user_id' => $freelancer->id, 'skill_id' => $vue->id, 'proficiency' => 4]);

        // Best match: requires Laravel + Vue, senior, tight deadline suits full_time
        $best = Project::create([
            'client_id'        => $client->id,
            'title'            => 'Best Match Portal',
            'budget'           => 65000,
            'deadline'         => now()->addDays(5)->toDateString(),
            'category'         => 'web_development',
            'experience_level' => 'senior',
            'work_arrangement' => 'remote',
            'status'           => 'open',
        ]);
        $best->skills()->sync([
            $laravel->id => ['min_proficiency' => 4],
            $vue->id     => ['min_proficiency' => 3],
        ]);

        // Neutral skills project: no required skills -> 0.5 * 45 = 22.5
        $neutral = Project::create([
            'client_id'        => $client->id,
            'title'            => 'General Task',
            'budget'           => 15000,
            'experience_level' => 'mid',
            'status'           => 'open',
        ]);

        // Poor match: requires Python (0 skill overlap)
        $poor = Project::create([
            'client_id'        => $client->id,
            'title'            => 'Python ML Pipeline',
            'budget'           => 80000,
            'experience_level' => 'senior',
            'status'           => 'open',
        ]);
        $poor->skills()->sync([$python->id => ['min_proficiency' => 4]]);

        $result = app(RecommendationService::class)->recommendForFreelancer($freelancer);
        $recs   = $result['recommendations'];

        $this->assertCount(3, $recs);
        $this->assertSame($best->id, $recs[0]['project']->id);
        $this->assertSame($neutral->id, $recs[1]['project']->id);
        $this->assertSame($poor->id, $recs[2]['project']->id);
        $this->assertSame(22.5, $recs[1]['breakdown']['skills']);
        $this->assertSame(0.0, $recs[2]['breakdown']['skills']);

        // Smoke test the page
        $this->actingAs($freelancer)
            ->get(route('recommendations.index'))
            ->assertOk()
            ->assertSee('Best Match Portal')
            ->assertSee('৳65,000')
            ->assertSee('You have 2 of 2 required skills');
    }

    public function test_category_and_interaction_boost_from_past_proposal_and_saved_search(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $figma      = Skill::create(['name' => 'Figma', 'category' => 'Design']);

        FreelancerProfile::create([
            'user_id'          => $freelancer->id,
            'availability'     => 'full_time',
            'years_experience' => 3,
        ]);
        UserSkill::create(['user_id' => $freelancer->id, 'skill_id' => $figma->id, 'proficiency' => 4]);

        // Past accepted proposal in 'design' + 'remote'
        $pastDesign = Project::create([
            'client_id'        => $client->id,
            'title'            => 'Past Design Work',
            'category'         => 'design',
            'work_arrangement' => 'remote',
            'status'           => 'closed',
        ]);
        Proposal::create([
            'project_id'    => $pastDesign->id,
            'freelancer_id' => $freelancer->id,
            'bid_amount'    => 20000,
            'deadline'      => now()->addDays(7)->toDateString(),
            'cover_note'    => 'Done',
            'status'        => 'accepted',
            'last_offer_by' => 'client',
        ]);

        // Saved search in 'marketing'
        SavedSearch::create([
            'user_id'   => $freelancer->id,
            'name'      => 'Marketing Gigs',
            'criteria'  => ['category' => 'marketing'],
            'is_active' => true,
        ]);

        $designCandidate = Project::create([
            'client_id'        => $client->id,
            'title'            => 'New Design Project',
            'category'         => 'design',
            'work_arrangement' => 'remote',
            'status'           => 'open',
        ]);
        $marketingCandidate = Project::create([
            'client_id' => $client->id,
            'title'     => 'New Marketing Project',
            'category'  => 'marketing',
            'status'    => 'open',
        ]);
        $otherCandidate = Project::create([
            'client_id' => $client->id,
            'title'     => 'Unrelated Other Project',
            'category'  => 'other',
            'status'    => 'open',
        ]);

        $recs = app(RecommendationService::class)
            ->recommendForFreelancer($freelancer)['recommendations']
            ->keyBy(fn ($r) => $r['project']->id);

        // Design gets full category (15) + full interactions (15)
        $this->assertSame(15.0, $recs[$designCandidate->id]['breakdown']['category']);
        $this->assertSame(15.0, $recs[$designCandidate->id]['breakdown']['interactions']);
        $this->assertContains('You applied to Design & Creative projects before', $recs[$designCandidate->id]['reasons']);

        // Marketing gets full category (15) from saved search
        $this->assertSame(15.0, $recs[$marketingCandidate->id]['breakdown']['category']);
        $this->assertContains('Matches your saved search category (Marketing & SEO)', $recs[$marketingCandidate->id]['reasons']);

        // Other gets 0 for category and interactions
        $this->assertSame(0.0, $recs[$otherCandidate->id]['breakdown']['category']);
        $this->assertSame(0.0, $recs[$otherCandidate->id]['breakdown']['interactions']);
    }
}
