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
        <script>
            (function () {
                try {
                    var saved = localStorage.getItem('tg_theme');
                    var preferred = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    document.documentElement.setAttribute('data-theme', saved || preferred);
                } catch (e) {}
            })();
        </script>
        @vite('resources/js/app.js')
        <script>
            if ('serviceWorker' in navigator) {
                window.addEventListener('load', () => {
                    navigator.serviceWorker.register('/sw.js').catch(() => {});
                });
            }
        </script>
    </head>
    <body class="d-flex flex-column min-vh-100 has-mobile-nav">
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
                                'two-factor-authentication-enabled' => 'App autenticadora iniciada.',
                                'two-factor-authentication-confirmed' => 'App autenticadora vinculada.',
                                'two-factor-authentication-disabled' => 'App autenticadora desvinculada.',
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

        <footer class="tg-footer mt-auto">
            <div class="container py-4">
                <div class="row g-4 align-items-center justify-content-between">
                    <div class="col-12 col-md-5">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="22" height="22">
                            <span class="fw-bold" style="letter-spacing: -0.02em;">Turnoges</span>
                            <span class="d-inline-flex align-items-center gap-1 ms-1" aria-hidden="true">
                                <span class="tg-footer-dot" style="background: #F5A623;"></span>
                                <span class="tg-footer-dot" style="background: #2F80ED;"></span>
                                <span class="tg-footer-dot" style="background: #E07A5F;"></span>
                                <span class="tg-footer-dot" style="background: #2E9E5B;"></span>
                            </span>
                        </div>
                        <p class="small text-secondary mb-0">
                            Tu espacio privado para organizar turnos, horas y cambios de forma clara.
                        </p>
                    </div>

                    <div class="col-12 col-md-7">
                        <div class="d-flex flex-wrap justify-content-md-end gap-3 small">
                            <a href="{{ route('calendar.index') }}" class="tg-footer-link">Calendario</a>
                            <a href="{{ route('reports.index') }}" class="tg-footer-link">Informes</a>
                            @role('admin')
                                <a href="{{ route('users.index') }}" class="tg-footer-link">Personas</a>
                                <a href="{{ route('backups.index') }}" class="tg-footer-link">Copias</a>
                                <a href="{{ route('system.general.index') }}" class="tg-footer-link">Ajustes</a>
                            @endrole
                            <a href="{{ route('profile.edit') }}" class="tg-footer-link">Mi cuenta</a>
                            <a href="{{ route('privacy') }}" class="tg-footer-link">Privacidad y RGPD</a>
                        </div>
                    </div>
                </div>

                <div class="tg-footer-bottom d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 small text-secondary">
                    <span>© {{ date('Y') }} Turnoges · Calendarios aislados por persona</span>
                    <button type="button" class="btn btn-link btn-sm p-0 text-secondary text-decoration-none small" onclick="window.toggleTurnogesTheme()">
                        Cambiar tema claro / oscuro
                    </button>
                </div>
            </div>
        </footer>

        <nav class="tg-mobile-nav d-md-none" aria-label="Navegación móvil">
            <div class="d-flex align-items-center justify-content-around gap-1">
                <a href="{{ route('calendar.index') }}" class="tg-mobile-nav-link {{ request()->routeIs('calendar.*') ? 'active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                    <span>Calendario</span>
                </a>
                <a href="{{ route('reports.index') }}" class="tg-mobile-nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span>Informes</span>
                </a>
                @role('admin')
                    <a href="{{ route('users.index') }}" class="tg-mobile-nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        <span>Equipo</span>
                    </a>
                @endrole
                <a href="{{ route('profile.edit') }}" class="tg-mobile-nav-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span>Perfil</span>
                </a>
            </div>
        </nav>

        <x-global-modals />
    </body>
</html>
