<?php

namespace App\Pipeline\Handlers;

use App\Pipeline\Handler;
use App\Pipeline\HandlerState;
use App\AlertMetrics\SubscriberResolver;
use App\Models\Project;
use App\Models\WebhookSource;
use Illuminate\Support\Facades\Log;

class SubscriberMatchHandler extends Handler
{
	private SubscriberResolver $resolver;
	public function __construct(
		Project $project,
		WebhookSource $source,
		array $payload,
		SubscriberResolver $resolver
	) {
		parent::__construct($project, $source, $payload);
		$this->resolver = $resolver;
	}
	public function handle(): string
	{
		try {
			// Use the legacy SubscriberResolver to find or create subscriber
			// It handles concurrent requests with cache locking to prevent duplicates
			$subscriber = $this->resolver->resolve(
				$this->project->id,
				['payload' => $this->payload]
			);
			if (!$subscriber) {
				Log::warning('SubscriberResolver could not resolve subscriber from payload', [
					'project_id' => $this->project->id,
					'payload' => $this->payload,
				]);
				return HandlerState::QUIT;
			}

			// Store subscriber in payload for downstream handlers

			Log::info('Subscriber resolved for alert processing', [
				'subscriber_id' => $subscriber->id,
				'project_id' => $this->project->id,
			]);

			$this->payload['_subscriber'] = $subscriber;

			return HandlerState::CONTINUE;
		} catch (\Exception $e) {
			Log::error('SubscriberMatchHandler failed', [
				'project_id' => $this->project->id,
				'error' => $e->getMessage(),
			]);
			return HandlerState::QUIT;
		}
	}
}
