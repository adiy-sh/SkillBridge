<?php

namespace App\Listeners;

use App\Events\ProjectPosted;
use App\Services\SavedSearchService;
use Illuminate\Support\Facades\Log;
use Throwable;

class SendInstantSavedSearchAlerts
{
    public function __construct(private readonly SavedSearchService $savedSearchService)
    {
    }

    public function handle(ProjectPosted $event): void
    {
        try {
            $this->savedSearchService->alertForProject($event->project);
        } catch (Throwable $exception) {
            Log::error('Failed to send instant saved search alerts.', [
                'project_id' => $event->project->id,
                'error'      => $exception->getMessage(),
            ]);
        }
    }
}
