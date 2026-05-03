<?php

namespace App\Pipeline\Handlers;

use App\Events\NotificationCreated;
use App\Pipeline\Handler;
use App\Pipeline\HandlerState;
use App\Models\Notification;
use App\Jobs\SendNotification;
use Illuminate\Support\Str;

class NotificationDispatchHandler extends Handler
{
	public function handle(): string
	{
		$subscriber = $this->payload['_subscriber'] ?? null;
		$rules = $this->payload['_rules'] ?? [];

		if (!$subscriber || $rules->isEmpty()) {
			return HandlerState::QUIT;
		}

		$notifications = [];
		$created_uuids = [];
		// Prepare all notification records for batch insert
		foreach ($rules as $rule) {
			$uuid = (string) Str::uuid();
			$created_uuids[] = $uuid;
			$notifications[] = [
				'uuid' => $uuid,
				'project_id' => $this->project->id,
				'subscriber_id' => $subscriber->id,
				'alert_rule_id' => $rule->id,
				'channel' => $this->source ? 'webhook' : 'email',
				'subject' => "Alert: {$rule->name}",
				'body' => json_encode($this->payload),
				'payload' => json_encode($this->payload),
				'status' => 'pending',
				'created_at'     => now(),
				'updated_at' => now(),
			];
		}
		// dump($notifications);
		// Batch insert all notifications
		Notification::insert($notifications);
		// Retrieve the inserted notifications to dispatch jobs and fire events
		$created_notifications = Notification::whereIn('uuid', $created_uuids)->get();

		foreach ($created_notifications as $notification) {
			SendNotification::dispatch($notification);
			event(new NotificationCreated($notification));
		}

		return HandlerState::CONTINUE;
	}
}
