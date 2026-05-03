<?php

namespace App\Listeners;

use App\Events\NotificationCreated;
use App\AlertMetrics\DigestScheduler;
use Illuminate\Support\Facades\Log;

class ScheduleDigestOnNotification
{
    public function __construct(protected DigestScheduler $digestScheduler) {}

    public function handle(NotificationCreated $event): void
    {
        try {
            $notification = $event->notification;

            // Schedule digests for this notification's project and date
            $this->digestScheduler->scheduleDigests(
                projectId: $notification->project_id,
                date: $notification->created_at->toDateString(),
                digestType: 'daily'
            );
        } catch (\Exception $e) {
            Log::warning('Failed to schedule digest on notification', [
                'notification_id' => $event->notification->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
