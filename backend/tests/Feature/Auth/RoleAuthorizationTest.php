<?php

namespace Tests\Feature\Auth;

use App\Models\User;

class RoleAuthorizationTest extends AuthTestCase
{
    public function test_an_admin_with_a_confirmed_second_factor_can_list_and_update_users(): void
    {
        $admin = $this->createAdmin();
        $participant = $this->createUserWithRole('participant', [
            'email' => 'cible@evenements.test',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/users?per_page=10')
            ->assertOk()
            ->assertJsonPath('data.0.type', 'users')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'type',
                        'id',
                        'attributes' => ['name', 'email', 'roles', 'permissions'],
                    ],
                ],
                'links',
                'meta',
            ]);

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/users/{$participant->id}/role", [
                'role' => 'organisateur',
            ])
            ->assertOk()
            ->assertJsonPath('data.attributes.roles.0', 'organisateur');

        $participant->refresh();

        $this->assertTrue($participant->hasRole('organisateur'));
        $this->assertFalse($participant->hasRole('participant'));
    }

    public function test_an_admin_without_a_confirmed_second_factor_is_blocked(): void
    {
        $admin = $this->createUserWithRole('admin');

        $this->actingAs($admin)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden()
            ->assertJsonPath(
                'errors.0.detail',
                "L'authentification à deux facteurs est obligatoire pour les administrateurs.",
            );
    }

    public function test_an_organizer_cannot_manage_users(): void
    {
        $organizer = $this->createUserWithRole('organisateur');

        $this->actingAs($organizer)
            ->getJson('/api/v1/admin/users')
            ->assertForbidden()
            ->assertJsonPath('errors.0.detail', "Vous n'avez pas accès à cette ressource.");
    }

    public function test_a_guest_gets_a_json_401_on_the_admin_routes(): void
    {
        $this->getJson('/api/v1/admin/users')
            ->assertUnauthorized()
            ->assertJsonPath('errors.0.detail', 'Authentification requise.');
    }

    public function test_an_admin_cannot_change_a_role_to_an_unknown_value(): void
    {
        $admin = $this->createAdmin();
        $participant = $this->createUserWithRole('participant');

        $this->actingAs($admin)
            ->patchJson("/api/v1/admin/users/{$participant->id}/role", [
                'role' => 'super-admin',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.0.source.pointer', '/data/attributes/role');
    }

    public function test_the_me_endpoint_exposes_the_admin_role_and_permissions(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.attributes.roles.0', 'admin')
            ->assertJsonPath('data.attributes.two_factor_enabled', true)
            ->assertJsonPath(
                'data.attributes.permissions',
                fn (array $permissions): bool => in_array('users.manage', $permissions, true)
                    && in_array('events.create', $permissions, true),
            );
    }

    public function test_a_participant_role_carries_no_administration_permission(): void
    {
        $participant = $this->createUserWithRole('participant');

        $this->assertFalse($participant->can('users.manage'));
        $this->assertFalse($participant->can('events.create'));

        /** @var User $participant */
        $participant = $participant->refresh();
        $this->assertFalse($participant->can('registrations.manage'));
    }
}
