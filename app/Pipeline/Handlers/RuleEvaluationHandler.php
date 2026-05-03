<?php

namespace App\Pipeline\Handlers;

use App\Pipeline\Handler;
use App\Pipeline\HandlerState;

class RuleEvaluationHandler extends Handler
{
	public function handle(): string
	{
		$sourceType = $this->source->source_type;
		$eventType = $this->payload['event_type'] ?? null;

		$rules = $this->project->alertRules()
			->where('is_active', 1)
			->when(isset($sourceType), function ($q) use ($sourceType) {
				$q->where('source_type', $sourceType);
			})
			->when(isset($eventType), function ($q) use ($eventType) {
				$q->where('event_type', $eventType);
			})
			->get();
		if ($rules->isEmpty()) {
			return HandlerState::QUIT;
		}

		// store matching rules in payload for dispatch handler
		$this->payload['_rules'] = $rules;

		return HandlerState::CONTINUE;
	}
}
