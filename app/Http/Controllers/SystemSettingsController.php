<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\AppSetting;
use App\Services\InstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly InstallationService $installation,
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeSettings($request);

        $checks = $this->installation->checkRequirements();
        $defaultDriver = (string) config('database.default', 'mysql');

        $dbHealthy = false;
        try {
            DB::connection()->getPdo();
            $dbHealthy = true;
        } catch (Throwable) {
            $dbHealthy = false;
        }

        return view('system.general', [
            'checks' => $checks,
            'allChecksOk' => (bool) ($checks['all_ok'] ?? false),
            'dbHealthy' => $dbHealthy,
            'general' => [
                'app_name' => (string) AppSetting::getValue('app_name', config('app.name', 'Turnoges')),
                'app_url' => (string) AppSetting::getValue('app_url', config('app.url', 'http://localhost')),
                'rgpd_retention_years' => (int) AppSetting::getValue('rgpd_retention_years', config('retention.retention_years', 6)),
                'has_backup_password' => filled(AppSetting::getValue('backup_archive_password', config('backup.backup.password'))),
            ],
            'database' => [
                'db_connection' => $defaultDriver === 'sqlite' ? 'sqlite' : 'mysql',
                'db_host' => (string) config('database.connections.mysql.host', '127.0.0.1'),
                'db_port' => (string) config('database.connections.mysql.port', '3306'),
                'db_database' => $defaultDriver === 'mysql'
                    ? (string) config('database.connections.mysql.database', '')
                    : database_path('database.sqlite'),
                'db_username' => (string) config('database.connections.mysql.username', ''),
                'has_db_password' => filled(config('database.connections.mysql.password')),
            ],
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:80', 'regex:/^[^\r\n\0]+$/'],
            'app_url' => ['required', 'url', 'max:255', 'regex:/^[^\r\n\0]+$/'],
            'rgpd_retention_years' => ['required', 'integer', 'min:1', 'max:30'],
            'backup_password' => ['nullable', 'string', 'min:8', 'max:120', 'regex:/^[^\r\n\0]+$/'],
            'clear_backup_password' => ['nullable', 'boolean'],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Introduce tu contraseña actual para guardar cambios del sistema.',
            'current_password.current_password' => 'La contraseña actual no es correcta.',
        ]);

        $appName = trim($validated['app_name']);
        $appUrl = rtrim(trim($validated['app_url']), '/');
        $retentionYears = (int) $validated['rgpd_retention_years'];

        AppSetting::setValue('app_name', $appName);
        AppSetting::setValue('app_url', $appUrl);
        AppSetting::setValue('rgpd_retention_years', (string) $retentionYears);

        $envUpdates = [
            'APP_NAME' => $appName,
            'APP_URL' => $appUrl,
            'RGPD_RETENTION_YEARS' => (string) $retentionYears,
        ];

        if (! empty($validated['clear_backup_password'])) {
            AppSetting::setValue('backup_archive_password', null, true);
            $envUpdates['BACKUP_ARCHIVE_PASSWORD'] = '';
        } elseif (! empty($validated['backup_password'])) {
            AppSetting::setValue('backup_archive_password', $validated['backup_password'], true);
            $envUpdates['BACKUP_ARCHIVE_PASSWORD'] = $validated['backup_password'];
        }

        try {
            $this->installation->writeEnvValues($envUpdates);
        } catch (Throwable $exception) {
            Log::warning('No se pudo sincronizar .env al guardar ajustes generales', [
                'error' => $exception->getMessage(),
            ]);
        }

        AppSetting::applySystemConfig();
        AccessLog::record($request, 'system_settings_updated', $request->user()->id);

        return redirect()
            ->route('system.general.index')
            ->with('status', 'Configuración general del sistema guardada correctamente.');
    }

    public function testDatabase(Request $request): JsonResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'db_connection' => ['required', Rule::in(['mysql', 'sqlite'])],
            'db_host' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9.\-:]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_username' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]*$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_password' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
        ]);

        if ($validated['db_connection'] === 'mysql' && ($validated['db_password'] ?? '') === '') {
            $validated['db_password'] = (string) config('database.connections.mysql.password', '');
        }

        try {
            $this->installation->testDatabaseConnection($validated);

            return response()->json([
                'ok' => true,
                'message' => 'Conexión establecida correctamente con la base de datos.',
            ]);
        } catch (Throwable $exception) {
            Log::warning('Error probando conexión BD desde panel de administración', [
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'ok' => false,
                'message' => 'No se pudo conectar con la base de datos. Revisa el servidor, puerto, nombre, usuario y contraseña.',
            ], 422);
        }
    }

    public function updateDatabase(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validateWithBag('databaseSettings', [
            'db_connection' => ['required', Rule::in(['mysql', 'sqlite'])],
            'db_host' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9.\-:]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'db_database' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]+$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_username' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[^\r\n\0]*$/',
                Rule::requiredIf($request->input('db_connection') === 'mysql'),
            ],
            'db_password' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
            'run_migrations' => ['nullable', 'boolean'],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Introduce tu contraseña actual para modificar la conexión de base de datos.',
            'current_password.current_password' => 'La contraseña actual no es correcta.',
        ]);

        $driver = (string) $validated['db_connection'];
        $dbPassword = ($validated['db_password'] ?? '') !== ''
            ? (string) $validated['db_password']
            : (string) config('database.connections.mysql.password', '');

        $connectionPayload = [
            'db_connection' => $driver,
            'db_host' => $driver === 'mysql' ? (string) ($validated['db_host'] ?? '127.0.0.1') : '127.0.0.1',
            'db_port' => $driver === 'mysql' ? (string) ($validated['db_port'] ?? '3306') : '3306',
            'db_database' => $driver === 'sqlite'
                ? database_path('database.sqlite')
                : (string) $validated['db_database'],
            'db_username' => $driver === 'mysql' ? (string) ($validated['db_username'] ?? '') : '',
            'db_password' => $driver === 'mysql' ? $dbPassword : '',
        ];

        $adminId = $request->user()->id;

        try {
            $this->installation->testDatabaseConnection($connectionPayload);

            $this->installation->writeEnvValues([
                'DB_CONNECTION' => $driver,
                'DB_URL' => '',
                'DB_HOST' => $connectionPayload['db_host'],
                'DB_PORT' => $connectionPayload['db_port'],
                'DB_DATABASE' => $connectionPayload['db_database'],
                'DB_USERNAME' => $connectionPayload['db_username'],
                'DB_PASSWORD' => $connectionPayload['db_password'],
            ]);

            if (! empty($validated['run_migrations'])) {
                Config::set('database.default', $driver);
                Config::set("database.connections.{$driver}.url", null);

                if ($driver === 'mysql') {
                    Config::set('database.connections.mysql.host', $connectionPayload['db_host']);
                    Config::set('database.connections.mysql.port', $connectionPayload['db_port']);
                    Config::set('database.connections.mysql.database', $connectionPayload['db_database']);
                    Config::set('database.connections.mysql.username', $connectionPayload['db_username']);
                    Config::set('database.connections.mysql.password', $connectionPayload['db_password']);
                } else {
                    Config::set('database.connections.sqlite.database', $connectionPayload['db_database']);
                }

                DB::purge($driver);
                DB::reconnect($driver);

                Artisan::call('migrate', ['--force' => true]);
                Artisan::call('db:seed', [
                    '--class' => RolePermissionSeeder::class,
                    '--force' => true,
                ]);
            }

            try {
                AccessLog::record($request, 'database_settings_updated', $adminId);
            } catch (Throwable) {
                // Si se cambió a una BD distinta donde el ID del admin difiere, no bloquear respuesta
            }
        } catch (Throwable $exception) {
            Log::error('Error actualizando conexión de base de datos desde panel admin', [
                'error' => $exception->getMessage(),
            ]);

            return back()
                ->withInput($request->except(['db_password', 'current_password']))
                ->with('error', 'No se pudo aplicar la nueva conexión de base de datos. Verifica las credenciales y permisos de escritura en .env.');
        }

        return redirect()
            ->route('system.general.index')
            ->with('status', 'Conexión de base de datos verificada y actualizada correctamente.');
    }

    private function authorizeSettings(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('settings.manage'), 403);
    }
}
