<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Subscriber;

class SubscriberFactory extends Factory
{
	protected $model = Subscriber::class;

	public function definition()
	{
		return [
			'project_id' => null,
			'email' => $this->faker->optional(0.8)->safeEmail,
			'external_id' => $this->faker->optional(0.4)->userName,
			'name' => $this->faker->name,
			'notification_count' => 0,
			'last_notified_at' => null,
			'metadata' => [],
		];
	}
}
