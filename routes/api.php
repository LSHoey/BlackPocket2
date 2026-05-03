<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ProjectController;
use App\Http\Controllers\Api\SubscriberController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\AlertRuleController;
use App\Http\Controllers\Api\WebhookSourceController;
use App\Http\Controllers\Api\WebhookController;

// Public webhook receiver (no bearer token)
Route::post('webhooks/{project_uuid}/{source_key}', [WebhookController::class, 'receive']);

// Tenant-scoped API — ResolveOrganization middleware is already added to the api group in Kernel
Route::middleware(['resolve.organization'])->group(function () {
	// Projects
	Route::get('projects', [ProjectController::class, 'index']);
	Route::post('projects', [ProjectController::class, 'store']);
	Route::get('projects/{id}', [ProjectController::class, 'show']);
	Route::put('projects/{id}', [ProjectController::class, 'update']);

	// Project children
	Route::get('projects/{id}/subscribers', [SubscriberController::class, 'index']);
	Route::post('projects/{id}/subscribers', [SubscriberController::class, 'store']);

	Route::get('projects/{id}/notifications', [NotificationController::class, 'index']);

	Route::post('projects/{id}/alert-rules', [AlertRuleController::class, 'store']);
	Route::get('projects/{id}/alert-rules', [AlertRuleController::class, 'index']);

	Route::post('projects/{id}/webhook-sources', [WebhookSourceController::class, 'store']);
});
