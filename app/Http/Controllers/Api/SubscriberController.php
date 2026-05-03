<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Resources\SubscriberResource;

class SubscriberController extends Controller
{
	protected function resolveProject($org, $id)
	{
		return $org->projects()->findOrFail($id);
	}

	public function index(Request $request, $id)
	{
		$org = $request->attributes->get('organization');
		$project = $this->resolveProject($org, $id);

		$perPage = max(1, (int) $request->query('per_page', 15));
		$subscribers = $project->subscribers()->orderBy('id', 'desc')->paginate($perPage);

		return SubscriberResource::collection($subscribers);
	}

	public function store(Request $request, $id)
	{
		$data = $request->validate([
			'email' => 'nullable|email',
			'external_id' => 'nullable|string|max:255',
			'name' => 'nullable|string|max:255',
			'metadata' => 'nullable|array',
		]);

		$org = $request->attributes->get('organization');
		$project = $this->resolveProject($org, $id);

		$subscriber = $project->subscribers()->create(array_merge($data, [
			'notification_count' => 0,
		]));

		return new SubscriberResource($subscriber);
	}
}
