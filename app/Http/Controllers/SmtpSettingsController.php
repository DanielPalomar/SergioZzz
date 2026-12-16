<?php

namespace App\Http\Controllers;

use App\Mail\SmtpTestMail;
use App\Models\AccessLog;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class SmtpSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeSettings($request);

        return view('system.smtp', [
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
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'mail_mailer' => ['required', Rule::in(['smtp', 'log'])],
            'mail_host' => ['nullable', 'string', 'max:255', Rule::requiredIf($request->input('mail_mailer') === 'smtp')],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::requiredIf($request->input('mail_mailer') === 'smtp')],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'clear_password' => ['nullable', 'boolean'],
            'mail_encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:120'],
        ]);

        AppSetting::setValue('mail_mailer', $validated['mail_mailer']);
        AppSetting::setValue('mail_host', $validated['mail_host'] ?? '');
        AppSetting::setValue('mail_port', (string) ($validated['mail_port'] ?? 587));
        AppSetting::setValue('mail_username', $validated['mail_username'] ?? '');
        AppSetting::setValue('mail_encryption', $validated['mail_encryption']);
        AppSetting::setValue('mail_from_address', $validated['mail_from_address']);
        AppSetting::setValue('mail_from_name', $validated['mail_from_name']);

        if (! empty($validated['clear_password'])) {
            AppSetting::setValue('mail_password', null, true);
        } elseif (isset($validated['mail_password']) && $validated['mail_password'] !== '') {
            AppSetting::setValue('mail_password', $validated['mail_password'], true);
        }

        AppSetting::applyMailConfig();
        AccessLog::record($request, 'smtp_settings_updated', $request->user()->id);

        return redirect()
            ->route('system.smtp.index')
            ->with('status', 'Configuración de correo SMTP guardada correctamente.');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        AppSetting::applyMailConfig();

        try {
            Mail::to($validated['test_email'])->send(new SmtpTestMail($request->user()->email));
            AccessLog::record($request, 'smtp_test_sent', $request->user()->id);

            return redirect()
                ->route('system.smtp.index')
                ->with('status', "Correo de prueba enviado correctamente a {$validated['test_email']}.");
        } catch (Throwable $exception) {
            Log::warning('Error al enviar correo SMTP de prueba', [
                'to' => $validated['test_email'],
                'error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('system.smtp.index')
                ->with('error', 'No se pudo enviar el correo de prueba. Revisa el servidor, puerto, cifrado, credenciales SMTP o consulta el registro de la aplicación.');
        }
    }

    private function authorizeSettings(Request $request): void
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('settings.manage'), 403);
    }
}
