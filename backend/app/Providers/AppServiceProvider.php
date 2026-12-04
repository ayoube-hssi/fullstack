<?php

namespace App\Providers;

use App\Contracts\CapacityStrategyInterface;
use App\Contracts\EventRepositoryInterface;
use App\Repositories\EloquentEventRepository;
use App\Support\FixedCapacityStrategy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EventRepositoryInterface::class, EloquentEventRepository::class);
        $this->app->bind(CapacityStrategyInterface::class, FixedCapacityStrategy::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();
    }

    /**
     * Define the rate limiters used by the API and auth endpoints (ROADMAP Phase 1).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        RateLimiter::for('registration', fn (Request $request) => Limit::perHour(10)
            ->by($request->ip()));
    }
}
