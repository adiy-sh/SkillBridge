<?php

namespace App\Services;

use App\Models\Project;
use App\Models\SavedSearch;
use App\Models\SavedSearchAlert;

class SavedSearchService
{
    public function __construct(
        private readonly ProjectFilterService $filterService,
        private readonly NotificationService $notificationService,
    ) {
    }

    /**
     * Convert stored criteria array into human-readable labels for the UI.
     *
     * @param  array<string, mixed>  $criteria
     * @return list<string>
     */
    public function criteriaSummary(array $criteria): array
    {
        $parts = [];

        if (! empty($criteria['category'])) {
            $label = config('skillbridge.categories')[$criteria['category']] ?? $criteria['category'];
            $parts[] = "Category: {$label}";
        }

        $min = $criteria['budget_min'] ?? null;
        $max = $criteria['budget_max'] ?? null;
        if ($min !== null && $min !== '' && $max !== null && $max !== '') {
            $parts[] = 'Budget: ৳' . number_format((float) $min, 0) . ' – ৳' . number_format((float) $max, 0);
        } elseif ($min !== null && $min !== '') {
            $parts[] = 'Min budget: ৳' . number_format((float) $min, 0);
        } elseif ($max !== null && $max !== '') {
            $parts[] = 'Max budget: ৳' . number_format((float) $max, 0);
        }

        if (! empty($criteria['deadline_before'])) {
            $parts[] = 'Deadline before: ' . $criteria['deadline_before'];
        }

        if (! empty($criteria['experience_level'])) {
            $label = config('skillbridge.experience_levels')[$criteria['experience_level']] ?? $criteria['experience_level'];
            $parts[] = "Experience: {$label}";
        }

        if (! empty($criteria['work_arrangement'])) {
            $label = config('skillbridge.work_arrangements')[$criteria['work_arrangement']] ?? $criteria['work_arrangement'];
            $parts[] = "Arrangement: {$label}";
        }

        if (! empty($criteria['sort']) && $criteria['sort'] !== 'newest') {
            $sortLabels = [
                'budget_desc'  => 'Budget (high to low)',
                'budget_asc'   => 'Budget (low to high)',
                'deadline_asc' => 'Deadline (soonest)',
            ];
            $parts[] = 'Sort: ' . ($sortLabels[$criteria['sort']] ?? $criteria['sort']);
        }

        return $parts !== [] ? $parts : ['All open projects'];
    }

    /**
     * Instantly evaluate all active saved searches against a newly posted open project.
     * Records a saved_search_alerts row before sending so instant and scheduled paths
     * can never alert twice for the same (saved_search, project) pair.
     */
    public function alertForProject(Project $project): int
    {
        if ($project->status !== 'open') {
            return 0;
        }

        $sentCount = 0;

        SavedSearch::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->each(function (SavedSearch $search) use ($project, &$sentCount): void {
                if (! $search->user || ! $search->user->isFreelancer() || $search->user_id === $project->client_id) {
                    return;
                }

                $matches = $this->filterService
                    ->query($search->criteria ?? [])
                    ->whereKey($project->id)
                    ->exists();

                if (! $matches) {
                    return;
                }

                $alreadyAlerted = SavedSearchAlert::where('saved_search_id', $search->id)
                    ->where('project_id', $project->id)
                    ->exists();

                if ($alreadyAlerted) {
                    return;
                }

                SavedSearchAlert::create([
                    'saved_search_id' => $search->id,
                    'project_id'      => $project->id,
                    'created_at'      => now(),
                ]);

                $notification = $this->notificationService->send(
                    $search->user,
                    'saved_searches',
                    "New project matching \"{$search->name}\": {$project->title}",
                    route('projects.show', $project, absolute: false),
                    "saved-search:{$search->id}:project:{$project->id}",
                );

                if ($notification !== null) {
                    $sentCount++;
                }
            });

        return $sentCount;
    }

    /**
     * Evaluate all active saved searches for newly published matching projects
     * and send at most one notification per saved search per run.
     */
    public function sendAlerts(): int
    {
        // Capture run start time before querying so projects created mid-run are not skipped next time.
        $runStartedAt = now();
        $sentCount    = 0;

        SavedSearch::with('user')
            ->where('is_active', true)
            ->orderBy('id')
            ->each(function (SavedSearch $search) use ($runStartedAt, &$sentCount): void {
                if (! $search->user || ! $search->user->isFreelancer()) {
                    return;
                }

                $since    = $search->last_checked_at ?? $search->created_at;
                $criteria = $search->criteria ?? [];

                $matches = $this->filterService
                    ->query($criteria)
                    ->where('client_id', '!=', $search->user_id)
                    ->where('created_at', '>', $since)
                    ->where('created_at', '<=', $runStartedAt)
                    ->whereNotIn(
                        'projects.id',
                        SavedSearchAlert::where('saved_search_id', $search->id)->select('project_id')
                    )
                    ->get();

                if ($matches->isNotEmpty()) {
                    $now = now();
                    foreach ($matches as $project) {
                        SavedSearchAlert::create([
                            'saved_search_id' => $search->id,
                            'project_id'      => $project->id,
                            'created_at'      => $now,
                        ]);
                    }

                    $count = $matches->count();
                    $title = $count === 1
                        ? "New project matching \"{$search->name}\": {$matches->first()->title}"
                        : "{$count} new projects matching \"{$search->name}\"";

                    $url = $count === 1
                        ? route('projects.show', $matches->first(), absolute: false)
                        : route('projects.index', $criteria, absolute: false);

                    $eventKey = "saved-search:{$search->id}:{$matches->max('id')}";

                    $notification = $this->notificationService->send(
                        $search->user,
                        'saved_searches',
                        $title,
                        $url,
                        $eventKey,
                    );

                    if ($notification !== null) {
                        $sentCount++;
                    }
                }

                $search->update(['last_checked_at' => $runStartedAt]);
            });

        return $sentCount;
    }
}
