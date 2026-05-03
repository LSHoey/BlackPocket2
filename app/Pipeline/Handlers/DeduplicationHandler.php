<?php

namespace App\Pipeline\Handlers;

use App\Pipeline\Handler;
use App\Pipeline\HandlerState;
use Illuminate\Support\Facades\Cache;

class DeduplicationHandler extends Handler
{
	public function handle(): string
	{
		$hash = $this->eventHash();
		$cacheKey = "webhook_event:{$this->project->id}:{$hash}";

		if (Cache::has($cacheKey)) {
			return HandlerState::QUIT;
		}

		Cache::put($cacheKey, true, now()->addMinutes(5));

		return HandlerState::CONTINUE;
	}

	private function eventHash(): string
	{
		return md5(json_encode($this->payload));
	}
}
