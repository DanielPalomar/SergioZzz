<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $errorCode }} · {{ $errorName }} | {{ config('app.name', 'Turnoges') }}</title>
    <link rel="icon" type="image/svg+xml" href="/brand/turnoges-icon.svg">
    <link rel="manifest" href="/manifest.json">
    <style>
        :root { color-scheme: light; font-family: 'Space Grotesk', system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        body { min-height: 100vh; margin: 0; display: grid; place-items: center; background: #F4F6FA; color: #64748B; }
        main { width: min(100% - 2rem, 34rem); padding: 3rem 2.5rem; text-align: center; background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; box-shadow: 0 4px 20px rgba(31, 42, 68, 0.08); }
        .logo-ring { margin-bottom: 1.5rem; }
        .code { margin: 0; color: #1F2A44; font-size: clamp(4rem, 18vw, 6.2rem); font-weight: 700; letter-spacing: -.04em; line-height: 1; }
        h1 { margin: 1rem 0 .5rem; font-size: clamp(1.35rem, 5vw, 1.75rem); color: #1F2A44; font-weight: 600; }
        p { margin: 0; color: #64748B; line-height: 1.6; }
        a.cta { display: inline-block; margin-top: 1.75rem; padding: .65rem 1.4rem; border-radius: .625rem; background: #1F2A44; color: #FFFFFF; font-weight: 600; text-decoration: none; transition: all 0.2s ease; }
        a.cta:hover { background: #2F80ED; }
        .legal { margin-top: 1.5rem; font-size: 0.82rem; }
        .legal a { color: #64748B; text-decoration: underline; }
    </style>
</head>
<body>
    <main>
        <div class="logo-ring">
            <img src="/brand/turnoges-icon.svg" alt="Turnoges" width="52" height="52">
        </div>
        <p class="code" aria-label="Error {{ $errorCode }}">{{ $errorCode }}</p>
        <h1>{{ $errorName }}</h1>
        <p>No se ha podido completar la solicitud. Puedes volver al inicio e intentarlo de nuevo.</p>
        <a class="cta" href="{{ url('/') }}">Volver al inicio</a>
        <div class="legal">
            <a href="{{ url('/privacidad') }}">Política de Privacidad y RGPD</a>
        </div>
    </main>
</body>
</html>
