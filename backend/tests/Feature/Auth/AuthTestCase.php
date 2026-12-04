<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class AuthTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
    }

    /**
     * Create a user and give them the requested role.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createUserWithRole(string $role, array $attributes = []): User
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    /**
     * Administrators must have a confirmed second factor before using
     * the administration endpoints.
     *
     * @param  array<string, mixed>  $attributes
     */
    protected function createAdmin(array $attributes = []): User
    {
        $admin = $this->createUserWithRole('admin', $attributes);

        if ($admin->two_factor_confirmed_at === null) {
            $admin->forceFill(['two_factor_confirmed_at' => now()])->save();
        }

        return $admin->refresh();
    }
}
