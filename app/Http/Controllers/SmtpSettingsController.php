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

        return view('system.general', SystemSettingsController::viewData());
    }

    public function update(Request $request): RedirectResponse
    {
        $this->authorizeSettings($request);

        $validated = $request->validate([
            'mail_mailer' => ['required', Rule::in(['smtp', 'log'])],
            'mail_host' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[A-Za-z0-9.\-]+$/',
                Rule::requiredIf($request->input('mail_mailer') === 'smtp'),
            ],
            'mail_port' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::requiredIf($request->input('mail_mailer') === 'smtp')],
            'mail_username' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
            'mail_password' => ['nullable', 'string', 'max:255', 'regex:/^[^\r\n\0]*$/'],
            'clear_password' => ['nullable', 'boolean'],
            'mail_encryption' => ['required', Rule::in(['tls', 'ssl', 'none'])],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:120', 'regex:/^[^\r\n\0]+$/'],
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Introduce tu contraseña actual para modificar el servidor SMTP.',
            'current_password.current_password' => 'La contraseña actual no es correcta.',
            'mail_host.regex' => 'El servidor SMTP solo puede contener letras, números, puntos y guiones.',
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
