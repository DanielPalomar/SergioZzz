<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

class InstallationService
{
    public function lockPath(): string
    {
        return storage_path('app/installed.lock');
    }

    public function isInstalled(): bool
    {
        if (app()->runningUnitTests() && ! config('app.installer_test_mode', false)) {
            return true;
        }

        return File::exists($this->lockPath());
    }

    public function markInstalled(?string $appUrl = null): void
    {
        $directory = dirname($this->lockPath());
        if (! File::isDirectory($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        File::put($this->lockPath(), json_encode([
            'installed_at' => now()->toIso8601String(),
            'app' => config('app.name', 'Turnoges'),
            'url' => $appUrl ?? config('app.url'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    public function markUninstalled(): void
    {
        if (File::exists($this->lockPath())) {
            File::delete($this->lockPath());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function checkRequirements(): array
    {
        $extensions = ['pdo', 'mbstring', 'openssl', 'zip', 'fileinfo', 'ctype', 'json'];
        $extChecks = [];
        foreach ($extensions as $ext) {
            $extChecks[$ext] = extension_loaded($ext);
        }

        $envPath = base_path('.env');
        $envWritable = File::exists($envPath) ? is_writable($envPath) : is_writable(base_path());

        $paths = [
            'storage/' => is_writable(storage_path()),
            'bootstrap/cache/' => is_writable(base_path('bootstrap/cache')),
            '.env' => $envWritable,
        ];

        $phpOk = version_compare(PHP_VERSION, '8.2.0', '>=');
        $allOk = $phpOk
            && ! in_array(false, $extChecks, true)
            && ! in_array(false, $paths, true);

        return [
            'php_version' => PHP_VERSION,
            'php_ok' => $phpOk,
            'extensions' => $extChecks,
            'paths' => $paths,
            'all_ok' => $allOk,
        ];
    }

    /**
     * Prueba la conexión de base de datos mediante PDO nativo antes de escribir .env.
     *
     * @param  array<string, mixed>  $db
     */
    public function testDatabaseConnection(array $db): void
    {
        $driver = (string) ($db['db_connection'] ?? 'mysql');

        if ($driver === 'sqlite') {
            // Nunca permitir rutas SQLite arbitrarias desde input del usuario
            $sqlitePath = (app()->runningUnitTests() && ($db['db_database'] ?? null) === ':memory:')
                ? ':memory:'
                : database_path('database.sqlite');

            if ($sqlitePath !== ':memory:') {
                $dir = dirname($sqlitePath);
                if (! File::isDirectory($dir)) {
                    File::makeDirectory($dir, 0755, true);
                }
                if (! File::exists($sqlitePath)) {
                    File::put($sqlitePath, '');
                }
            }
            new PDO('sqlite:'.$sqlitePath);

            return;
        }

        $host = (string) ($db['db_host'] ?? '127.0.0.1');
        $port = (int) ($db['db_port'] ?? 3306);
        $database = (string) ($db['db_database'] ?? '');
        $username = (string) ($db['db_username'] ?? '');
        $password = (string) ($db['db_password'] ?? '');

        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

        new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
    }

    /**
     * Ejecuta la instalación completa: prueba BD, escribe .env, migra, crea roles y admin y bloquea el instalador.
     *
     * @param  array<string, mixed>  $data
     */
    public function install(array $data, bool $writeEnv = true): User
    {
        $this->testDatabaseConnection($data);

        $driver = (string) $data['db_connection'];
        $appName = trim((string) ($data['app_name'] ?? 'Turnoges')) ?: 'Turnoges';
        $appUrl = rtrim(trim((string) ($data['app_url'] ?? config('app.url', 'http://localhost'))), '/');
        $backupPassword = trim((string) ($data['backup_password'] ?? ''));

        if ($writeEnv) {
            $envUpdates = [
                'APP_NAME' => $appName,
                'APP_URL' => $appUrl,
                'DB_CONNECTION' => $driver,
                'DB_HOST' => $driver === 'mysql' ? (string) ($data['db_host'] ?? '127.0.0.1') : '127.0.0.1',
                'DB_PORT' => $driver === 'mysql' ? (string) ($data['db_port'] ?? '3306') : '3306',
                'DB_DATABASE' => $driver === 'sqlite'
                    ? database_path('database.sqlite')
                    : (string) $data['db_database'],
                'DB_USERNAME' => $driver === 'mysql' ? (string) ($data['db_username'] ?? '') : '',
                'DB_PASSWORD' => $driver === 'mysql' ? (string) ($data['db_password'] ?? '') : '',
            ];

            if ($backupPassword !== '') {
                $envUpdates['BACKUP_ARCHIVE_PASSWORD'] = $backupPassword;
            }

            $this->writeEnvValues($envUpdates);

            if (blank(config('app.key'))) {
                Artisan::call('key:generate', ['--force' => true]);
            }
        }

        // Aplicar conexión de BD en el proceso actual
        Config::set('app.name', $appName);
        Config::set('app.url', $appUrl);
        Config::set('database.default', $driver);

        if ($driver === 'mysql') {
            Config::set('database.connections.mysql.host', (string) ($data['db_host'] ?? '127.0.0.1'));
            Config::set('database.connections.mysql.port', (string) ($data['db_port'] ?? '3306'));
            Config::set('database.connections.mysql.database', (string) $data['db_database']);
            Config::set('database.connections.mysql.username', (string) ($data['db_username'] ?? ''));
            Config::set('database.connections.mysql.password', (string) ($data['db_password'] ?? ''));
        } else {
            $sqliteTarget = (app()->runningUnitTests() && ($data['db_database'] ?? null) === ':memory:')
                ? ':memory:'
                : database_path('database.sqlite');
            Config::set('database.connections.sqlite.database', $sqliteTarget);
        }

        DB::purge($driver);
        DB::reconnect($driver);

        // Migraciones y roles/permisos
        $migrateExit = Artisan::call('migrate', ['--force' => true]);
        if ($migrateExit !== 0) {
            throw new RuntimeException('No se pudieron ejecutar las migraciones de la base de datos.');
        }

        Artisan::call('db:seed', [
            '--class' => RolePermissionSeeder::class,
            '--force' => true,
        ]);

        // Crear cuenta administradora inicial
        $adminRole = Role::findOrCreate(UserRole::ADMIN->value, 'web');
        $adminEmail = strtolower(trim((string) $data['admin_email']));

        $admin = User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => trim((string) $data['admin_name']),
                'password' => Hash::make((string) $data['admin_password']),
                'is_active' => true,
            ]
        );

        $admin->forceFill([
            'email_verified_at' => now(),
            'rgpd_accepted_at' => now(),
            'is_active' => true,
        ])->save();

        $admin->syncRoles([$adminRole]);

        AppSetting::forgetCache();
        $this->markInstalled($appUrl);

        try {
            Artisan::call('config:clear');
            Artisan::call('route:clear');
        } catch (Throwable) {
            // Ignora si no es necesario
        }

        return $admin;
    }

    /**
     * Actualiza pares clave=valor en el archivo .env preservando el resto de líneas.
     *
     * @param  array<string, string>  $pairs
     */
    public function writeEnvValues(array $pairs, ?string $envPath = null): void
    {
        $path = $envPath ?? base_path('.env');

        if (! File::exists($path) && File::exists(base_path('.env.example'))) {
            File::copy(base_path('.env.example'), $path);
        }

        $content = File::exists($path) ? File::get($path) : '';

        foreach ($pairs as $key => $rawValue) {
            $escaped = $this->formatEnvValue($rawValue);
            $line = "{$key}={$escaped}";
            $pattern = "/^#?\s*".preg_quote($key, '/')."=.*$/m";

            if (preg_match($pattern, $content) === 1) {
                $content = (string) preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\$'], $line), $content, 1);
            } else {
                $content = rtrim($content, "\r\n")."\n{$line}\n";
            }
        }

        File::put($path, $content);
    }

    private function formatEnvValue(string $value): string
    {
        if (preg_match('/[\r\n\0]/', $value) === 1) {
            throw new InvalidArgumentException('Los valores de configuración no pueden contener saltos de línea ni bytes nulos.');
        }

        if ($value === '') {
            return '';
        }

        if (preg_match('/[\s#"\'\$]/', $value) === 1) {
            $escaped = str_replace(['\\', '"'], ['\\\\', '\"'], $value);

            return "\"{$escaped}\"";
        }

        return $value;
    }
}
