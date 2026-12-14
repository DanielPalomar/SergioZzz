<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'Turnoges') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('brand/turnoges-icon.svg') }}">
        <link rel="apple-touch-icon" href="{{ asset('brand/turnoges-icon.svg') }}">
        <link rel="manifest" href="{{ asset('manifest.json') }}">
        <meta name="theme-color" content="#1F2A44">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="Turnoges">
        @vite('resources/js/app.js')
    </head>
    <body class="d-flex flex-column min-vh-100 justify-content-between">
        <x-loading-screen />
        <main class="container py-5 my-auto">
            <div class="row justify-content-center">
                <div class="col-12 col-sm-10 col-md-7 col-lg-5">
                    <div class="text-center mb-4">
                        <a href="{{ route('home') }}" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                            <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="48" height="48">
                            <span class="fs-2 fw-bold" style="color: #1F2A44; letter-spacing: -0.02em;">Turnoges</span>
                        </a>
                    </div>

                    <div class="card shadow-sm border-0">
                        <div class="card-body p-4 p-md-5">
                            {{ $slot }}
                        </div>
                    </div>

                    <div class="text-center mt-3 small text-secondary">
                        <a href="{{ route('privacy') }}" class="link-secondary text-decoration-none">
                            Política de Privacidad y Protección de Datos (RGPD)
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </body>
</html>
