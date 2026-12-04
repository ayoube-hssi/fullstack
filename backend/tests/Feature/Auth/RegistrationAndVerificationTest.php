<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

class RegistrationAndVerificationTest extends AuthTestCase
{
    public function test_a_new_account_becomes_a_participant_and_receives_a_verification_email(): void
    {
        Notification::fake();

        $response = $this->postJson('/api/v1/register', [
            'name' => 'Amina Diallo',
            'email' => 'amina@evenements.test',
            'password' => 'MotDePasse!2026x',
            'password_confirmation' => 'MotDePasse!2026x',
        ]);

        $response->assertCreated();

        /** @var User $user */
        $user = User::query()->where('email', 'amina@evenements.test')->firstOrFail();

        $this->assertTrue($user->hasRole('participant'));
        $this->assertFalse($user->hasRole('admin'));
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_registration_rejects_a_password_that_does_not_meet_the_policy(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Amina Diallo',
            'email' => 'amina@evenements.test',
            'password' => 'motdepasse',
            'password_confirmation' => 'motdepasse',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/password');
    }

    public function test_a_user_can_verify_their_email_from_the_signed_link(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/register', [
            'name' => 'Amina Diallo',
            'email' => 'amina@evenements.test',
            'password' => 'MotDePasse!2026x',
            'password_confirmation' => 'MotDePasse!2026x',
        ])->assertCreated();

        /** @var User $user */
        $user = User::query()->where('email', 'amina@evenements.test')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );

        $this->getJson($verificationUrl)->assertNoContent();

        $this->assertNotNull($user->fresh()?->email_verified_at);
    }

    public function test_a_verified_user_can_log_in_and_read_their_profile(): void
    {
        $user = $this->createUserWithRole('participant', [
            'email' => 'participant@evenements.test',
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'participant@evenements.test',
            'password' => 'password',
        ])->assertOk()->assertJsonPath('two_factor', false);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.attributes.email', 'participant@evenements.test')
            ->assertJsonPath('data.attributes.roles.0', 'participant')
            ->assertJsonPath('data.attributes.two_factor_enabled', false);

        $this->assertAuthenticatedAs($user);
    }
}
