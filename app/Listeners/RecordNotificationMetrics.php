<?php

namespace App\Listeners;

use App\Events\NotificationCreated;
use App\AlertMetrics\MetricsAggregator;
use Illuminate\Support\Facades\Log;

class RecordNotificationMetrics
{
    public function __construct(protected MetricsAggregator $metricsAggregator) {}

    public function handle(NotificationCreated $event): void
    {
        try {
            $this->metricsAggregator->recordAlert($event->notification->id);
        } catch (\Exception $e) {
            Log::warning('Failed to record notification metrics', [
                'notification_id' => $event->notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
