<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    /**
     * Build a JSON:API compliant error response.
     *
     * @param  array<int, array<string, mixed>>  $errors
     */
    protected function jsonApiError(
        string $detail,
        int $status,
        ?string $title = null,
        array $errors = [],
    ): JsonResponse {
        $error = [
            'status' => (string) $status,
            'title' => $title ?? $this->defaultTitle($status),
            'detail' => $detail,
        ];

        return response()->json(
            ['errors' => $errors === [] ? [$error] : $errors],
            $status,
            ['Content-Type' => 'application/vnd.api+json'],
        );
    }

    private function defaultTitle(int $status): string
    {
        return match ($status) {
            401 => 'Authentification requise.',
            403 => 'Accès refusé.',
            404 => 'Ressource introuvable.',
            409 => 'Conflit métier.',
            422 => 'Données invalides.',
            429 => 'Trop de requêtes.',
            default => 'Erreur serveur.',
        };
    }
}
