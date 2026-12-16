<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InstallationService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstallerFlowTest extends TestCase
{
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

    public function test_installation_finishes_and_login_page_loads(): void
    {
        $service = app(InstallationService::class);
        $hadLock = file_exists($service->lockPath());
        $originalLock = $hadLock ? file_get_contents($service->lockPath()) : null;

        Config::set('app.installer_test_mode', true);
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('database.connections.sqlite.url', 'sqlite:/stale-database');
        $service->markUninstalled();

        try {
            $this->get(route('install.index'))
                ->assertOk()
                ->assertSee('database/database.sqlite');

            $service->testDatabaseConnection([
                'db_connection' => 'sqlite',
                'db_database' => ':memory:',
            ]);

            $response = $this->post(route('install.store'), [
                'app_name' => 'Turnoges',
                'app_url' => 'http://localhost',
                'db_connection' => 'sqlite',
                'db_database' => ':memory:',
                'admin_name' => 'Administrador inicial',
                'admin_email' => 'admin@example.test',
                'admin_password' => 'AdminPassword123',
                'admin_password_confirmation' => 'AdminPassword123',
            ]);

            $response->assertRedirect(route('login'));
            $this->get(route('login'))->assertOk();
            $this->assertNull(config('database.connections.sqlite.url'));

            $this->assertTrue(Schema::hasTable('users'));
            $this->assertTrue(
                User::query()
                    ->where('email', 'admin@example.test')
                    ->firstOrFail()
                    ->hasRole(UserRole::ADMIN->value)
            );
        } finally {
            DB::disconnect('sqlite');

            if ($hadLock && $originalLock !== null) {
                file_put_contents($service->lockPath(), $originalLock);
            } else {
                $service->markUninstalled();
            }
        }
    }
}
