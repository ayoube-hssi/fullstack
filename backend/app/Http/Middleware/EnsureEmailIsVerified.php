<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Reject unverified accounts with a JSON:API 403 instead of redirecting
     * to a web verification page that does not exist in this headless API.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof MustVerifyEmail && ! $user->hasVerifiedEmail()) {
            return response()->json(
                ['errors' => [[
                    'status' => '403',
                    'title' => 'Accès refusé.',
                    'detail' => 'Votre adresse e-mail doit être vérifiée avant de gérer un événement.',
                ]]],
                403,
                ['Content-Type' => 'application/vnd.api+json'],
            );
        }

        return $next($request);
    }
}
