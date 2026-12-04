<?php

namespace Tests\Feature\Auth;

use App\Models\User;

class LoginAndThrottleTest extends AuthTestCase
{
    public function test_a_user_can_log_out_and_lose_access_to_the_protected_routes(): void
    {
        $user = $this->createUserWithRole('participant');

        $this->actingAs($user)
            ->postJson('/api/v1/logout')
            ->assertNoContent();

        $this->assertGuest();

        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_login_is_throttled_after_five_attempts_per_email_and_ip(): void
    {
        $this->createUserWithRole('participant', [
            'email' => 'throttle@evenements.test',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/login', [
                'email' => 'throttle@evenements.test',
                'password' => 'wrong-password',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', [
            'email' => 'throttle@evenements.test',
            'password' => 'wrong-password',
        ])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_a_valid_login_after_a_failed_attempt_is_still_possible_below_the_limit(): void
    {
        $user = $this->createUserWithRole('participant', [
            'email' => 'retry@evenements.test',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'retry@evenements.test',
            'password' => 'wrong-password',
        ])->assertUnprocessable();

        $this->postJson('/api/v1/login', [
            'email' => 'retry@evenements.test',
            'password' => 'password',
        ])->assertOk();

        $this->assertAuthenticatedAs($user);
    }

    public function test_the_me_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/v1/me')
            ->assertUnauthorized()
            ->assertJsonPath('errors.0.detail', 'Authentification requise.');
    }

    public function test_a_participant_receives_a_json_403_on_the_admin_routes(): void
    {
        $participant = $this->createUserWithRole('participant');

        $this->actingAs($participant)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/vnd.api+json')
            ->assertJsonPath('errors.0.status', '403')
            ->assertJsonPath('errors.0.detail', "Vous n'avez pas accès à cette ressource.");

        $this->assertTrue($participant->hasRole('participant'));

        /** @var User $participant */
        $participant = $participant->refresh();
        $this->assertFalse($participant->can('users.manage'));
    }
}
