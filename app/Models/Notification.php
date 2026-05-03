<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\TenantScoped;

class Notification extends Model
{
	use HasFactory, TenantScoped;

	protected static $tenantColumn = 'project_id';

	protected $fillable = ['uuid', 'project_id', 'subscriber_id', 'alert_rule_id', 'channel', 'subject', 'body', 'payload', 'status', 'sent_at'];

	protected $casts = [
		'payload' => 'array',
		'sent_at' => 'datetime',
	];

	public function subscriber()
	{
		return $this->belongsTo(Subscriber::class);
	}
}
