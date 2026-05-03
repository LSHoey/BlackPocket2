<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use App\Models\Organization;

class OrganizationFactory extends Factory
{
	protected $model = Organization::class;

	public function definition()
	{
		return [
			'uuid' => $this->faker->uuid,
			'name' => $this->faker->company,
			'api_token' => Str::random(40),
			'plan' => $this->faker->randomElement(['free','pro','enterprise']),
			'timezone' => 'UTC',
		];
	}
}
