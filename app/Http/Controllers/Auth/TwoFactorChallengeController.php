<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\User;
use App\Notifications\TwoFactorEmailCodeNotification;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Events\ValidTwoFactorAuthenticationCodeProvided;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;
use Throwable;

class TwoFactorChallengeController extends Controller
{
    public const EMAIL_OTP_TTL_MINUTES = 5;

    private const EMAIL_OTP_MAX_ATTEMPTS = 5;

    public function __construct(
        protected StatefulGuard $guard,
    ) {}

    public static function emailOtpCacheKey(int $userId): string
    {
        return "two_factor_email_otp:{$userId}";
    }

    public function create(TwoFactorLoginRequest $request): View
    {
        if (! $request->hasChallengedUser()) {
            throw new HttpResponseException(redirect()->route('login'));
        }

        /** @var User $user */
        $user = $request->challengedUser();

        return view('auth.two-factor-challenge', [
            'maskedEmail' => $this->maskEmail((string) $user->email),
            'canReceiveEmailCode' => (bool) $user->is_active,
            'hasTotp' => $user->hasTotpTwoFactor(),
            'hasEmailTwoFactor' => $user->hasEmailTwoFactor(),
        ]);
    }

    public function store(TwoFactorLoginRequest $request): mixed
    {
        if (! $request->hasChallengedUser()) {
            return redirect()->route('login');
        }

        if ($request->filled('code')) {
            $request->merge([
                'code' => preg_replace('/[\s-]+/', '', (string) $request->input('code')) ?? '',
            ]);
        }

        if ($request->filled('recovery_code')) {
            $request->merge([
                'recovery_code' => trim((string) $request->input('recovery_code')),
            ]);
        }

        /** @var User $user */
        $user = $request->challengedUser();

        if ($user->hasTotpTwoFactor() && ($recoveryCode = $request->validRecoveryCode())) {
            $user->replaceRecoveryCode($recoveryCode);
            Cache::forget(self::emailOtpCacheKey($user->id));
        } elseif ($user->hasTotpTwoFactor() && $request->hasValidCode()) {
            Cache::forget(self::emailOtpCacheKey($user->id));
        } elseif ($this->hasValidEmailOtp($request, $user)) {
            $request->session()->forget('login.id');
        } else {
            event(new TwoFactorAuthenticationFailed($user));

            return app(FailedTwoFactorLoginResponse::class)->toResponse($request);
        }

        event(new ValidTwoFactorAuthenticationCodeProvided($user));

        $this->guard->login($user, $request->remember());

        $request->session()->regenerate();
        $request->session()->passwordConfirmed();

        $intended = $request->session()->get('url.intended');
        if ($intended === url('/') || $intended === url('/login') || empty($intended)) {
            $request->session()->forget('url.intended');

            return redirect()->route('calendar.index');
        }

        return app(TwoFactorLoginResponse::class);
    }

    public function sendEmailCode(TwoFactorLoginRequest $request): RedirectResponse
    {
        if (! $request->hasChallengedUser()) {
            return redirect()->route('login');
        }

        /** @var User $user */
        $user = $request->challengedUser();

        if (! $user->is_active) {
            return redirect()->route('two-factor.login')->withErrors([
                'code' => 'Esta cuenta no está activa para recibir códigos temporales.',
            ]);
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        Cache::put(self::emailOtpCacheKey($user->id), [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(self::EMAIL_OTP_TTL_MINUTES));

        try {
            $user->notify(new TwoFactorEmailCodeNotification($code, (string) $request->ip()));
            AccessLog::record($request, 'two_factor_email_sent', $user->id);
        } catch (Throwable $exception) {
            Cache::forget(self::emailOtpCacheKey($user->id));
            Log::error('Error enviando código 2FA por correo', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return redirect()->route('two-factor.login')->withErrors([
                'code' => 'No se pudo enviar el correo en este momento. Comprueba la configuración SMTP o utiliza un código de recuperación.',
            ]);
        }

        return redirect()->route('two-factor.login')->with('status', 'two-factor-email-sent');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget(['login.id', 'login.remember']);

        return redirect()->route('login');
    }

    private function hasValidEmailOtp(TwoFactorLoginRequest $request, User $user): bool
    {
        $submitted = (string) $request->input('code', '');

        if (! preg_match('/^\d{6}$/', $submitted)) {
            return false;
        }

        $cacheKey = self::emailOtpCacheKey($user->id);
        $payload = Cache::get($cacheKey);

        if (! is_array($payload) || empty($payload['hash'])) {
            return false;
        }

        $attempts = (int) ($payload['attempts'] ?? 0);

        if ($attempts >= self::EMAIL_OTP_MAX_ATTEMPTS) {
            Cache::forget($cacheKey);

            return false;
        }

        if (Hash::check($submitted, (string) $payload['hash'])) {
            Cache::forget($cacheKey);

            return true;
        }

        $attempts++;
        if ($attempts >= self::EMAIL_OTP_MAX_ATTEMPTS) {
            Cache::forget($cacheKey);
        } else {
            Cache::put($cacheKey, [
                'hash' => $payload['hash'],
                'attempts' => $attempts,
            ], now()->addMinutes(self::EMAIL_OTP_TTL_MINUTES));
        }

        return false;
    }

    private function maskEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return '***';
        }

        [$local, $domain] = explode('@', $email, 2);
        $visible = mb_substr($local, 0, min(2, max(1, mb_strlen($local) - 1)));

        return $visible.'***@'.$domain;
    }
}
