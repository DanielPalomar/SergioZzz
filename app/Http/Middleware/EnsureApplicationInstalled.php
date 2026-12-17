<?php

namespace App\Http\Middleware;

use App\Services\InstallationService;
use Closure;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureApplicationInstalled
{
    public function __construct(
        private readonly InstallationService $installation,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $isInstallerRoute = $request->is('instalar') || $request->is('instalar/*');
        $isHealthRoute = $request->is('up');

        if ($isHealthRoute) {
            return $next($request);
        }

        if (! $this->installation->isInstalled()) {
            // Mientras la BD aún no existe/migra, usamos sesión y caché en archivo para que /instalar, CSRF y throttle funcionen
            Config::set('session.driver', 'file');
            Config::set('cache.default', 'file');
            Config::set('cache.limiter', 'file');
            try {
                Cache::forgetDriver();
            } catch (Throwable) {
                // Sin driver previo activo
            }

            if (blank(config('app.key'))) {
                $generatedKey = 'base64:'.base64_encode(
                    Encrypter::generateKey((string) config('app.cipher', 'AES-256-CBC'))
                );
                Config::set('app.key', $generatedKey);

                try {
                    $this->installation->writeEnvValues(['APP_KEY' => $generatedKey]);
                } catch (Throwable) {
                    // Clave en memoria suficiente para mostrar /instalar
                }
            }

            if ($isInstallerRoute) {
                return $next($request);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Turnoges está pendiente de instalación inicial.',
                ], Response::HTTP_SERVICE_UNAVAILABLE);
            }

            return redirect()->route('install.index');
        }

        // En modo operativo, el instalador queda completamente bloqueado
        if ($isInstallerRoute) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
