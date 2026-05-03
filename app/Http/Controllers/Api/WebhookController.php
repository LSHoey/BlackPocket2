<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\WebhookSource;
use Illuminate\Support\Facades\Log;
use App\Jobs\ProcessWebhookEvent;

class WebhookController extends Controller
{
	public function receive(Request $request, string $project_uuid, string $source_key)
	{
		$project = Project::where('uuid', $project_uuid)->first();
		if (!$project) {
			return response()->json(['message' => 'Not Found', 'errors' => ['project' => ['Project not found']]], 404);
		}

		$source = WebhookSource::where('project_id', $project->id)
			->where('source_key', $source_key)
			->first();

		if (!$source) {
			$source = WebhookSource::create([
				'project_id' => $project->id,
				'source_key' => $source_key,
				'source_type' => $source_key,
				'is_active' => true,
			]);
		}

		$payload = $request->all();

		// optionally validate signature here if signing_secret is configured (omitted for brevity)

		// dispatch job to process webhook asynchronously
		if (class_exists(ProcessWebhookEvent::class)) {
			ProcessWebhookEvent::dispatch($project, $source, $payload);
		} else {
			Log::warning('ProcessWebhookEvent job not found - webhook received', ['project' => $project->id, 'source' => $source->id]);
		}

		return response()->json([], 200);
	}
}
