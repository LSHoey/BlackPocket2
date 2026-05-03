<?php

namespace App\Pipeline;

use App\Models\Project;
use App\Models\WebhookSource;

abstract class Handler
{
	protected Project $project;
	protected WebhookSource $source;
	protected array $payload;

	public function __construct(Project $project, WebhookSource $source, array $payload)
	{
		$this->project = $project;
		$this->source = $source;
		$this->payload = $payload;
	}

	public function getPayload(): array
	{
		return $this->payload;
	}

	abstract public function handle(): string;
}
