<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\AppSetting;
use App\Services\InstallationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly InstallationService $installation,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public static function viewData(): array
    {
        return [
            'general' => [
                'app_name' => (string) AppSetting::getValue('app_name', config('app.name', 'Turnoges')),
                'app_url' => (string) AppSetting::getValue('app_url', config('app.url', 'http://localhost')),
                'rgpd_retention_years' => (int) AppSetting::getValue('rgpd_retention_years', config('retention.retention_years', 6)),
                'has_backup_password' => filled(AppSetting::getValue('backup_archive_password', config('backup.backup.password'))),
            ],
            'settings' => [
                'mail_mailer' => AppSetting::getValue('mail_mailer', config('mail.default', 'log')),
                'mail_host' => AppSetting::getValue('mail_host', config('mail.mailers.smtp.host', '')),
                'mail_port' => AppSetting::getValue('mail_port', (string) config('mail.mailers.smtp.port', '587')),
                'mail_username' => AppSetting::getValue('mail_username', config('mail.mailers.smtp.username', '')),
                'mail_encryption' => AppSetting::getValue('mail_encryption', 'tls'),
                'mail_from_address' => AppSetting::getValue('mail_from_address', config('mail.from.address', '')),
                'mail_from_name' => AppSetting::getValue('mail_from_name', config('mail.from.name', config('app.name', 'Turnoges'))),
                'has_password' => filled(AppSetting::getValue('mail_password')),
            ],
        ];
    }

    public function index(Request $request): View
    {
        $this->authorizeSettings($request);

        return view('system.general', self::viewData());
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'app_name' => ['required', 'string', 'max:80', 'regex:/^[^\r\n\0]+$/'],
            'app_url' => ['required', 'url:http,https', 'max:255', 'regex:/^[^\r\n\0]+$/'],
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

    private function authorizeSettings(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('settings.manage'), 403);
    }
}
