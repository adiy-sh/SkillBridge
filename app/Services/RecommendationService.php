<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\SavedSearch;
use App\Models\User;
use Illuminate\Support\Collection;

class RecommendationService
{
    public function __construct(private readonly ScoringHelper $scoringHelper)
    {
    }

    /**
     * Recommend top 20 open, non-expired projects for a freelancer.
     *
     * @return array{
     *     has_skills: bool,
     *     total_candidates: int,
     *     recommendations: Collection<int, array<string, mixed>>
     * }
     */
    public function recommendForFreelancer(User $freelancer, ?float $minScore = null): array
    {
        $freelancer->loadMissing(['freelancerProfile', 'userSkills.skill']);

        if ($freelancer->userSkills->isEmpty()) {
            return [
                'has_skills'       => false,
                'total_candidates' => 0,
                'recommendations'  => collect(),
            ];
        }

        $weights          = config('skillbridge.recommendation_weights');
        $profile          = $freelancer->freelancerProfile;
        $yearsExperience  = $profile?->years_experience ?? 0;
        $availability     = $profile?->availability;
        $userSkillsById   = $freelancer->userSkills->keyBy('skill_id');

        // Load past interactions once (proposals + saved searches) — no queries inside the scoring loop.
        $proposals = Proposal::query()
            ->where('freelancer_id', $freelancer->id)
            ->with('project:id,category,work_arrangement')
            ->get();

        $savedSearches = SavedSearch::query()
            ->where('user_id', $freelancer->id)
            ->get(['id', 'criteria']);

        // Exclude every project the freelancer has ANY proposal on (all statuses, including
        // withdrawn and rejected), because proposals has a unique(project_id, freelancer_id) index.
        $appliedProjectIds = $proposals->pluck('project_id')->unique()->all();

        $history = $this->buildInteractionHistory($proposals, $savedSearches);

        $candidates = Project::open()
            ->where(function ($q): void {
                $q->whereNull('deadline')
                  ->orWhereDate('deadline', '>=', now()->toDateString());
            })
            ->when($appliedProjectIds !== [], fn ($q) => $q->whereNotIn('id', $appliedProjectIds))
            ->with(['client:id,name', 'skills'])
            ->get();

        if ($candidates->isEmpty()) {
            return [
                'has_skills'       => true,
                'total_candidates' => 0,
                'recommendations'  => collect(),
            ];
        }

        $scored = $candidates->map(function (Project $project) use ($userSkillsById, $yearsExperience, $availability, $history, $weights) {
            $reasons = [];

            // 1. Skill overlap (45): required skills scaled by proficiency; neutral 0.5 when none required.
            $requiredSkills = $project->skills->keyBy('id');
            if ($requiredSkills->isEmpty()) {
                $skillsRatio = 0.5;
                $reasons[]   = 'No specific skills required (neutral skill fit)';
            } else {
                $overlap     = $this->scoringHelper->skillOverlap($requiredSkills, $userSkillsById);
                $skillsRatio = $overlap['matched_count'] === 0 ? 0.0 : $overlap['ratio'];
                if ($overlap['matched_count'] > 0) {
                    $reasons[] = "You have {$overlap['matched_count']} of {$requiredSkills->count()} required skills";
                }
            }

            // 2. Category (15): full credit if category matches past proposals or saved searches; neutral 0.5 if no history.
            $categoryRatio = $this->scoreCategory($project->category, $history, $reasons);

            // 3. Experience fit (15): same mapping as MatchingService via ScoringHelper.
            $experienceRatio = $this->scoringHelper->experienceFit($yearsExperience, $project->experience_level);
            if ($project->experience_level && $experienceRatio >= 1.0) {
                $expLabel  = config('skillbridge.experience_levels')[$project->experience_level] ?? $project->experience_level;
                $reasons[] = "Matches {$expLabel} experience level";
            }

            // 4. Deadline fit (10): no deadline is neutral; otherwise days left paired with availability.
            $deadlineRatio = $this->scoreDeadline($project, $availability);

            // 5. Past interactions (15): boost for categories/arrangements from proposals & saved searches (accepted = 2x), capped.
            $interactionsRatio = $this->scoreInteractions($project, $history, $reasons);

            $breakdown = [
                'skills'       => round($skillsRatio * $weights['skills'], 1),
                'category'     => round($categoryRatio * $weights['category'], 1),
                'experience'   => round($experienceRatio * $weights['experience'], 1),
                'deadline'     => round($deadlineRatio * $weights['deadline'], 1),
                'interactions' => round($interactionsRatio * $weights['interactions'], 1),
            ];

            return [
                'project'     => $project,
                'total_score' => round(array_sum($breakdown), 1),
                'breakdown'   => $breakdown,
                'reasons'     => array_values(array_unique($reasons)),
            ];
        });

        $sorted = $scored->sort(function (array $a, array $b) {
            if ($a['total_score'] !== $b['total_score']) {
                return $b['total_score'] <=> $a['total_score'];
            }
            if ($a['breakdown']['skills'] !== $b['breakdown']['skills']) {
                return $b['breakdown']['skills'] <=> $a['breakdown']['skills'];
            }

            return $a['project']->id <=> $b['project']->id;
        })->values();

        $filtered = $minScore !== null
            ? $sorted->filter(fn (array $entry) => $entry['total_score'] >= $minScore)->values()
            : $sorted;

        return [
            'has_skills'       => true,
            'total_candidates' => $sorted->count(),
            'recommendations'  => $filtered->take(20)->values(),
        ];
    }

    /**
     * Build category & work-arrangement interaction weights from proposals and saved searches.
     * Accepted proposals add 2 points; other proposals and saved searches add 1 point.
     *
     * @return array{
     *     has_category_history: bool,
     *     proposal_categories: array<string, int>,
     *     search_categories: array<string, int>,
     *     arrangements: array<string, int>
     * }
     */
    private function buildInteractionHistory(Collection $proposals, Collection $savedSearches): array
    {
        $proposalCategories = [];
        $searchCategories   = [];
        $arrangements       = [];

        foreach ($proposals as $proposal) {
            $weight = $proposal->status === 'accepted' ? 2 : 1;
            $cat    = $proposal->project?->category;
            $arr    = $proposal->project?->work_arrangement;

            if ($cat) {
                $proposalCategories[$cat] = ($proposalCategories[$cat] ?? 0) + $weight;
            }
            if ($arr) {
                $arrangements[$arr] = ($arrangements[$arr] ?? 0) + $weight;
            }
        }

        foreach ($savedSearches as $search) {
            $criteria = $search->criteria ?? [];
            if (! empty($criteria['category'])) {
                $cat = $criteria['category'];
                $searchCategories[$cat] = ($searchCategories[$cat] ?? 0) + 1;
            }
            if (! empty($criteria['work_arrangement'])) {
                $arr = $criteria['work_arrangement'];
                $arrangements[$arr] = ($arrangements[$arr] ?? 0) + 1;
            }
        }

        return [
            'has_category_history' => $proposalCategories !== [] || $searchCategories !== [],
            'proposal_categories'  => $proposalCategories,
            'search_categories'    => $searchCategories,
            'arrangements'         => $arrangements,
        ];
    }

    /**
     * Category: 1.0 if project category matches past proposal or saved search categories;
     * 0.5 neutral if freelancer has no category history at all; otherwise 0.0.
     *
     * @param  list<string>  $reasons
     */
    private function scoreCategory(?string $category, array $history, array &$reasons): float
    {
        if (! $history['has_category_history']) {
            return 0.5;
        }

        if (! $category) {
            return 0.0;
        }

        $inProposals = isset($history['proposal_categories'][$category]);
        $inSearches  = isset($history['search_categories'][$category]);

        if ($inProposals || $inSearches) {
            $label     = config('skillbridge.categories')[$category] ?? $category;
            $reasons[] = $inProposals
                ? "You applied to {$label} projects before"
                : "Matches your saved search category ({$label})";

            return 1.0;
        }

        return 0.0;
    }

    /**
     * Deadline fit:
     * - No deadline -> 0.5 neutral.
     * - Tight deadlines (<= 7 days) suit full_time (1.0) better than contract (0.7) or part_time (0.35).
     * - Medium deadlines (8–21 days) suit contract (1.0), full_time (0.85), part_time (0.7).
     * - Long deadlines (> 21 days) suit part_time (1.0), contract (0.85), full_time (0.7).
     * - Unset availability -> 0.5 neutral.
     */
    private function scoreDeadline(Project $project, ?string $availability): float
    {
        if (! $project->deadline || ! $availability) {
            return 0.5;
        }

        $daysLeft = (int) now()->startOfDay()->diffInDays($project->deadline->copy()->startOfDay(), false);

        if ($daysLeft <= 7) {
            return match ($availability) {
                'full_time' => 1.0,
                'contract'  => 0.7,
                'part_time' => 0.35,
                default     => 0.5,
            };
        }

        if ($daysLeft <= 21) {
            return match ($availability) {
                'contract'  => 1.0,
                'full_time' => 0.85,
                'part_time' => 0.7,
                default     => 0.5,
            };
        }

        return match ($availability) {
            'part_time' => 1.0,
            'contract'  => 0.85,
            'full_time' => 0.7,
            default     => 0.5,
        };
    }

    /**
     * Past interactions: sum category + work_arrangement points from proposals (accepted=2, other=1)
     * and saved searches (1), capped at 4 points so history boosts without dominating skill fit.
     *
     * @param  list<string>  $reasons
     */
    private function scoreInteractions(Project $project, array $history, array &$reasons): float
    {
        $points = 0;

        if ($project->category) {
            $points += ($history['proposal_categories'][$project->category] ?? 0);
            $points += ($history['search_categories'][$project->category] ?? 0);
        }

        if ($project->work_arrangement && isset($history['arrangements'][$project->work_arrangement])) {
            $points += $history['arrangements'][$project->work_arrangement];
            $arrLabel  = config('skillbridge.work_arrangements')[$project->work_arrangement] ?? $project->work_arrangement;
            $reasons[] = "Matches your preferred arrangement ({$arrLabel})";
        }

        return min(1.0, $points / 4);
    }
}
