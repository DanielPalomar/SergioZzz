<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Política de Privacidad y RGPD | {{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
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
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="30" height="30">
                <span>Turnoges</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Modo claro / oscuro" aria-label="Modo claro / oscuro">
                    <span class="tg-theme-icon-sun">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    </span>
                    <span class="tg-theme-icon-moon">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </span>
                </button>
                @auth
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-soft px-3">Volver a mi calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-dark px-3">Entrar</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="container py-5 flex-grow-1" style="max-width: 780px;">
        <div class="mb-4">
            <span class="tg-pill tg-pill-primary mb-2">Transparencia · RGPD y LOPDGDD</span>
            <h1 class="h2 fw-bold mt-1 mb-2" style="letter-spacing: -0.025em;">Política de Privacidad</h1>
            <p class="text-secondary small mb-0">Información sobre el tratamiento y protección de datos personales.</p>
        </div>

        <div class="card p-4 p-md-5">
            <div class="p-3 mb-4 rounded-3" style="background: rgba(47, 128, 237, 0.08);">
                <p class="small mb-0">
                    <strong>En resumen:</strong> solo guardamos lo imprescindible para gestionar tus turnos, tus horas y tus cambios. Nadie más puede entrar en tu calendario y jamás cedemos tus datos a terceros.
                </p>
            </div>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">1. Qué datos guardamos</h2>
                <ul class="small text-secondary lh-lg mb-0">
                    <li><strong>Tu cuenta:</strong> nombre y correo electrónico para iniciar sesión, recuperar tu contraseña o enviarte códigos de verificación en dos pasos.</li>
                    <li><strong>Tu cuadrante:</strong> los turnos que anotas, las horas acumuladas, los cambios con compañeros y tus notas personales.</li>
                    <li><strong>Seguridad:</strong> fecha, hora e IP de los inicios de sesión para proteger tu cuenta frente a accesos no autorizados.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">2. Por qué los tratamos</h2>
                <p class="small text-secondary lh-lg mb-0">
                    El tratamiento responde a la organización de la jornada laboral (Art. 6.1.b RGPD), el cumplimiento de obligaciones de registro horario (Art. 6.1.c RGPD) y la protección técnica de la plataforma (Art. 6.1.f RGPD).
                </p>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">3. Cómo los protegemos</h2>
                <ul class="small text-secondary lh-lg mb-0">
                    <li>Tu calendario está aislado por cuenta: ningún otro usuario puede consultar ni modificar tus turnos.</li>
                    <li>Verificación en dos pasos opcional por correo electrónico o aplicación autenticadora.</li>
                    <li>Contraseñas cifradas, conexiones HTTPS y copias de seguridad protegidas con cifrado AES-256.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">4. Durante cuánto tiempo se conservan</h2>
                <p class="small text-secondary lh-lg mb-0">
                    Mientras tu cuenta siga activa y durante el plazo legal aplicable (por defecto {{ config('retention.retention_years', 6) }} años). Pasado ese tiempo, los datos personales y registros antiguos se anonimizan o depuran automáticamente.
                </p>
            </section>

            <section class="mb-0">
                <h2 class="h6 fw-bold mb-2">5. Tus derechos</h2>
                <p class="small text-secondary lh-lg mb-2">
                    Puedes ejercer tus derechos de acceso, rectificación, supresión (derecho al olvido), limitación, oposición y portabilidad en cualquier momento. Desde tu sección <strong>Perfil</strong> puedes descargar una copia completa de tus datos en JSON.
                </p>
                <p class="small text-muted mb-0">
                    Si consideras que tus derechos no han sido atendidos, puedes reclamar ante la Agencia Española de Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener noreferrer">www.aepd.es</a>).
                </p>
            </section>
        </div>
    </main>

    <footer class="py-4 text-center text-secondary small">
        Turnoges · {{ date('Y') }} · Cumplimiento RGPD y LOPDGDD
    </footer>
</body>
</html>
