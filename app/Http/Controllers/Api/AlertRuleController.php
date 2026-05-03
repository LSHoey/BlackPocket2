<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AlertRule;

class AlertRuleController extends Controller
{
	public function index(Request $request, $id)
	{
		$org = $request->attributes->get('organization');
		$project = $org->projects()->findOrFail($id);

		$perPage = max(1, (int) $request->query('per_page', 15));
		$rules = $project->alertRules()->orderBy('id', 'desc')->paginate($perPage);

		return response()->json($rules);
	}

	public function store(Request $request, $id)
	{
		$data = $request->validate([
			'name' => 'required|string|max:255',
			'source_type' => 'nullable|string',
			'event_type' => 'nullable|string',
			'conditions' => 'nullable|array',
			'action' => 'nullable|string',
			'priority' => ['nullable', 'string', 'in:low,medium,high,critical'],
			'is_active' => 'boolean',
		]);

		$org = $request->attributes->get('organization');
		$project = $org->projects()->findOrFail($id);

		$rule = $project->alertRules()->create($data);

		return response()->json($rule, 201);
	}
}
