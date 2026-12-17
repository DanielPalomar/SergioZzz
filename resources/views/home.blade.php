<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ config('app.name', 'Turnoges') }} · Gestión de turnos</title>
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
    <header class="navbar navbar-turnoges py-2 sticky-top">
        <div class="container">
            <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="28" height="28">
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
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-dark px-3">Ir al calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-dark px-3">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="flex-grow-1">
        {{-- Cabecera principal --}}
        <section class="py-5 border-bottom bg-white">
            <div class="container py-md-3" style="max-width: 960px;">
                <div class="row align-items-center g-4">
                    <div class="col-12 col-lg-7">
                        <h1 class="h2 fw-bold mb-3" style="letter-spacing: -0.02em;">
                            Gestión de turnos, horas y cambios en un solo lugar
                        </h1>
                        <p class="text-secondary mb-4">
                            Turnoges es una aplicación web adaptada a móvil, tablet y ordenador para llevar tu calendario personal de turnos, calcular horas trabajadas, registrar cambios con compañeros y descargar informes en PDF o Excel.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            @auth
                                <a href="{{ route('calendar.index') }}" class="btn btn-dark px-4">Abrir mi calendario</a>
                                <a href="{{ route('reports.index') }}" class="btn btn-soft px-4">Ver informes</a>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-dark px-4">Iniciar sesión</a>
                                <a href="{{ route('privacy') }}" class="btn btn-soft px-4">Privacidad y RGPD</a>
                            @endauth
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="card">
                            <div class="card-body p-3 p-md-4">
                                <div class="small fw-semibold text-secondary mb-3">Tipos de turno y cómputo de horas</div>
                                <div class="row g-2">
                                    @foreach ($shiftTypes as $type)
                                        <div class="col-6">
                                            <div class="d-flex align-items-center justify-content-between p-2 rounded border small">
                                                <span class="d-inline-flex align-items-center gap-2 text-truncate">
                                                    <span class="tg-shift-swatch" style="background-color: {{ $type->color() }};"></span>
                                                    <span class="text-truncate">{{ $type->label() }}</span>
                                                </span>
                                                <span class="text-secondary fw-semibold ms-1">
                                                    {{ $type->defaultHours() > 0 ? rtrim(rtrim((string) $type->defaultHours(), '0'), '.').'h' : '0h' }}
                                                </span>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Resumen de funcionalidades --}}
        <section class="py-5">
            <div class="container" style="max-width: 960px;">
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="card h-100">
                            <div class="card-body p-4">
                                <h2 class="h6 fw-bold mb-2">Calendario personal</h2>
                                <p class="small text-secondary mb-0">
                                    Cada usuario accede únicamente a su propio cuadrante con turnos simples, turnos dobles, libres por cambio y vacaciones diferenciados por color.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="card h-100">
                            <div class="card-body p-4">
                                <h2 class="h6 fw-bold mb-2">Cambios y horas</h2>
                                <p class="small text-secondary mb-0">
                                    Suma automática de horas (7h mañana/tarde, 10h noche y suma en dobles) y control de cambios pendientes indicando quién debe cada turno.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="card h-100">
                            <div class="card-body p-4">
                                <h2 class="h6 fw-bold mb-2">Informes y seguridad</h2>
                                <p class="small text-secondary mb-0">
                                    Informes mensuales, anuales y de cambios en PDF y Excel, verificación en dos pasos, copias de seguridad y cumplimiento RGPD.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="tg-footer mt-auto">
        <div class="container py-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 small text-secondary">
                <div class="d-flex align-items-center gap-2">
                    <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="20" height="20">
                    <span class="fw-semibold text-dark">Turnoges</span>
                    <span>· {{ date('Y') }}</span>
                </div>
                <div class="d-flex flex-wrap gap-3">
                    <a href="{{ route('privacy') }}" class="tg-footer-link">Privacidad y RGPD</a>
                    @auth
                        <a href="{{ route('calendar.index') }}" class="tg-footer-link">Calendario</a>
                    @else
                        <a href="{{ route('login') }}" class="tg-footer-link">Iniciar sesión</a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
