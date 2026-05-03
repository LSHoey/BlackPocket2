<?php

namespace App\Listeners;

use App\Events\NotificationCreated;
use Illuminate\Support\Facades\DB;

class UpdateSubscriberStats
{
	public function handle(NotificationCreated $event)
	{
		$notification = $event->notification;
		if (! $notification->subscriber_id) {
			return;
		}

		$notification->subscriber()->update([
			'notification_count' => DB::raw('notification_count + 1'),
			'last_notified_at' => now(),
		]);
	}
}
