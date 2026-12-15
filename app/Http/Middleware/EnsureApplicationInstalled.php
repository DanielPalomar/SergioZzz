<?php

namespace App\Http\Middleware;

use App\Services\InstallationService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Symfony\Component\HttpFoundation\Response;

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
            // Mientras la BD aún no existe/migra, usamos sesión y caché en archivo para que /instalar y CSRF funcionen
            Config::set('session.driver', 'file');
            Config::set('cache.default', 'file');

            if ($isInstallerRoute) {
                return $next($request);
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
