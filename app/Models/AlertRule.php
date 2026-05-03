<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\TenantScoped;

class AlertRule extends Model
{
	use HasFactory, TenantScoped;

	protected static $tenantColumn = 'project_id';

	protected $fillable = ['project_id', 'name', 'source_type', 'event_type', 'conditions', 'action', 'priority', 'is_active'];

	protected $casts = [
		'conditions' => 'array',
		'is_active' => 'boolean',
	];
}
