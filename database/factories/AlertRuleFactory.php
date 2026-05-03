<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\AlertRule;

class AlertRuleFactory extends Factory
{
	protected $model = AlertRule::class;

	public function definition()
	{
		return [
			'project_id' => null,
			'name' => 'Default rule '.$this->faker->word,
			'source_type' => $this->faker->randomElement(['github','stripe','monitoring','custom']),
			'event_type' => null,
			'conditions' => [],
			'action' => 'notify',
			'priority' => 'low',
			'is_active' => true,
		];
	}
}
