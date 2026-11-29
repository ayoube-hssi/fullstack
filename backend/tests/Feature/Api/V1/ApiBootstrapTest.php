<?php

namespace Tests\Feature\Api\V1;

use Tests\TestCase;

class ApiBootstrapTest extends TestCase
{
    public function test_health_endpoint_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_protected_api_route_returns_json_401_without_accept_header(): void
    {
        $this->get('/api/v1/user')
            ->assertStatus(401)
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '401')
            ->assertJsonPath('errors.0.detail', 'Authentification requise.');
    }
}
