<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#FFFFFF">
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
            font-size: clamp(1.9rem, 4vw, 2.55rem);
            font-weight: 700;
            letter-spacing: -0.03em;
            line-height: 1.14;
            color: var(--tg-text);
        }
        .tg-home-preview {
            background: var(--tg-surface);
            border: 1px solid var(--tg-border);
            border-radius: 0.95rem;
            padding: 1.05rem;
            box-shadow: var(--tg-shadow-sm);
        }
        .tg-preview-grid {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 1px;
            background: var(--tg-grid-line);
            border: 1px solid var(--tg-border);
            border-radius: 0.68rem;
            overflow: hidden;
        }
        .tg-preview-head {
            background: var(--tg-surface-subtle);
            text-align: center;
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--tg-muted);
            padding: 0.38rem 0;
        }
        .tg-preview-cell {
            background: var(--tg-surface);
            min-height: 68px;
            padding: 0.35rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .tg-preview-num {
            font-size: 0.74rem;
            font-weight: 600;
        }
        .tg-preview-tag {
            font-size: 0.65rem;
            font-weight: 600;
            border-radius: 0.36rem;
            padding: 0.18rem 0.25rem;
            text-align: center;
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="navbar navbar-turnoges py-2">
        <div class="container" style="max-width: 960px;">
            <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="26" height="26" class="tg-brand-mark">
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
        <div class="container" style="max-width: 960px;">
            <div class="row align-items-center g-4 g-lg-5">
                <div class="col-12 col-lg-6">
                    <h1 class="tg-home-heading mb-3">
                        Tus turnos, tus horas y tus cambios al día.
                    </h1>
                    <p class="text-secondary mb-4" style="font-size: 0.98rem; line-height: 1.6;">
                        Anota tu cuadrante mensual por colores, consulta cuántas horas llevas trabajadas y apunta los cambios con compañeros desde el móvil o el ordenador.
                    </p>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @auth
                            <a href="{{ route('calendar.index') }}" class="btn btn-dark px-4 py-2">Abrir calendario</a>
                            <a href="{{ route('reports.index') }}" class="btn btn-soft px-3 py-2">Ver informes</a>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-dark px-4 py-2">Entrar a mi cuenta</a>
                        @endauth
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <div class="tg-home-preview" aria-hidden="true">
                        <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                            <span class="fw-bold small">Diciembre</span>
                            <span class="tg-pill">38 h esta semana</span>
                        </div>
                        <div class="tg-preview-grid">
                            <div class="tg-preview-head">LUN</div>
                            <div class="tg-preview-head">MAR</div>
                            <div class="tg-preview-head">MIÉ</div>
                            <div class="tg-preview-head">JUE</div>
                            <div class="tg-preview-head">VIE</div>
                            <div class="tg-preview-head" style="color: #2F80ED;">SÁB</div>
                            <div class="tg-preview-head" style="color: #E07A5F;">DOM</div>

                            <div class="tg-preview-cell">
                                <span class="tg-preview-num">14</span>
                                <span class="tg-preview-tag" style="background: #F5A623; color: #1F2A44;">M · 7h</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num">15</span>
                                <span class="tg-preview-tag" style="background: #F5A623; color: #1F2A44;">M · 7h</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num">16</span>
                                <span class="tg-preview-tag" style="background: #2F80ED; color: #FFFFFF;">T · 7h</span>
                            </div>
                            <div class="tg-preview-cell" style="background: rgba(47, 128, 237, 0.05);">
                                <span class="tg-preview-num" style="color: #2F80ED;">17</span>
                                <span class="tg-preview-tag" style="background: #E07A5F; color: #FFFFFF;">N · 10h</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num">18</span>
                                <span class="tg-preview-tag" style="background: #2E9E5B; color: #FFFFFF;">LC</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num" style="color: #2F80ED;">19</span>
                                <span class="tg-preview-tag" style="background: #2F80ED; color: #FFFFFF;">T · 7h</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num">20</span>
                                <span class="tg-preview-tag" style="background: #64748B; color: #FFFFFF;">LD</span>
                            </div>
                            <div class="tg-preview-cell">
                                <span class="tg-preview-num" style="color: #E07A5F;">21</span>
                                <span class="tg-preview-tag" style="background: #F06292; color: #FFFFFF;">V</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2 mt-3 px-1">
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #F5A623;"></span> Mañana
                            </span>
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #2F80ED;"></span> Tarde
                            </span>
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #E07A5F;"></span> Noche
                            </span>
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #2E9E5B;"></span> Cambio
                            </span>
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #64748B;"></span> Libre disposición
                            </span>
                            <span class="small text-secondary d-inline-flex align-items-center gap-1">
                                <span class="tg-shift-swatch" style="background: #F06292;"></span> Vacaciones
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="tg-footer mt-auto">
        <div class="container py-3" style="max-width: 960px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-secondary">
                <span>Turnoges · {{ date('Y') }}</span>
                <a href="{{ route('privacy') }}" class="tg-footer-link">Privacidad y RGPD</a>
            </div>
        </div>
    </footer>
</body>
</html>
