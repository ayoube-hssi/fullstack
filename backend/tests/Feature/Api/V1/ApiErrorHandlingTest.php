<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

final class ApiErrorHandlingTest extends TestCase
{
    public function test_unexpected_api_errors_return_a_generic_json_response(): void
    {
        Route::get('api/v1/phase12-boom', function (): never {
            throw new RuntimeException('Mot de passe fuite dans une stack trace.');
        });

        $response = $this->getJson('/api/v1/phase12-boom');

        $response->assertStatus(500)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '500')
            ->assertJsonPath('errors.0.title', 'Erreur interne.')
            ->assertJsonPath('errors.0.detail', 'Une erreur est survenue. Réessayez plus tard.');

        $this->assertStringNotContainsString('Mot de passe fuite', $response->getContent());
    }
}
