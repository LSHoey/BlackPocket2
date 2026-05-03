<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Organization;
use App\Models\Project;
use App\Models\Subscriber;
use App\Models\AlertRule;
use App\Models\Notification;
use App\Models\WebhookSource;

class OrganizationSeeder extends Seeder
{
	public function run()
	{
		$eventTypes = [
			'push',
			'payment_intent.payment_failed',
			'alert.triggered',
		];

		$sources = [
			'github',
			'stripe',
			'monitoring',
		];

		Organization::factory()
			->count(2)
			->create()
			->each(function ($org) use ($eventTypes, $sources) {

				// One project per org so all sources share the same project_id
				$project = Project::factory()->create([
					'organization_id' => $org->id,
				]);

				// Subscribers
				Subscriber::factory()
					->count(5)
					->create([
						'project_id' => $project->id,
					]);

				// Three sources, each with all three event types — same project_id throughout
				foreach ($sources as $source) {

					// WebhookSource tracks the inbound endpoint per source
					WebhookSource::factory()->create([
						'project_id'  => $project->id,
						'source_key'  => $source,
						'source_type' => $source,
						'is_active'   => true,
					]);

					// AlertRule uses source_type directly (no webhook_source_id column)
					foreach ($eventTypes as $eventType) {
						AlertRule::factory()->create([
							'project_id'  => $project->id,
							'source_type' => $source,
							'event_type'  => $eventType,
						]);
					}
				}

				// Notifications
				Notification::factory()
					->count(2)
					->create([
						'project_id' => $project->id,
					]);
			});
	}
}
