<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class WebhookSourceResource extends JsonResource
{
	public function toArray($request)
	{
		return [
			'id' => $this->id,
			'source_key' => $this->source_key,
			'source_type' => $this->source_type,
			'name' => $this->name,
			'is_active' => $this->is_active,
			'created_at' => $this->created_at,
			'updated_at' => $this->updated_at,
		];
	}
}
