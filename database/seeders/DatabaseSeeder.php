<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InstallationService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $adminRole = Role::findOrCreate(UserRole::ADMIN->value, 'web');

        if (User::role($adminRole)->exists()) {
            return;
        }

        $name = trim((string) config('app.initial_admin.name', 'Administrador Turnoges')) ?: 'Administrador Turnoges';
        $email = strtolower(trim((string) config('app.initial_admin.email', 'admin@turnoges.local'))) ?: 'admin@turnoges.local';
        $configuredPassword = (string) config('app.initial_admin.password', '');
        $plainPassword = $configuredPassword !== '' ? $configuredPassword : Str::password(20);

        $admin = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($plainPassword),
                'is_active' => true,
            ],
        );

        $admin->forceFill([
            'email_verified_at' => now(),
            'rgpd_accepted_at' => now(),
            'is_active' => true,
        ])->save();

        $admin->syncRoles([$adminRole]);

        if (! app()->runningUnitTests()) {
            app(InstallationService::class)->markInstalled();
        }

        if ($configuredPassword === '' && $this->command) {
            $this->command->warn("Cuenta admin creada ({$email}). Contraseña temporal generada: {$plainPassword}");
        }
    }
}
