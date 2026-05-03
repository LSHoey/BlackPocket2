<?php

namespace Database\Factories;

use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Project;
use Illuminate\Support\Str;

class ProjectFactory extends Factory
{
	protected $model = Project::class;

	public function definition()
	{
		return [
			'uuid' => (string) Str::uuid(),
			'organization_id' => Organization::factory(),
			'name' => fake()->word() . ' Project',
			'description' => fake()->sentence(),
		];
	}
}
