<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogAccessEvent
{
    public function handle(Request $request, Closure $next): Response
    {
        $preUserId = Auth::id();
        $preChallengedId = $request->session()->get('login.id');

        $response = $next($request);

        $this->maybeLog($request, $response, $preUserId, $preChallengedId);

        return $response;
    }

    private function maybeLog(Request $request, Response $response, int|string|null $preUserId, mixed $preChallengedId): void
    {
        $routeName = $request->route()?->getName();

        if (($routeName === 'login' || $request->is('login')) && $request->isMethod('POST')) {
            $userId = Auth::id();
            $challengedId = $request->session()->get('login.id');

            if ($response->isRedirection() && $userId !== null) {
                AccessLog::record($request, 'login', (int) $userId);
            } elseif ($response->isRedirection() && $userId === null && $challengedId === null) {
                AccessLog::record($request, 'failed_login');
            }

            return;
        }

        if ($routeName === 'two-factor.login.store' && $request->isMethod('POST')) {
            $userId = Auth::id();

            if ($userId !== null) {
                AccessLog::record($request, 'login_2fa', (int) $userId);
            } else {
                AccessLog::record(
                    $request,
                    'two_factor_failed',
                    is_numeric($preChallengedId) ? (int) $preChallengedId : null
                );
            }

            return;
        }

        if ($routeName === 'two-factor.confirm' && $request->isMethod('POST') && $preUserId !== null) {
            if ($request->user()?->fresh()?->two_factor_confirmed_at !== null) {
                AccessLog::record($request, 'two_factor_totp_confirmed', (int) $preUserId);
            }

            return;
        }

        if ($routeName === 'two-factor.disable' && $request->isMethod('DELETE') && $preUserId !== null) {
            if ($request->user()?->fresh()?->two_factor_secret === null) {
                AccessLog::record($request, 'two_factor_totp_disabled', (int) $preUserId);
            }

            return;
        }

        if ($routeName === 'logout' && $request->isMethod('POST')) {
            $resolvedId = $preUserId ?? Auth::id();
            AccessLog::record($request, 'logout', $resolvedId !== null ? (int) $resolvedId : null);
        }
    }
}
