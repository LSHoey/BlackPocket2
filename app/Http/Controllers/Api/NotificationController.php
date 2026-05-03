<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
	public function index(Request $request, $id)
	{
		$org = $request->attributes->get('organization');
		$project = $org->projects()->findOrFail($id);

		$query = $project->notifications();

		if ($status = $request->query('status')) {
			$query->where('status', $status);
		}

		if ($channel = $request->query('channel')) {
			$query->where('channel', $channel);
		}

		$perPage = max(1, (int) $request->query('per_page', 15));
		$results = $query->orderBy('id', 'desc')->paginate($perPage);

		return response()->json($results);
	}
}
