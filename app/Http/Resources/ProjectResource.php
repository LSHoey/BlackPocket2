<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProjectResource extends JsonResource
{
	public function toArray($request)
	{
		return [
			'id' => $this->id,
			'uuid' => $this->uuid,
			'name' => $this->name,
			'description' => $this->description,
			'created_at' => $this->created_at,
			'updated_at' => $this->updated_at,
			'subscribers' => $this->whenLoaded('subscribers', function () {
				return SubscriberResource::collection($this->subscribers);
			}),
			'alert_rules' => $this->whenLoaded('alertRules', function () {
				return $this->alertRules;
			}),
			'webhook_sources' => $this->whenLoaded('webhookSources', function () {
				return $this->webhookSources;
			}),
		];
	}
}
