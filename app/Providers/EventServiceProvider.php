<?php

namespace App\Providers;

use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use App\Events\NotificationCreated;
use App\Listeners\UpdateSubscriberStats;
use App\Listeners\CheckEscalation;
use App\Listeners\RecordNotificationMetrics;
use App\Listeners\ScheduleDigestOnNotification;

class EventServiceProvider extends ServiceProvider
{
	protected $listen = [
		NotificationCreated::class => [
			UpdateSubscriberStats::class,
			CheckEscalation::class,
			RecordNotificationMetrics::class,
			ScheduleDigestOnNotification::class,
		],
	];
}
