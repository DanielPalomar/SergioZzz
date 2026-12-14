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
    </head>
    <body>
        <x-loading-screen />

        <div class="tg-guest-shell">
            {{-- Panel izquierdo corporativo en escritorio --}}
            <aside class="tg-guest-showcase d-none d-lg-flex">
                <div class="position-relative" style="z-index: 1;">
                    <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none text-white">
                        <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="40" height="40">
                        <span class="fs-4 fw-bold" style="letter-spacing: -0.025em;">Turnoges</span>
                    </a>
                </div>

                <div class="position-relative my-auto py-4" style="z-index: 1;">
                    <h2 class="display-6 fw-bold mb-3" style="letter-spacing: -0.03em; max-width: 440px;">
                        Tus turnos, horas y cambios en un vistazo.
                    </h2>
                    <p class="text-white-50 mb-4" style="max-width: 410px;">
                        Visualiza mañanas, tardes, noches y dobles a todo color, controla tus cambios pendientes y descarga tus informes mensuales y anuales.
                    </p>

                    {{-- Vista previa visual con la paleta oficial Turnoges --}}
                    <div class="tg-mini-preview">
                        <div class="d-flex align-items-center justify-content-between mb-3 small">
                            <span class="fw-bold text-white">Ejemplo de semana</span>
                            <span class="text-white-50">M 7h · T 7h · N 10h</span>
                        </div>
                        <div class="tg-mini-grid">
                            <div class="tg-mini-tile" style="background: #F5A623; color: #1F2A44;"><span>1</span><span>M</span></div>
                            <div class="tg-mini-tile" style="background: #F5A623; color: #1F2A44;"><span>2</span><span>M</span></div>
                            <div class="tg-mini-tile" style="background: #2F80ED; color: #FFFFFF;"><span>3</span><span>T</span></div>
                            <div class="tg-mini-tile" style="background: #E07A5F; color: #FFFFFF;"><span>4</span><span>N</span></div>
                            <div class="tg-mini-tile" style="background: #2E9E5B; color: #FFFFFF;"><span>5</span><span>LC</span></div>
                            <div class="tg-mini-tile" style="background: #8E44AD; color: #FFFFFF;"><span>6</span><span>MT</span></div>
                            <div class="tg-mini-tile" style="background: #F06292; color: #FFFFFF;"><span>7</span><span>V</span></div>
                        </div>
                    </div>
                </div>

                <div class="position-relative small text-white-50" style="z-index: 1;">
                    Calendario privado por persona · Cumplimiento RGPD
                </div>
            </aside>

            {{-- Columna derecha: Formulario limpio + selector Claro/Oscuro --}}
            <main class="tg-guest-form-col">
                <div class="d-flex align-items-center justify-content-between mb-4">
                    <a href="{{ route('home') }}" class="d-inline-flex d-lg-none align-items-center gap-2 text-decoration-none">
                        <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="34" height="34">
                        <span class="fs-4 fw-bold text-dark" style="letter-spacing: -0.025em;">Turnoges</span>
                    </a>
                    <span class="d-none d-lg-inline"></span>
                    <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Cambiar modo claro / oscuro" aria-label="Cambiar modo claro / oscuro">
                        <span class="tg-theme-icon-sun">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                        </span>
                        <span class="tg-theme-icon-moon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        </span>
                    </button>
                </div>

                <div class="tg-auth-card p-4 p-md-5">
                    {{ $slot }}
                </div>

                <div class="text-center mt-4 small text-secondary">
                    <a href="{{ route('privacy') }}" class="link-secondary text-decoration-none">
                        Política de Privacidad y Protección de Datos (RGPD)
                    </a>
                </div>
            </main>
        </div>
    </body>
</html>
