<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\AppSetting;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Encryption\Encrypter;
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
            $sqlitePath = $this->resolveSqliteDatabase($db);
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
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 5,
            PDO::MYSQL_ATTR_LOCAL_INFILE => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        ]);
    }

    /**
     * Ejecuta la instalación completa: prueba BD, escribe .env, migra, crea roles y admin y bloquea el instalador.
     *
     * @param  array<string, mixed>  $data
     */
    public function install(array $data, bool $writeEnv = true): User
    {
        $driver = (string) ($data['db_connection'] ?? config('database.default', 'sqlite'));
        if ($driver === 'sqlite') {
            $data['db_database'] = $this->resolveSqliteDatabase($data);
        }

        $this->testDatabaseConnection($data);

        $appName = trim((string) ($data['app_name'] ?? 'Turnoges')) ?: 'Turnoges';
        $appUrl = rtrim(trim((string) ($data['app_url'] ?? config('app.url', 'http://localhost'))), '/');
        $backupPassword = trim((string) ($data['backup_password'] ?? ''));

        if ($writeEnv) {
            $envUpdates = [
                'APP_NAME' => $appName,
                'APP_URL' => $appUrl,
                'SESSION_ENCRYPT' => 'true',
                'SESSION_HTTP_ONLY' => 'true',
                'SESSION_SAME_SITE' => 'lax',
                'DB_CONNECTION' => $driver,
                'DB_URL' => '',
                'DB_HOST' => $driver === 'mysql' ? (string) ($data['db_host'] ?? '127.0.0.1') : '127.0.0.1',
                'DB_PORT' => $driver === 'mysql' ? (string) ($data['db_port'] ?? '3306') : '3306',
                'DB_DATABASE' => (string) $data['db_database'],
                'DB_USERNAME' => $driver === 'mysql' ? (string) ($data['db_username'] ?? '') : '',
                'DB_PASSWORD' => $driver === 'mysql' ? (string) ($data['db_password'] ?? '') : '',
            ];

            if ($backupPassword !== '') {
                $envUpdates['BACKUP_ARCHIVE_PASSWORD'] = $backupPassword;
            }

            if (blank(config('app.key'))) {
                $envUpdates['APP_KEY'] = 'base64:'.base64_encode(
                    Encrypter::generateKey((string) config('app.cipher'))
                );
            }

            $this->writeEnvValues($envUpdates);
            if (isset($envUpdates['APP_KEY'])) {
                Config::set('app.key', $envUpdates['APP_KEY']);
            }
        }

        // Aplicar conexión de BD en el proceso actual
        Config::set('app.name', $appName);
        Config::set('app.url', $appUrl);
        Config::set('database.default', $driver);
        Config::set("database.connections.{$driver}.url", null);

        if ($driver === 'mysql') {
            Config::set('database.connections.mysql.host', (string) ($data['db_host'] ?? '127.0.0.1'));
            Config::set('database.connections.mysql.port', (string) ($data['db_port'] ?? '3306'));
            Config::set('database.connections.mysql.database', (string) $data['db_database']);
            Config::set('database.connections.mysql.username', (string) ($data['db_username'] ?? ''));
            Config::set('database.connections.mysql.password', (string) ($data['db_password'] ?? ''));
        } elseif ($driver === 'sqlite') {
            Config::set('database.connections.sqlite.database', (string) $data['db_database']);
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
     * @param  array<string, mixed>  $data
     */
    private function resolveSqliteDatabase(array $data): string
    {
        if (app()->runningUnitTests() && ($data['db_database'] ?? null) === ':memory:') {
            return ':memory:';
        }

        return database_path('database.sqlite');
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
        $originalContent = $content;
        $preserveServeTimestamp = $this->shouldPreserveServeTimestamp() && File::exists($path);
        $originalModifiedAt = $preserveServeTimestamp ? File::lastModified($path) : null;
        $originalPermissions = $preserveServeTimestamp ? fileperms($path) : false;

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

        if ($content === $originalContent) {
            return;
        }

        if ($preserveServeTimestamp) {
            // The built-in server restarts on .env timestamp changes and can terminate this request.
            $temporaryPath = tempnam(dirname($path), '.env-install-');
            if ($temporaryPath === false) {
                throw new RuntimeException('No se pudo preparar la actualización segura del archivo .env.');
            }

            try {
                if (File::put($temporaryPath, $content) === false) {
                    throw new RuntimeException('No se pudo escribir el archivo temporal de configuración.');
                }

                if ($originalPermissions !== false && ! chmod($temporaryPath, $originalPermissions & 0777)) {
                    throw new RuntimeException('No se pudieron conservar los permisos del archivo .env.');
                }

                if (! touch($temporaryPath, $originalModifiedAt) || ! rename($temporaryPath, $path)) {
                    throw new RuntimeException('No se pudo actualizar el archivo .env sin interrumpir el servidor.');
                }
            } finally {
                if (File::exists($temporaryPath)) {
                    File::delete($temporaryPath);
                }
            }

            return;
        }

        if (File::put($path, $content) === false) {
            throw new RuntimeException('No se pudo escribir el archivo .env.');
        }
    }

    protected function shouldPreserveServeTimestamp(): bool
    {
        return PHP_SAPI === 'cli-server';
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
