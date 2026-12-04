<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Roles and fine-grained permissions defined by ROADMAP §4.3.
     *
     * @var array<string, array<int, string>>
     */
    private array $rolePermissions = [
        'admin' => [
            'events.create',
            'events.update',
            'events.publish',
            'events.delete',
            'registrations.read',
            'registrations.manage',
            'users.manage',
        ],
        'organisateur' => [
            'events.create',
            'events.update',
            'events.publish',
            'events.delete',
            'registrations.read',
            'registrations.manage',
        ],
        'participant' => [],
    ];

    /**
     * Seed the application's roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = 'web';

        $permissions = collect($this->rolePermissions)
            ->flatten()
            ->unique()
            ->values();

        $permissions->each(
            fn (string $name): Permission => Permission::findOrCreate($name, $guard),
        );

        // The registrar caches permissions on the first lookup. Reload them so
        // syncPermissions() can resolve every freshly created permission.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->rolePermissions as $roleName => $rolePermissionNames) {
            $role = Role::findOrCreate($roleName, $guard);
            $role->syncPermissions($rolePermissionNames);
        }

        $this->assignRolesToDemoUsers();
    }

    /**
     * Attribute the seeded roles to the demonstration accounts and to any
     * user that does not have a role yet.
     */
    private function assignRolesToDemoUsers(): void
    {
        User::query()
            ->where('email', 'admin@evenements.test')
            ->first()
            ?->syncRoles(['admin']);

        User::query()
            ->where('email', 'like', 'organisateur%@evenements.test')
            ->get()
            ->each(fn (User $user) => $user->syncRoles(['organisateur']));

        User::query()
            ->whereDoesntHave('roles')
            ->get()
            ->each(fn (User $user) => $user->syncRoles(['participant']));
    }
}
