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
        .tg-home-title {
            font-size: clamp(2.05rem, 4.8vw, 3rem);
            font-weight: 700;
            letter-spacing: -0.035em;
            line-height: 1.08;
            color: var(--tg-text);
        }
        .tg-home-lead {
            font-size: 1.04rem;
            line-height: 1.6;
            color: var(--tg-muted);
            max-width: 500px;
        }
        .tg-week-strip {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.45rem;
        }
        .tg-week-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            padding: 0.34rem 0.72rem;
            border-radius: 0.55rem;
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            color: var(--tg-text);
        }
        .tg-week-pill-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 22px;
            height: 22px;
            border-radius: 0.35rem;
            font-size: 0.68rem;
            font-weight: 700;
        }
        .tg-home-card {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-top-width: 3px;
            border-radius: 0.75rem;
            padding: 1.35rem;
            height: 100%;
            transition: border-color 0.15s ease;
        }
        .tg-home-card:hover {
            border-color: var(--tg-border-strong);
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="navbar navbar-turnoges py-2">
        <div class="container" style="max-width: 860px;">
            <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="28" height="28">
                <span style="letter-spacing: -0.03em;">Turnoges</span>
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
        <div class="container" style="max-width: 820px;">
            <div class="text-center mb-5">
                <h1 class="tg-home-title mb-3">
                    Tus turnos, <span style="color: #2F80ED;">siempre claros</span>
                </h1>
                <p class="tg-home-lead mx-auto mb-4">
                    Organiza tu mes con colores, suma tus horas automáticamente y lleva el control de los cambios con tus compañeros desde cualquier dispositivo.
                </p>

                <div class="d-flex justify-content-center gap-2 mb-4">
                    @auth
                        <a href="{{ route('calendar.index') }}" class="btn btn-dark px-4 py-2">Abrir mi calendario</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-dark px-4 py-2">Entrar a mi calendario</a>
                    @endauth
                </div>

                {{-- Muestra discreta con la paleta oficial Turnoges --}}
                <div class="tg-week-strip pt-1" aria-label="Colores de turnos">
                    <span class="tg-week-pill">
                        <span class="tg-week-pill-code" style="background: #F5A623; color: #1F2A44;">M</span>
                        <span>Mañana · 7h</span>
                    </span>
                    <span class="tg-week-pill">
                        <span class="tg-week-pill-code" style="background: #2F80ED; color: #FFFFFF;">T</span>
                        <span>Tarde · 7h</span>
                    </span>
                    <span class="tg-week-pill">
                        <span class="tg-week-pill-code" style="background: #E07A5F; color: #FFFFFF;">N</span>
                        <span>Noche · 10h</span>
                    </span>
                    <span class="tg-week-pill">
                        <span class="tg-week-pill-code" style="background: #2E9E5B; color: #FFFFFF;">LC</span>
                        <span>Libre cambio</span>
                    </span>
                    <span class="tg-week-pill">
                        <span class="tg-week-pill-code" style="background: #F06292; color: #FFFFFF;">V</span>
                        <span>Vacaciones</span>
                    </span>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <div class="tg-home-card" style="border-top-color: #F5A623;">
                        <h2 class="h6 fw-bold mb-1">Calendario a color</h2>
                        <p class="small text-secondary mb-0">
                            Mañanas, tardes, noches y turnos dobles en una cuadrícula clara, lista para móvil y ordenador.
                        </p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="tg-home-card" style="border-top-color: #2F80ED;">
                        <h2 class="h6 fw-bold mb-1">Horas e informes</h2>
                        <p class="small text-secondary mb-0">
                            Cómputo mensual y anual al instante, con descarga en PDF y Excel cuando lo necesites.
                        </p>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="tg-home-card" style="border-top-color: #2E9E5B;">
                        <h2 class="h6 fw-bold mb-1">Cambios sin olvidos</h2>
                        <p class="small text-secondary mb-0">
                            Registra con quién cambiaste cada día y ten siempre a la vista los turnos pendientes.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="tg-footer mt-auto">
        <div class="container py-3" style="max-width: 860px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-secondary">
                <span class="fw-medium">Turnoges · {{ date('Y') }}</span>
                <a href="{{ route('privacy') }}" class="tg-footer-link">Privacidad y RGPD</a>
            </div>
        </div>
    </footer>
</body>
</html>
