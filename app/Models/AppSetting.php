<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AppSetting extends Model
{
    private const LEGACY_CACHE_KEY = 'turnoges:app_settings';

    private const CACHE_KEY = 'turnoges:app_settings:v2';

    /**
     * Caché descifrada únicamente en memoria RAM de la petición actual (nunca en la tabla `cache` de BD).
     *
     * @var array<string, string|null>|null
     */
    private static ?array $runtimeDecrypted = null;

    protected $fillable = [
        'key',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        $all = static::allCached();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function setValue(string $key, ?string $value, bool $encrypt = false): void
    {
        $stored = ($encrypt && $value !== null && $value !== '')
            ? Crypt::encryptString($value)
            : $value;

        static::updateOrCreate(
            ['key' => $key],
            [
                'value' => $stored,
                'is_encrypted' => $encrypt,
            ]
        );

        static::forgetCache();
    }

    /**
     * @return array<string, string|null>
     */
    public static function allCached(): array
    {
        if (static::$runtimeDecrypted !== null) {
            return static::$runtimeDecrypted;
        }

        try {
            if (! Schema::hasTable('app_settings')) {
                return [];
            }

            // En la caché persistente (BD/archivo) solo guardamos el ciphertext cifrado, jamás secretos en texto plano
            $rawRows = Cache::rememberForever(self::CACHE_KEY, function (): array {
                try {
                    Cache::forget(self::LEGACY_CACHE_KEY);
                } catch (Throwable) {
                }

                $rows = [];
                foreach (static::query()->get(['key', 'value', 'is_encrypted']) as $setting) {
                    $rows[$setting->key] = [
                        'v' => $setting->value,
                        'e' => (bool) $setting->is_encrypted,
                    ];
                }

                return $rows;
            });

            $result = [];
            foreach ($rawRows as $key => $entry) {
                if (! is_array($entry)) {
                    continue;
                }
                $val = $entry['v'] ?? null;
                if (! empty($entry['e']) && is_string($val) && $val !== '') {
                    try {
                        $val = Crypt::decryptString($val);
                    } catch (Throwable) {
                        $val = null;
                    }
                }
                $result[(string) $key] = $val;
            }

            static::$runtimeDecrypted = $result;

            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    public static function forgetCache(): void
    {
        static::$runtimeDecrypted = null;

        try {
            Cache::forget(self::CACHE_KEY);
            Cache::forget(self::LEGACY_CACHE_KEY);
        } catch (Throwable) {
            // Ignora si el driver de caché aún no está inicializado
        }
    }

    /**
     * Aplica en tiempo de ejecución los ajustes generales, backups, RGPD y SMTP guardados por el administrador.
     */
    public static function applySystemConfig(): void
    {
        $settings = static::allCached();

        if (! empty($settings['app_name'])) {
            Config::set('app.name', $settings['app_name']);
        }

        if (! empty($settings['app_url'])) {
            Config::set('app.url', $settings['app_url']);
        }

        if (! empty($settings['rgpd_retention_years']) && is_numeric($settings['rgpd_retention_years'])) {
            Config::set('retention.retention_years', (int) $settings['rgpd_retention_years']);
        }

        if (array_key_exists('backup_archive_password', $settings)) {
            Config::set('backup.backup.password', $settings['backup_archive_password'] ?: null);
            Config::set(
                'backup.backup.encryption',
                filled($settings['backup_archive_password']) ? 'default' : false
            );
        }

        static::applyMailConfig();
    }

    /**
     * Inyecta la configuración SMTP guardada por el administrador en config('mail.*').
     */
    public static function applyMailConfig(): void
    {
        $settings = static::allCached();

        if (empty($settings['mail_mailer'])) {
            return;
        }

        $mailer = $settings['mail_mailer'];
        if (! in_array($mailer, ['smtp', 'log'], true)) {
            return;
        }

        Config::set('mail.default', $mailer);

        if ($mailer === 'smtp' && ! empty($settings['mail_host'])) {
            $security = $settings['mail_encryption'] ?? 'tls';
            $scheme = match ($security) {
                'ssl' => 'smtps',
                default => 'smtp',
            };

            Config::set('mail.mailers.smtp.scheme', $scheme);
            Config::set('mail.mailers.smtp.host', $settings['mail_host']);
            Config::set('mail.mailers.smtp.port', (int) ($settings['mail_port'] ?? 587));
            Config::set('mail.mailers.smtp.username', $settings['mail_username'] ?: null);
            Config::set('mail.mailers.smtp.password', $settings['mail_password'] ?: null);
            Config::set('mail.mailers.smtp.timeout', 15);
            Config::set('mail.mailers.smtp.auto_tls', $security !== 'none');
        }

        if (! empty($settings['mail_from_address'])) {
            Config::set('mail.from.address', $settings['mail_from_address']);
        }

        if (! empty($settings['mail_from_name'])) {
            Config::set('mail.from.name', $settings['mail_from_name']);
        }

        try {
            Mail::purge('smtp');
        } catch (Throwable) {
            // Sin instancia activa aún
        }
    }
}
