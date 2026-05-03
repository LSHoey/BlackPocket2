<?php

namespace App\Pipeline;

use App\Models\Project;
use App\Models\WebhookSource;

class Pipeline
{
	protected array $handlers = [];
	protected Project $project;
	protected WebhookSource $source;
	protected array $payload;

	public function __construct(Project $project, WebhookSource $source, array $payload)
	{
		$this->project = $project;
		$this->source = $source;
		$this->payload = $payload;
	}

	public function pipe(string $handlerClass): self
	{
		$this->handlers[] = $handlerClass;
		return $this;
	}

	public function execute(): array
	{
		foreach ($this->handlers as $handlerClass) {
			$handler = app($handlerClass, [
				'project' => $this->project,
				'source'  => $this->source,
				'payload' => $this->payload,
			]);

			$state = $handler->handle();

			$this->payload = $handler->getPayload();
			if ($state === HandlerState::QUIT) {
				break;
			}

			if ($state === HandlerState::SKIP_TO_DISPATCH) {
				break;
			}
		}

		return $this->payload;
	}
}
