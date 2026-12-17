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
    <style>
        .tg-home-heading {
            font-size: clamp(2rem, 4.4vw, 2.75rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            line-height: 1.12;
        }
        .tg-home-list {
            border-top: 1px solid var(--tg-border);
            padding-top: 1.5rem;
            margin-top: 2rem;
        }
        .tg-color-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.28rem 0.62rem;
            border-radius: 0.4rem;
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            color: var(--tg-text);
        }
    </style>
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
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-warning text-dark fw-semibold px-3" style="background: #F5A623; border-color: #F5A623;">Mi calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-warning text-dark fw-semibold px-3" style="background: #F5A623; border-color: #F5A623;">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container" style="max-width: 720px;">
            <p class="small fw-semibold text-uppercase mb-2" style="color: #2F80ED; letter-spacing: 0.06em;">
                Cuadrante personal
            </p>
            <h1 class="tg-home-heading mb-3">
                Tus turnos, horas y cambios en un solo sitio.
            </h1>
            <p class="text-secondary mb-4" style="max-width: 540px; font-size: 1.02rem; line-height: 1.6;">
                Apunta mañanas, tardes, noches o turnos dobles en tu calendario personal, controla los cambios pendientes con tus compañeros y descarga tus resúmenes en PDF o Excel.
            </p>

            <div class="d-flex flex-wrap align-items-center gap-2">
                @auth
                    <a href="{{ route('calendar.index') }}" class="btn btn-dark px-4 py-2">Abrir mi calendario</a>
                    <a href="{{ route('reports.index') }}" class="btn btn-soft px-3 py-2">Informes</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-dark px-4 py-2">Entrar a mi calendario</a>
                    <a href="{{ route('privacy') }}" class="btn btn-soft px-3 py-2">Privacidad y RGPD</a>
                @endauth
            </div>

            <div class="tg-home-list">
                <div class="small text-secondary mb-2">Turnos disponibles</div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #F5A623;"></span>Mañana · 7h</span>
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #2F80ED;"></span>Tarde · 7h</span>
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #E07A5F;"></span>Noche · 10h</span>
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #8E44AD;"></span>Dobles · 14h / 17h</span>
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #2E9E5B;"></span>Libre por cambio</span>
                    <span class="tg-color-tag"><span class="tg-shift-swatch" style="background: #F06292;"></span>Vacaciones</span>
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
