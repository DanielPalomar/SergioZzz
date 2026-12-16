<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\User;
use App\Services\InstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstallerFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_environment_update_does_not_trigger_a_builtin_server_restart(): void
    {
        $path = storage_path('framework/testing/env-'.Str::uuid());
        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $timestamp = time() - 120;
        file_put_contents($path, "APP_NAME=Old\n");
        touch($path, $timestamp);

        try {
            $service = new class extends InstallationService
            {
                protected function shouldPreserveServeTimestamp(): bool
                {
                    return true;
                }
            };

            $service->writeEnvValues(['APP_NAME' => 'Turnoges'], $path);

            $this->assertSame("APP_NAME=Turnoges\n", file_get_contents($path));
            $this->assertSame($timestamp, filemtime($path));
        } finally {
            if (file_exists($path)) {
                unlink($path);
            }
        }
    }

    public function test_admin_can_update_general_system_settings_with_password_confirmation(): void
    {
        $admin = User::factory()->create([
            'is_active' => true,
            'password' => Hash::make('Password123!'),
        ]);
        $admin->assignRole(UserRole::ADMIN->value);

        // Sin contraseña actual correcta debe fallar
        $this->actingAs($admin)
            ->post(route('system.general.update'), [
                'app_name' => 'Turnoges Corporativo',
                'app_url' => 'https://turnoges.soportetecnico.online',
                'rgpd_retention_years' => 6,
                'backup_password' => 'ClaveBackupFuerte99!',
                'current_password' => 'Incorrecta123!',
            ])
            ->assertSessionHasErrors('current_password');

        // Con contraseña válida guarda ajustes y cifra la clave de backup en BD
        $envBackup = file_exists(base_path('.env')) ? file_get_contents(base_path('.env')) : null;
        try {
            $this->actingAs($admin)
                ->post(route('system.general.update'), [
                    'app_name' => 'Turnoges',
                    'app_url' => 'https://turnoges.soportetecnico.online',
                    'rgpd_retention_years' => 8,
                    'backup_password' => 'ClaveBackupFuerte99!',
                    'current_password' => 'Password123!',
                ])
                ->assertRedirect(route('system.general.index'));
        } finally {
            if ($envBackup !== null) {
                file_put_contents(base_path('.env'), $envBackup);
            }
        }

        $this->assertSame('8', AppSetting::getValue('rgpd_retention_years'));
        $this->assertSame('ClaveBackupFuerte99!', AppSetting::getValue('backup_archive_password'));
    }
}
