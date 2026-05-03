<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;
use App\AlertMetrics\EngagementScorer;

class SubscriberResource extends JsonResource
{
	public function toArray($request)
	{
		$engagementScorer = app(EngagementScorer::class);
		$engagementScore = $engagementScorer->calculateScore($this->id, 'realtime');

		return [
			'id' => $this->id,
			'email' => $this->email,
			'external_id' => $this->external_id,
			'name' => $this->name,
			'notification_count' => $this->notification_count,
			'last_notified_at' => $this->last_notified_at,
			'engagement_score' => $engagementScore,
			'metadata' => $this->metadata,
			'created_at' => $this->created_at,
			'updated_at' => $this->updated_at,
		];
	}
}
