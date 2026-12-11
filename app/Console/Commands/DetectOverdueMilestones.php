<?php

namespace App\Console\Commands;

use App\Models\Milestone;
use App\Models\Task;
use Illuminate\Console\Command;

class DetectOverdueMilestones extends Command
{
    protected $signature = 'milestones:detect-overdue';
    protected $description = 'Flag milestones and tasks past their due date that are not finished';

    public function handle(): int
    {
        $today = now()->toDateString();

        // Milestones
        $flaggedMilestones = Milestone::where('status', '!=', 'completed')
            ->whereDate('due_date', '<', $today)
            ->where('is_overdue', false)
            ->update(['is_overdue' => true]);

        $clearedMilestones = Milestone::where('is_overdue', true)
            ->where(function ($q) use ($today) {
                $q->where('status', 'completed')
                  ->orWhereDate('due_date', '>=', $today);
            })
            ->update(['is_overdue' => false]);

        // Tasks
        $flaggedTasks = Task::where('status', '!=', 'done')
            ->whereDate('due_date', '<', $today)
            ->where('is_overdue', false)
            ->update(['is_overdue' => true]);

        $clearedTasks = Task::where('is_overdue', true)
            ->where(function ($q) use ($today) {
                $q->where('status', 'done')
                  ->orWhereDate('due_date', '>=', $today);
            })
            ->update(['is_overdue' => false]);

        $this->info("Milestones flagged: {$flaggedMilestones}, cleared: {$clearedMilestones}");
        $this->info("Tasks flagged: {$flaggedTasks}, cleared: {$clearedTasks}");

        return self::SUCCESS;
    }
}