<?php

namespace App\Providers;

use App\Contracts\CapacityStrategyInterface;
use App\Contracts\EventRepositoryInterface;
use App\Events\RegistrationCancelled;
use App\Events\RegistrationConfirmed;
use App\Listeners\QueueRegistrationCancelledMail;
use App\Listeners\QueueRegistrationConfirmedMail;
use App\Repositories\EloquentEventRepository;
use App\Support\FixedCapacityStrategy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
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

        Event::listen(RegistrationConfirmed::class, QueueRegistrationConfirmedMail::class);
        Event::listen(RegistrationCancelled::class, QueueRegistrationCancelledMail::class);
    }

    /**
     * Define the rate limiters used by the API and auth endpoints (ROADMAP Phase 1).
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)
            ->by($request->user()?->id ?: $request->ip()));

        // The "login" limiter (5/min per email + IP) is registered by FortifyServiceProvider.
    }
}
