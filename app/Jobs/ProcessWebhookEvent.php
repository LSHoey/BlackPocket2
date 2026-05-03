<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Models\Project;
use App\Models\WebhookSource;
use App\Pipeline\Pipeline;
use App\Pipeline\Handlers\DeduplicationHandler;
use App\Pipeline\Handlers\ValidationHandler;
use App\Pipeline\Handlers\SubscriberMatchHandler;
use App\Pipeline\Handlers\RuleEvaluationHandler;
use App\Pipeline\Handlers\NotificationDispatchHandler;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Support\Facades\Log;

class ProcessWebhookEvent implements ShouldQueue, ShouldBeUnique
{
	use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	public $tries = 3;
	public $backoff = [10, 60, 300];

	public function __construct(
		protected Project $project,
		protected WebhookSource $source,
		protected array $payload
	) {}

	public function handle(): void
	{
		try {
			$pipeline = new Pipeline($this->project, $this->source, $this->payload);

			$pipeline
				->pipe(DeduplicationHandler::class)
				->pipe(ValidationHandler::class)
				->pipe(SubscriberMatchHandler::class)
				->pipe(RuleEvaluationHandler::class)
				->pipe(NotificationDispatchHandler::class)
				->execute();
		} catch (\Exception $e) {
			Log::error('ProcessWebhookEvent failed', [
				'project_id' => $this->project->id,
				'source_id' => $this->source->id,
				'error' => $e->getMessage(),
			]);
			throw $e;
		}
	}

	public function failed(\Throwable $e): void
	{
		Log::critical('ProcessWebhookEvent permanently failed', [
			'project_id' => $this->project->id,
			'source_id' => $this->source->id,
			'error' => $e->getMessage(),
		]);
	}

	public function uniqueId(): string
	{
		$payload = $this->payload;
		ksort($payload);
		return "webhook:{$this->project->id}:{$this->source->id}:" . md5(json_encode($payload));
	}
}
