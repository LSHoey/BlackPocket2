<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\WebhookSource;
use Illuminate\Support\Str;

class WebhookSourceFactory extends Factory
{
	protected $model = WebhookSource::class;

	public function definition()
	{
		return [
			'project_id' => null,
			'source_key' => Str::random(12),
			'source_type' => $this->faker->randomElement(['github','stripe','monitoring','custom']),
			'name' => $this->faker->word.' source',
			'signing_secret' => Str::random(32),
			'event_mappings' => [],
			'is_active' => true,
		];
	}
}
