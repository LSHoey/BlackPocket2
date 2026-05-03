<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\TenantScoped;

class WebhookSource extends Model
{
	use HasFactory, TenantScoped;

	protected static $tenantColumn = 'project_id';

	protected $fillable = ['project_id', 'source_key', 'source_type', 'name', 'signing_secret', 'event_mappings', 'is_active'];

	protected $casts = [
		'event_mappings' => 'array',
		'is_active' => 'boolean',
	];
}
