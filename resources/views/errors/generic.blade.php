@php
    $errorDescriptions = [
        400 => 'La solicitud enviada no es válida. Comprueba los datos e inténtalo de nuevo.',
        401 => 'Necesitas iniciar sesión para acceder a esta sección.',
        403 => 'No tienes permiso para acceder a esta sección o tu cuenta está desactivada.',
        404 => 'La página o el recurso que buscas no existe o ha cambiado de ubicación.',
        405 => 'El método utilizado para esta acción no está permitido.',
        419 => 'Tu sesión o el formulario ha caducado por inactividad. Vuelve atrás, recarga la página e inténtalo de nuevo.',
        429 => 'Has realizado demasiados intentos seguidos. Espera un minuto y vuelve a intentarlo.',
        500 => 'Ha ocurrido un problema interno en el servidor. Inténtalo de nuevo en unos instantes.',
        503 => 'El servicio no está disponible temporalmente. Vuelve a intentarlo en unos minutos.',
    ];
    $errorDescription = $errorDescriptions[$errorCode] ?? 'No se ha podido completar la solicitud. Puedes volver al inicio e intentarlo de nuevo.';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $errorCode }} · {{ $errorName }} | {{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="/brand/turnoges-icon.svg">
    <link rel="manifest" href="/manifest.json">
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('tg_theme');
                var preferred = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', saved || preferred);
            } catch (e) {}
        })();
    </script>
    <style>
        :root {
            --err-bg: #F4F6FA;
            --err-surface: #FFFFFF;
            --err-border: #E2E8F0;
            --err-text: #1F2A44;
            --err-muted: #64748B;
            --err-btn-bg: #1F2A44;
            --err-btn-fg: #FFFFFF;
            --err-shadow: 0 4px 20px rgba(31, 42, 68, 0.08);
            font-family: 'Space Grotesk', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        [data-theme="dark"] {
            --err-bg: #0D1422;
            --err-surface: #151E30;
            --err-border: #24324A;
            --err-text: #F1F5F9;
            --err-muted: #94A3B8;
            --err-btn-bg: #2F80ED;
            --err-btn-fg: #FFFFFF;
            --err-shadow: 0 12px 32px rgba(0, 0, 0, 0.45);
        }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; background: var(--err-bg); color: var(--err-muted); }
        main { width: min(100% - 2rem, 34rem); padding: 3rem 2.5rem; text-align: center; background: var(--err-surface); border: 1px solid var(--err-border); border-radius: 1rem; box-shadow: var(--err-shadow); }
        .logo-ring { margin-bottom: 1.5rem; }
        .code { margin: 0; color: var(--err-text); font-size: clamp(4rem, 18vw, 6.2rem); font-weight: 700; letter-spacing: -.04em; line-height: 1; }
        h1 { margin: 1rem 0 .5rem; font-size: clamp(1.35rem, 5vw, 1.75rem); color: var(--err-text); font-weight: 600; }
        p { margin: 0; color: var(--err-muted); line-height: 1.6; }
        a.cta { display: inline-block; margin-top: 1.75rem; padding: .65rem 1.4rem; border-radius: .625rem; background: var(--err-btn-bg); color: var(--err-btn-fg); font-weight: 600; text-decoration: none; transition: opacity 0.2s ease; }
        a.cta:hover { opacity: 0.9; }
        .legal { margin-top: 1.5rem; font-size: 0.82rem; }
        .legal a { color: var(--err-muted); text-decoration: underline; }
    </style>
</head>
<body>
    <main>
        <div class="logo-ring">
            <img src="/brand/turnoges-icon.svg" alt="Turnoges" width="52" height="52">
        </div>
        <p class="code" aria-label="Error {{ $errorCode }}">{{ $errorCode }}</p>
        <h1>{{ $errorName }}</h1>
        <p>{{ $errorDescription }}</p>
        <a class="cta" href="{{ url('/') }}">Volver al inicio</a>
        <div class="legal">
            <a href="{{ url('/privacidad') }}">Política de Privacidad y RGPD</a>
        </div>
    </main>
</body>
</html>
