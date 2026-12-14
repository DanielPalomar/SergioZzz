<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Política de Privacidad y RGPD | {{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
    @vite('resources/js/app.js')
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="navbar navbar-dark navbar-turnoges py-2 shadow-sm">
        <div class="container">
            <a class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold text-white" href="{{ route('home') }}">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="32" height="32">
                <span>Turnoges</span>
            </a>
            <div>
                @auth
                    <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-outline-light">Volver al calendario</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-sm btn-outline-light">Iniciar sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="container py-5 flex-grow-1" style="max-width: 900px;">
        <span class="text-uppercase fw-semibold small text-primary">Protección de Datos · RGPD &amp; LOPDGDD</span>
        <h1 class="h2 fw-bold mt-1 mb-3">Política de Privacidad y Seguridad de Turnoges</h1>

        <div class="card shadow-sm border-0 p-4 p-md-5 bg-white">
            <div class="p-3 mb-4 rounded" style="background-color: #F0F7FF; border-left: 4px solid #2F80ED;">
                <strong>Resumen claro:</strong> Turnoges trata únicamente los datos mínimos necesarios para gestionar tu calendario de turnos, cómputo de horas y cambios de turno. Ningún otro usuario puede acceder a tu calendario personal y tus datos jamás se ceden a terceros con fines comerciales.
            </div>

            <section class="mb-4">
                <h2 class="h5 fw-bold border-bottom pb-2">1. Datos que tratamos y finalidad</h2>
                <ul class="text-secondary">
                    <li><strong>Datos identificativos:</strong> Nombre y correo electrónico para gestionar tu cuenta, recuperación de acceso y verificación en dos pasos (2FA).</li>
                    <li><strong>Datos de cuadrante y turnos:</strong> Fechas de turnos (mañana, tarde, noche, dobles, vacaciones), cómputo de horas y registro de cambios de turno con compañeros.</li>
                    <li><strong>Registros técnicos de seguridad:</strong> Dirección IP, fecha/hora de acceso y eventos de inicio/cierre de sesión para proteger la cuenta y garantizar trazabilidad.</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold border-bottom pb-2">2. Base jurídica del tratamiento</h2>
                <p class="text-secondary">
                    El tratamiento se ampara en la ejecución de la relación laboral u organizativa (Art. 6.1.b RGPD), el cumplimiento de obligaciones legales en materia de registro horario (Art. 6.1.c RGPD) y el interés legítimo en garantizar la seguridad de los sistemas (Art. 6.1.f RGPD).
                </p>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold border-bottom pb-2">3. Medidas técnicas de seguridad</h2>
                <ul class="text-secondary">
                    <li>Aislamiento estricto por usuario: cada usuario accede exclusivamente a su propio calendario.</li>
                    <li>Autenticación de doble factor (2FA) por correo electrónico y/o aplicación autenticadora.</li>
                    <li>Contraseñas cifradas mediante hashing seguro (bcrypt) y cabeceras HTTP de seguridad (CSP, HSTS, X-Frame-Options).</li>
                    <li>Copias de seguridad cifradas con AES-256 y control de acceso por roles (RBAC).</li>
                </ul>
            </section>

            <section class="mb-4">
                <h2 class="h5 fw-bold border-bottom pb-2">4. Plazo de conservación</h2>
                <p class="text-secondary">
                    Los datos se conservan mientras la cuenta permanezca activa y durante el plazo legal aplicable (por defecto {{ config('retention.retention_years', 6) }} años), tras el cual se aplican rutinas automatizadas de anonimización y purga de registros.
                </p>
            </section>

            <section class="mb-0">
                <h2 class="h5 fw-bold border-bottom pb-2">5. Derechos de las personas usuarias</h2>
                <p class="text-secondary mb-2">
                    Conforme a los artículos 15 a 22 del RGPD, puedes ejercer tus derechos de <strong>acceso, rectificación, supresión (derecho al olvido), limitación, oposición y portabilidad</strong>:
                </p>
                <ul class="text-secondary mb-2">
                    <li>Desde tu sección <strong>Mi perfil</strong> puedes descargar en cualquier momento una copia portable en JSON de todos tus datos personales y turnos (Art. 20 RGPD).</li>
                    <li>El administrador puede ejecutar la anonimización RGPD de tu cuenta cuando proceda su baja definitiva.</li>
                </ul>
                <p class="small text-muted mb-0">
                    También tienes derecho a presentar una reclamación ante la Agencia Española de Protección de Datos (<a href="https://www.aepd.es" target="_blank" rel="noopener noreferrer">www.aepd.es</a>).
                </p>
            </section>
        </div>
    </main>

    <footer class="border-top py-3 bg-white text-center text-secondary small">
        &copy; {{ date('Y') }} Turnoges · Cumplimiento RGPD y LOPDGDD
    </footer>
</body>
</html>
