<?php

namespace App\AlertMetrics;

use AlertMetrics\Listeners\AssignDigestPriority;
use AlertMetrics\Listeners\CalculateDigestWindow;
use AlertMetrics\Listeners\GenerateDigestId;
use Illuminate\Support\ServiceProvider;
use App\AlertMetrics\MetricsAggregator;
use App\AlertMetrics\SubscriberResolver;
use App\AlertMetrics\EngagementScorer;
use App\AlertMetrics\DigestScheduler;
use App\AlertMetrics\Events\DigestScheduled;

class MetricsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(MetricsAggregator::class, function ($app) {
            return new MetricsAggregator();
        });

        $this->app->singleton(SubscriberResolver::class, function ($app) {
            return new SubscriberResolver();
        });

        $this->app->singleton(EngagementScorer::class, function ($app) {
            return new EngagementScorer();
        });

        $this->app->singleton(DigestScheduler::class, function ($app) {
            return new DigestScheduler(
                $app->make(MetricsAggregator::class),
                $app->make(EngagementScorer::class)
            );
        });
    }

    public function boot(): void
    {
        $this->registerEventListeners();
    }

    protected function registerEventListeners(): void
    {
        $listen = [
            DigestScheduled::class => [
                GenerateDigestId::class,
                CalculateDigestWindow::class,
                AssignDigestPriority::class,
            ],
        ];

        foreach ($listen as $event => $listeners) {
            foreach ($listeners as $listener) {
                \Illuminate\Support\Facades\Event::listen($event, $listener);
            }
        }
    }
}
