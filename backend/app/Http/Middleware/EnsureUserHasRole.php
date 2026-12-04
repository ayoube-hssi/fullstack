<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Reject the request unless the authenticated user owns one of the given roles.
     *
     * Usage: ->middleware('role:admin') or ->middleware('role:admin,organisateur').
     * The pipe syntax ("role:admin|organisateur") is also accepted.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            throw new AuthenticationException;
        }

        $allowedRoles = collect($roles)
            ->flatMap(fn (string $role): array => explode('|', $role))
            ->map(fn (string $role): string => trim($role))
            ->filter()
            ->all();

        if ($allowedRoles === [] || $user->hasAnyRole($allowedRoles)) {
            return $next($request);
        }

        throw new AuthorizationException;
    }
}
