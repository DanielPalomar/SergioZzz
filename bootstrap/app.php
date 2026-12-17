<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureApplicationInstalled;
use App\Http\Middleware\LogAccessEvent;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = env('TRUSTED_PROXIES', '127.0.0.1');
        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $proxies = $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies))));

            if ($proxies !== []) {
                $middleware->trustProxies(at: $proxies);
            }
        }

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->prependToGroup('web', EnsureApplicationInstalled::class);
        $middleware->appendToGroup('web', EnsureActiveUser::class);
        $middleware->appendToGroup('web', LogAccessEvent::class);
        $middleware->appendToGroup('web', SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->expectsJson()
                || $exception instanceof AuthenticationException
                || $exception instanceof ValidationException
                || $exception instanceof HttpResponseException) {
                return null;
            }

            if (config('app.debug') && ! ($exception instanceof HttpExceptionInterface)) {
                return null;
            }

            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : 500;

            $names = [
                400 => 'Solicitud incorrecta',
                401 => 'No autenticado',
                403 => 'Acceso denegado',
                404 => 'Página no encontrada',
                405 => 'Método no permitido',
                419 => 'Sesión caducada',
                429 => 'Demasiadas solicitudes',
                500 => 'Error interno del servidor',
                503 => 'Servicio no disponible',
            ];

            $name = $names[$status] ?? (HttpResponse::$statusTexts[$status] ?? 'Error');

            return response()->view('errors.generic', [
                'errorCode' => $status,
                'errorName' => $name,
            ], $status);
        });
    })->create();
