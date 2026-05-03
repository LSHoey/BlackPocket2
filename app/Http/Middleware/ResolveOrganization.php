<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\Organization;
use Illuminate\Http\Request;

class ResolveOrganization
{
	public function handle(Request $request, Closure $next)
	{
		$header = $request->header('Authorization') ?: $request->header('authorization');
		if (! $header || ! preg_match('/Bearer\s+(.+)$/i', $header, $m)) {
			return response()->json(['message' => 'Unauthorized', 'errors' => ['authorization' => ['Missing API token']]], 401);
		}

		$token = trim($m[1]);
		$org = Organization::where('api_token', $token)->first();

		if (! $org) {
			return response()->json(['message' => 'Unauthorized', 'errors' => ['authorization' => ['Invalid API token']]], 401);
		}

		$request->attributes->set('organization', $org);

		return $next($request);
	}
}
