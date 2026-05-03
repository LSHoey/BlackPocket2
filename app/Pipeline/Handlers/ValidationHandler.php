<?php

namespace App\Pipeline\Handlers;

use App\Pipeline\Handler;
use App\Pipeline\HandlerState;
use Illuminate\Support\Facades\Log;

class ValidationHandler extends Handler
{
	public function handle(): string
	{
		$sourceType = $this->source->source_type ?? 'custom';
		if (!$this->isValidPayload($sourceType)) {
			Log::warning("Invalid webhook payload for source {$sourceType}", [
				'project_id' => $this->project->id,
				'source_id' => $this->source->id,
				'payload' => $this->payload,
			]);
			return HandlerState::QUIT;
		}

		return HandlerState::CONTINUE;
	}

	private function isValidPayload(string $sourceType): bool
	{

		// minimal validation: require event_type and source in payload
		// payload structure validation based on source_type
		switch ($sourceType) {
			case 'github':
				return isset($this->payload['sender']);
			case 'stripe':
				return isset($this->payload['customer']);
			case 'monitoring':
			default:
				return isset($this->payload['contact']);
		}
	}
}
