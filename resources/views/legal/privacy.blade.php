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
        <div class="container" style="max-width: 820px;">
            <a class="navbar-brand d-inline-flex align-items-center gap-2" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="26" height="26" class="tg-brand-mark">
                <span>Turnoges</span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Modo claro / oscuro" aria-label="Modo claro / oscuro">
                    <span class="tg-theme-icon-sun">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                    </span>
                    <span class="tg-theme-icon-moon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    </span>
                </button>
                @auth
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-soft px-3">Volver al calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-dark px-3">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="container py-5 flex-grow-1" style="max-width: 820px;">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1" style="letter-spacing: -0.025em;">Política de privacidad y RGPD</h1>
            <p class="text-secondary small mb-0">Tratamiento y protección de datos personales en Turnoges.</p>
        </div>

        <div class="card p-4 p-md-5">
            <div class="p-3 mb-4 tg-subbox">
                <p class="small mb-0">
                    Solo guardamos los datos necesarios para gestionar tus turnos, horas y cambios. Tu calendario es privado y tus datos no se ceden a terceros.
                </p>
            </div>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">1. Qué datos guardamos</h2>
                <ul class="small text-secondary lh-lg mb-0">
                    <li><strong>Cuenta:</strong> nombre y correo electrónico para iniciar sesión, recuperar tu contraseña o recibir códigos de verificación.</li>
                    <li><strong>Cuadrante:</strong> turnos registrados, horas acumuladas, cambios con compañeros y notas personales.</li>
                    <li><strong>Seguridad:</strong> fecha, hora e IP de los accesos para proteger la cuenta frente a usos no autorizados.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">2. Finalidad y base legal</h2>
                <p class="small text-secondary lh-lg mb-0">
                    El tratamiento responde a la organización de los turnos de trabajo (Art. 6.1.b RGPD), el registro de horas (Art. 6.1.c RGPD) y la seguridad técnica del servicio (Art. 6.1.f RGPD).
                </p>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">3. Medidas de protección</h2>
                <ul class="small text-secondary lh-lg mb-0">
                    <li>Aislamiento por cuenta: ningún otro usuario estándar puede ver ni modificar tu calendario.</li>
                    <li>Verificación en dos pasos opcional por correo electrónico.</li>
                    <li>Contraseñas con hash seguro, conexiones HTTPS y copias de seguridad cifradas con AES-256.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h6 fw-bold mb-2">4. Plazo de conservación</h2>
                <p class="small text-secondary lh-lg mb-0">
                    Mientras la cuenta permanezca activa y durante el plazo legal configurado (por defecto {{ config('retention.retention_years', 6) }} años). Transcurrido ese periodo, los registros antiguos se depuran o anonimizan.
                </p>
            </section>

            <section class="mb-0">
                <h2 class="h6 fw-bold mb-2">5. Ejercicio de derechos</h2>
                <p class="small text-secondary lh-lg mb-2">
                    Puedes solicitar el acceso, rectificación, supresión, limitación, oposición y portabilidad de tus datos. Desde <strong>Mi cuenta</strong> puedes descargar en cualquier momento una copia completa en formato JSON.
                </p>
                <p class="small text-muted mb-0">
                    Autoridad de control competente: Agencia Española de Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener noreferrer">www.aepd.es</a>).
                </p>
            </section>
        </div>
    </main>

    <footer class="tg-footer mt-auto">
        <div class="container py-3" style="max-width: 820px;">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small text-secondary">
                <span>Turnoges · {{ date('Y') }}</span>
                <span>RGPD y LOPDGDD</span>
            </div>
        </div>
    </footer>
</body>
</html>
