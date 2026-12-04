<?php

namespace Tests\Feature\Auth;

use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthenticationTest extends AuthTestCase
{
    public function test_an_admin_can_enable_and_confirm_two_factor_authentication(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->postJson('/api/v1/user/confirm-password', [
                'password' => 'password',
            ])->assertCreated();

        $this->actingAs($admin)
            ->postJson('/api/v1/user/two-factor-authentication')
            ->assertOk();

        $admin->refresh();

        $this->assertNotNull($admin->two_factor_secret);
        $this->assertNotNull($admin->two_factor_recovery_codes);
        $this->assertNull($admin->two_factor_confirmed_at);

        $secret = Fortify::currentEncrypter()->decrypt($admin->two_factor_secret);
        $code = (new Google2FA)->getCurrentOtp($secret);

        $this->actingAs($admin)
            ->postJson('/api/v1/user/confirmed-two-factor-authentication', [
                'code' => $code,
            ])->assertOk();

        $admin->refresh();

        $this->assertNotNull($admin->two_factor_confirmed_at);

        $this->actingAs($admin)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.attributes.two_factor_enabled', true);
    }

    public function test_a_confirmed_admin_must_solve_the_two_factor_challenge_at_login(): void
    {
        $admin = $this->createAdmin();
        $admin->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt((new Google2FA)->generateSecretKey()),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['ABCD-EFGH'])),
        ])->save();

        $this->postJson('/api/v1/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])
            ->assertOk()
            ->assertJsonPath('two_factor', true);

        $this->assertGuest();

        $this->postJson('/api/v1/two-factor-challenge', [
            'recovery_code' => 'ABCD-EFGH',
        ])->assertNoContent();

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.attributes.email', $admin->email);
    }

    public function test_an_invalid_two_factor_code_is_rejected(): void
    {
        $admin = $this->createAdmin();
        $admin->forceFill([
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt((new Google2FA)->generateSecretKey()),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(json_encode(['ABCD-EFGH'])),
        ])->save();

        $this->postJson('/api/v1/login', [
            'email' => $admin->email,
            'password' => 'password',
        ])->assertOk();

        $this->postJson('/api/v1/two-factor-challenge', [
            'code' => '000000',
        ])->assertUnprocessable();

        $this->assertGuest();
    }
}
