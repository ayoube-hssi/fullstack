<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class ThrottlePasswordReset
{
    /**
     * Limit forgot-password requests to five per minute per email and IP
     * (ROADMAP §4.3). Fortify does not throttle this route by default.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('password.email')) {
            return $next($request);
        }

        $key = 'forgot-password:'.Str::transliterate(
            Str::lower((string) $request->input('email')).'|'.$request->ip(),
        );

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $retryAfter = RateLimiter::availableIn($key);

            throw new ThrottleRequestsException(
                'Trop de tentatives. Veuillez réessayer plus tard.',
                null,
                [
                    'Retry-After' => $retryAfter,
                    'X-RateLimit-Limit' => 5,
                    'X-RateLimit-Remaining' => 0,
                ],
            );
        }

        RateLimiter::hit($key, 60);

        return $next($request);
    }
}
