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
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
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

            <main class="py-4">
                <div class="container">
                    @isset($header)
                        <div class="tg-page-head">
                            {{ $header }}
                        </div>
                    @endisset

                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show py-2 px-3 small mb-3" role="alert">
                            {{ match(session('status')) {
                                'shift-saved' => 'Turno guardado en tu calendario.',
                                'shift-deleted' => 'Turno quitado del calendario.',
                                'profile-updated' => 'Tus datos se han guardado.',
                                'password-updated' => 'Contraseña actualizada.',
                                'two-factor-email-enabled' => 'Verificación por correo activada.',
                                'two-factor-email-disabled' => 'Verificación por correo desactivada.',
                                'two-factor-authentication-confirmed' => 'App autenticadora vinculada.',
                                'rgpd-accepted' => 'Preferencias de privacidad guardadas.',
                                'user-created' => 'Cuenta creada correctamente.',
                                'user-updated' => 'Cambios guardados.',
                                'user-deleted' => 'Cuenta eliminada.',
                                'user-anonymized' => 'Datos personales anonimizados.',
                                'backup-created' => 'Copia cifrada generada.',
                                default => session('status'),
                            } }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small mb-3" role="alert">
                            {{ session('error') }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif

                    @if (isset($errors) && $errors->any())
                        <div class="alert alert-danger alert-dismissible fade show py-2 px-3 small mb-3" role="alert">
                            <strong>Un momento, revisa estos campos:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                        </div>
                    @endif
                </div>

                {{ $slot }}
            </main>
        </div>

        <footer class="py-4 mt-auto">
            <div class="container d-flex flex-wrap justify-content-between align-items-center text-secondary small gap-2">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="20" height="20">
                    <span>Turnoges · {{ date('Y') }}</span>
                </div>
                <a href="{{ route('privacy') }}" class="link-secondary text-decoration-none">
                    Privacidad y datos
                </a>
            </div>
        </footer>

        <x-global-modals />
    </body>
</html>
