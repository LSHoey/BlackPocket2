<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Notification;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Log;

class SendNotification implements ShouldQueue, ShouldBeUnique
{
	use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	public $tries = 3;
	public $backoff = [30, 120, 600];

	public function __construct(protected Notification $notification) {}

	public function handle(): void
	{
		try {
			$notification = $this->notification;

			if ($notification->channel === 'email') {
				$this->sendEmail($notification);
			} else if ($notification->channel === 'webhook') {
				$this->sendWebhook($notification);
			} else {
				throw new \RuntimeException("Unsupported channel: {$notification->channel}");
			}

			$notification->update([
				'status' => 'sent',
				'sent_at' => now(),
			]);
		} catch (\Exception $e) {
			Log::error('SendNotification failed', [
				'notification_id' => $this->notification->id,
				'error' => $e->getMessage(),
			]);
			throw $e;
		}
	}

	public function failed(\Throwable $e): void
	{
		$this->notification->update(['status' => 'failed']);

		Log::critical('SendNotification permanently failed', [
			'notification_id' => $this->notification->id,
			'error' => $e->getMessage(),
		]);
	}

	protected function sendEmail(Notification $notification): void
	{
		// stub: integrate with Mail facade
		Log::info('Email sent', [
			'notification_id' => $notification->id,
			'subscriber_email' => $notification->subscriber->email,
		]);
	}

	protected function sendWebhook(Notification $notification): void
	{
		// stub: post to webhook URL
		Log::info('Webhook sent', [
			'notification_id' => $notification->id,
		]);
	}

	public function uniqueId(): string
	{
		return "notification:{$this->notification->id}";
	}
}
