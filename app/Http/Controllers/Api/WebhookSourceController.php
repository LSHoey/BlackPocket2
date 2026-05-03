<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebhookSourceController extends Controller
{
	public function store(Request $request, $id)
	{
		$data = $request->validate([
			'source_key' => 'required|string|max:255',
			'source_type' => 'nullable|string',
			'name' => 'nullable|string',
			'signing_secret' => 'nullable|string',
			'event_mappings' => 'nullable|array',
			'is_active' => 'boolean',
		]);

		$org = $request->attributes->get('organization');
		$project = $org->projects()->findOrFail($id);

		$source = $project->webhookSources()->create($data);

		return response()->json($source, 201);
	}
}
