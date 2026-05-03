<?php

namespace App\Listeners;

use App\Events\NotificationCreated;

class CheckEscalation
{
	protected $escalationThreshold = 5;
	protected $windowMinutes = 60;

	public function handle(NotificationCreated $event)
	{
		$notification = $event->notification;
		if (! $notification->subscriber_id) {
			return;
		}
		if (!$notification->subscriber) return;
		$subscriber = $notification->subscriber;
		$count = $subscriber->notification_count;

		if ($count >= $this->escalationThreshold) {
			$notification->update(['status' => 'escalated']);
		}
	}
}
