<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            'calendar.view.own',
            'shifts.manage.own',
            'swaps.manage.own',
            'reports.view.own',
            'reports.view.all',
            'users.manage',
            'backups.manage',
            'audit.view',
            'settings.manage',
            'system.reset',
        ])->mapWithKeys(fn (string $name) => [
            $name => Permission::findOrCreate($name, 'web'),
        ]);

        $rolePermissions = [
            UserRole::ADMIN->value => $permissions->keys()->all(),
            UserRole::USER->value => [
                'calendar.view.own',
                'shifts.manage.own',
                'swaps.manage.own',
                'reports.view.own',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permissionNames) {
            $role = Role::findOrCreate($roleName, 'web');
            $role->syncPermissions($permissions->only($permissionNames)->values());
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
