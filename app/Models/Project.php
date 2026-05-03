<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\TenantScoped;

class Project extends Model
{
	use HasFactory, SoftDeletes, TenantScoped;

	protected static $tenantColumn = 'organization_id';

	protected $fillable = ['uuid', 'organization_id', 'name', 'description'];

	public function organization()
	{
		return $this->belongsTo(Organization::class);
	}

	public function subscribers()
	{
		return $this->hasMany(Subscriber::class);
	}

	public function alertRules()
	{
		return $this->hasMany(AlertRule::class);
	}

	public function notifications()
	{
		return $this->hasMany(Notification::class);
	}

	public function webhookSources()
	{
		return $this->hasMany(WebhookSource::class);
	}
}
