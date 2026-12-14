<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Turnoges') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('brand/turnoges-icon.svg') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#1F2A44">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="Turnoges">
        @vite('resources/js/app.js')
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        </script>
    </head>
    <body class="d-flex flex-column min-vh-100">
        <x-loading-screen />
        <div class="flex-grow-1">
            @include('layouts.navigation')

            @isset($header)
                <header class="bg-white border-bottom shadow-sm">
                    <div class="container py-3">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main class="py-4">
                <div class="container mb-3">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                            {{ match(session('status')) {
                                'shift-saved' => 'Turno guardado correctamente en tu calendario.',
                                'shift-deleted' => 'Turno eliminado del calendario.',
                                'profile-updated' => 'Perfil actualizado correctamente.',
                                'password-updated' => 'Contraseña actualizada correctamente.',
                                'two-factor-email-enabled' => 'Doble factor por correo electrónico activado.',
                                'two-factor-email-disabled' => 'Doble factor por correo electrónico desactivado.',
                                'two-factor-authentication-confirmed' => 'Aplicación autenticadora (2FA) confirmada correctamente.',
                                'rgpd-accepted' => 'Consentimiento RGPD registrado correctamente.',
                                'user-created' => 'Usuario creado correctamente.',
                                'user-updated' => 'Usuario actualizado correctamente.',
                                'user-deleted' => 'Usuario eliminado correctamente.',
                                'user-anonymized' => 'Usuario anonimizado conforme al derecho de supresión (RGPD).',
                                'backup-created' => 'Copia de seguridad cifrada creada correctamente.',
                                default => session('status'),
                            } }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif

                    @if (isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                            <strong>Revisa los errores del formulario:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif
                </div>

                {{ $slot }}
            </main>
        </div>

        <footer class="border-top py-3 mt-auto bg-white">
            <div class="container d-flex flex-wrap justify-content-between align-items-center text-secondary small gap-2">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="22" height="22">
                    <span>&copy; {{ date('Y') }} <strong>{{ config('app.name', 'Turnoges') }}</strong> · Gestión de Turnos</span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="{{ route('privacy') }}" class="link-secondary text-decoration-none fw-medium">
                        Política de Privacidad y RGPD
                    </a>
                </div>
            </div>
        </footer>

        <x-global-modals />
    </body>
</html>
