<?php

namespace App\Services;

use App\Models\Milestone;
use App\Models\Project;

class ProgressService
{
    private const STATUS_PROGRESS = [
        'pending'     => 0,
        'in_progress' => 50,
        'submitted'   => 90,
        'completed'   => 100,
    ];

    /**
     * A completed milestone is always 100%.
     * If the milestone has tasks, progress is the share of tasks that are done
     * (capped at 90 until the milestone itself is completed).
     * Without tasks, progress comes from the milestone status.
     */
    public function milestoneProgress(Milestone $milestone): int
    {
        if ($milestone->status === 'completed') {
            return 100;
        }

        $total = $milestone->tasks->count();

        if ($total > 0) {
            $done = $milestone->tasks->where('status', 'done')->count();

            return (int) min(90, round($done / $total * 100));
        }

        return self::STATUS_PROGRESS[$milestone->status] ?? 0;
    }

    public function projectProgress(Project $project): int
    {
        $milestones = $project->milestones()->with('tasks')->get();

        if ($milestones->isEmpty()) {
            return 0;
        }

        return (int) round($milestones->avg(fn ($m) => $this->milestoneProgress($m)));
    }
}