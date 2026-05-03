<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\TenantScoped;

class Subscriber extends Model
{
	use HasFactory, TenantScoped;

	protected static $tenantColumn = 'project_id';

	protected $fillable = ['project_id', 'email', 'external_id', 'name', 'notification_count', 'last_notified_at', 'metadata'];

	protected $casts = [
		'metadata' => 'array',
		'last_notified_at' => 'datetime',
	];
}
