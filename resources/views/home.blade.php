<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#1F2A44">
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
<body class="d-flex flex-column min-vh-100">
    <header class="navbar navbar-turnoges py-2">
        <div class="container" style="max-width: 820px;">
            <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="26" height="26">
                <span>Turnoges</span>
            </a>

            <div class="d-flex align-items-center gap-2">
                <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Cambiar tema" aria-label="Cambiar tema">
                    <span class="tg-theme-icon-sun">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    </span>
                    <span class="tg-theme-icon-moon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </span>
                </button>
                @auth
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-dark px-3">Mi calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-dark px-3">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container" style="max-width: 720px;">
            <div class="text-center mb-5">
                <h1 class="h2 fw-bold mb-3">Tus turnos, siempre a mano</h1>
                <p class="text-secondary mx-auto mb-4" style="max-width: 500px;">
                    Organiza tu mes con colores, lleva tus horas al día y apunta cambios con compañeros desde el móvil o el ordenador.
                </p>
                <div class="d-flex justify-content-center gap-2">
                    @auth
                        <a href="{{ route('calendar.index') }}" class="btn btn-dark px-4 py-2">Abrir mi calendario</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-dark px-4 py-2">Entrar a mi calendario</a>
                    @endauth
                </div>
            </div>

            <div class="row g-3 text-center">
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body p-3 p-md-4">
                            <span class="tg-shift-swatch mb-2" style="background-color: #F5A623; width: 10px; height: 10px;"></span>
                            <h2 class="h6 fw-semibold mb-1">Tu mes claro</h2>
                            <p class="small text-secondary mb-0">Mañanas, tardes, noches, dobles y vacaciones a simple vista.</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body p-3 p-md-4">
                            <span class="tg-shift-swatch mb-2" style="background-color: #2F80ED; width: 10px; height: 10px;"></span>
                            <h2 class="h6 fw-semibold mb-1">Horas al día</h2>
                            <p class="small text-secondary mb-0">Suma automática e informes mensuales o anuales en PDF y Excel.</p>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card h-100">
                        <div class="card-body p-3 p-md-4">
                            <span class="tg-shift-swatch mb-2" style="background-color: #2E9E5B; width: 10px; height: 10px;"></span>
                            <h2 class="h6 fw-semibold mb-1">Cambios sin líos</h2>
                            <p class="small text-secondary mb-0">Anota con quién cambiaste y ten controlados los turnos pendientes.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="tg-footer mt-auto">
        <div class="container py-3" style="max-width: 820px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-secondary">
                <span>Turnoges · {{ date('Y') }}</span>
                <a href="{{ route('privacy') }}" class="tg-footer-link">Privacidad y RGPD</a>
            </div>
        </div>
    </footer>
</body>
</html>
