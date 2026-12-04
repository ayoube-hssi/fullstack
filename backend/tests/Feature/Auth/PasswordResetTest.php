<?php

namespace Tests\Feature\Auth;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

class PasswordResetTest extends AuthTestCase
{
    public function test_a_password_reset_link_is_sent_for_a_known_email(): void
    {
        Notification::fake();

        $user = $this->createUserWithRole('participant', [
            'email' => 'reset@evenements.test',
        ]);

        $this->postJson('/api/v1/forgot-password', [
            'email' => 'reset@evenements.test',
        ])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_a_user_can_reset_their_password_with_a_valid_token(): void
    {
        Notification::fake();

        $user = $this->createUserWithRole('participant', [
            'email' => 'reset@evenements.test',
        ]);

        $token = null;
        Notification::assertNothingSent();

        $this->postJson('/api/v1/forgot-password', [
            'email' => 'reset@evenements.test',
        ])->assertOk();

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (ResetPassword $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->assertNotNull($token);

        $this->postJson('/api/v1/reset-password', [
            'email' => 'reset@evenements.test',
            'token' => $token,
            'password' => 'NouveauMotDePasse!2026',
            'password_confirmation' => 'NouveauMotDePasse!2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('NouveauMotDePasse!2026', $user->fresh()?->password ?? ''));
    }

    public function test_forgot_password_is_throttled_after_five_attempts_per_email_and_ip(): void
    {
        Notification::fake();

        // Disable the broker's own 60 second throttle so this test exercises
        // the custom five requests per minute limiter (ROADMAP 4.3).
        config(['auth.passwords.users.throttle' => 0]);

        $this->createUserWithRole('participant', [
            'email' => 'throttle-reset@evenements.test',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/v1/forgot-password', [
                'email' => 'throttle-reset@evenements.test',
            ])->assertOk();
        }

        $this->postJson('/api/v1/forgot-password', [
            'email' => 'throttle-reset@evenements.test',
        ])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }
}
