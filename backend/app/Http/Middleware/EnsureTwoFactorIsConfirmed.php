<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorIsConfirmed
{
    /**
     * Administrators must confirm a second authentication factor before
     * using the administration endpoints (ROADMAP §4.3).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->hasRole('admin') && $user->two_factor_confirmed_at === null) {
            return response()->json(
                ['errors' => [[
                    'status' => '403',
                    'title' => 'Accès refusé.',
                    'detail' => "L'authentification à deux facteurs est obligatoire pour les administrateurs.",
                ]]],
                403,
                ['Content-Type' => 'application/vnd.api+json'],
            );
        }

        return $next($request);
    }
}
