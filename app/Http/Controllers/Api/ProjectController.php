<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Http\Resources\ProjectResource;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
	public function index(Request $request)
	{
		$org = $request->attributes->get('organization');

		$includes = array_filter(explode(',', $request->query('includes', '')));
		$perPage = max(1, (int) $request->query('per_page', 15));

		$projects = $org->projects()
			->with($includes)
			->orderBy('created_at', 'desc')
			->paginate($perPage);

		return ProjectResource::collection($projects);
	}

	public function store(Request $request)
	{
		$data = $request->validate([
			'name' => 'required|string|max:255',
			'description' => 'nullable|string',
		]);

		$org = $request->attributes->get('organization');

		$project = $org->projects()->create([
			'uuid' => (string) Str::uuid(),
			'name' => $data['name'],
			'description' => $data['description'] ?? null,
		]);

		return new ProjectResource($project);
	}

	public function show(Request $request, $uuid)
	{
		$org = $request->attributes->get('organization');
		$includes = array_filter(explode(',', $request->query('includes', '')));

		$project = $org->projects()
			->with($includes)
			->where('uuid', $uuid)
			->firstOrFail();

		return new ProjectResource($project);
	}

	public function update(Request $request, $uuid)
	{
		$data = $request->validate([
			'name' => 'sometimes|required|string|max:255',
			'description' => 'nullable|string',
		]);

		$org = $request->attributes->get('organization');
		$project = $org->projects()
			->where('uuid', $uuid)
			->firstOrFail();

		$project->update($data);

		return new ProjectResource($project);
	}
}
