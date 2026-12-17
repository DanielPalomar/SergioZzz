<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\AccessLog;
use App\Models\User;
use App\Notifications\TwoFactorEmailCodeNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        /** @var User $user */
        $user = $request->user();

        if ($user->requiresTwoFactorChallenge()) {
            $request->session()->put([
                'login.id' => $user->getAuthIdentifier(),
                'login.remember' => $request->boolean('remember'),
            ]);
            Auth::guard('web')->logout();

            $status = null;
            if ($user->hasEmailTwoFactor()) {
                $status = $this->dispatchInitialEmailOtp($request, $user);
            }

            return redirect()->route('two-factor.login')->with('status', $status);
        }

        $request->session()->regenerate();
        $request->session()->passwordConfirmed();

        $intended = $request->session()->get('url.intended');
        if ($intended === url('/') || $intended === url('/login') || empty($intended)) {
            $request->session()->forget('url.intended');

            return redirect()->route('calendar.index');
        }

        return redirect()->intended(route('calendar.index', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function dispatchInitialEmailOtp(Request $request, User $user): ?string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = TwoFactorChallengeController::emailOtpCacheKey($user->id);

        Cache::put($cacheKey, [
            'hash' => Hash::make($code),
            'attempts' => 0,
        ], now()->addMinutes(TwoFactorChallengeController::EMAIL_OTP_TTL_MINUTES));

        try {
            $user->notify(new TwoFactorEmailCodeNotification($code, (string) $request->ip()));
            AccessLog::record($request, 'two_factor_email_sent', $user->id);

            return 'two-factor-email-sent';
        } catch (Throwable $exception) {
            Cache::forget($cacheKey);
            Log::error('Error enviando código 2FA inicial por correo', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return 'two-factor-email-failed';
        }
    }
}
