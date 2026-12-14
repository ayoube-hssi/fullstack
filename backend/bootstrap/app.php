<?php

use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureEmailIsVerified;
use App\Http\Middleware\EnsureTwoFactorIsConfirmed;
use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api/v1.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum SPA cookies + CSRF (ADR-002).
        $middleware->statefulApi();

        // Apply the "api" rate limiter (60 req/min) to every /api/v1 route.
        $middleware->throttleApi('api');

        // Security headers on every response (Phase 12).
        $middleware->append(AddSecurityHeaders::class);

        // API guests must receive a 401 JSON response, never a redirect to /login.
        $middleware->redirectGuestsTo(null);

        // Role based access control for the administration routes (ROADMAP Phase 4).
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'two-factor' => EnsureTwoFactorIsConfirmed::class,
            'verified' => EnsureEmailIsVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // All API errors are JSON, even when the client omits Accept: application/json.
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $jsonApiError = function (string $detail, int $status, string $title): JsonResponse {
            return response()->json(
                ['errors' => [[
                    'status' => (string) $status,
                    'title' => $title,
                    'detail' => $detail,
                ]]],
                $status,
                ['Content-Type' => 'application/vnd.api+json'],
            );
        };

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($jsonApiError) {
            return $request->is('api/*')
                ? $jsonApiError('Authentification requise.', 401, 'Authentification requise.')
                : null;
        });

        $forbidden = function (Request $request) use ($jsonApiError): ?JsonResponse {
            return $request->is('api/*')
                ? $jsonApiError("Vous n'avez pas accès à cette ressource.", 403, 'Accès refusé.')
                : null;
        };

        // AuthorizationException is turned into AccessDeniedHttpException by the
        // framework before render callbacks run, so both types must be handled.
        $exceptions->render(fn (AuthorizationException $e, Request $request) => $forbidden($request));
        $exceptions->render(fn (AccessDeniedHttpException $e, Request $request) => $forbidden($request));

        $notFound = function (Request $request) use ($jsonApiError): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            $path = (string) $request->path();

            $detail = match (true) {
                str_contains($path, 'registrations') => 'Inscription introuvable.',
                str_contains($path, 'events') => 'Événement introuvable.',
                default => 'Ressource introuvable.',
            };

            return $jsonApiError($detail, 404, 'Ressource introuvable.');
        };

        $exceptions->render(fn (ModelNotFoundException $e, Request $request) => $notFound($request));
        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $notFound($request));

        $exceptions->render(function (ValidationException $e, Request $request): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->status;
            $title = $status === 409 ? 'Conflit métier.' : 'Données invalides.';

            $errors = [];
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[] = [
                        'status' => (string) $status,
                        'title' => $title,
                        'detail' => $message,
                        'source' => ['pointer' => '/data/attributes/'.$field],
                    ];
                }
            }

            return response()->json(
                ['errors' => $errors],
                $status,
                ['Content-Type' => 'application/vnd.api+json'],
            );
        });

        // Rate limiting must keep its 429 status and Retry-After header.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($jsonApiError): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            $response = $jsonApiError('Trop de requêtes. Réessayez plus tard.', 429, 'Limite atteinte.');
            $response->headers->set('Retry-After', (string) ($e->getHeaders()['Retry-After'] ?? 60));

            return $response;
        });

        // Preserve deliberate HTTP aborts (403, 404, 409, ...) while keeping
        // exception messages out of API responses.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($forbidden, $jsonApiError, $notFound): ?JsonResponse {
            if (! $request->is('api/*')) {
                return null;
            }

            $status = $e->getStatusCode();

            if ($status === 403) {
                return $forbidden($request);
            }

            if ($status === 404) {
                return $notFound($request);
            }

            [$title, $detail] = match ($status) {
                400 => ['Demande invalide.', 'La demande est invalide.'],
                401 => ['Authentification requise.', 'Authentification requise.'],
                405 => ['Méthode non autorisée.', 'La méthode utilisée pour cette ressource n\'est pas autorisée.'],
                409 => ['Conflit métier.', 'La ressource est dans un état incompatible avec cette demande.'],
                422 => ['Données invalides.', 'Les données envoyées sont invalides.'],
                429 => ['Limite atteinte.', 'Trop de requêtes. Réessayez plus tard.'],
                default => $status >= 500
                    ? ['Erreur interne.', 'Une erreur est survenue. Réessayez plus tard.']
                    : ['Erreur.', 'Une erreur est survenue.'],
            };

            $response = $jsonApiError($detail, $status, $title);

            foreach ($e->getHeaders() as $name => $value) {
                if (strtolower((string) $name) !== 'content-type') {
                    $response->headers->set((string) $name, $value);
                }
            }

            return $response;
        });

        // Never expose stack traces or exception messages on the API in production.
        $exceptions->render(function (Throwable $e, Request $request) use ($jsonApiError): ?JsonResponse {
            return $request->is('api/*')
                ? $jsonApiError('Une erreur est survenue. Réessayez plus tard.', 500, 'Erreur interne.')
                : null;
        });
    })->create();
