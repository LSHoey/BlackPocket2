<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Notification;
use Illuminate\Support\Str;

class NotificationFactory extends Factory
{
	protected $model = Notification::class;

	public function definition()
	{
		return [
			'uuid' => Str::uuid(),
			'project_id' => null,
			'subscriber_id' => null,
			'alert_rule_id' => null,
			'channel' => 'email',
			'subject' => $this->faker->sentence,
			'body' => $this->faker->paragraph,
			'payload' => [],
			'status' => 'pending',
		];
	}
}
