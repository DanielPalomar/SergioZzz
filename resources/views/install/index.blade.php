<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Instalación inicial | {{ config('app.name', 'Turnoges') }}</title>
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
    <header class="navbar navbar-turnoges py-2">
        <div class="container" style="max-width: 760px;">
            <span class="navbar-brand d-inline-flex align-items-center gap-2 fw-bold">
                <img src="{{ asset('brand/turnoges-icon.svg') }}" alt="Turnoges" width="26" height="26">
                <span>Turnoges · Instalación</span>
            </span>
            <button type="button" class="tg-theme-btn" onclick="window.toggleTurnogesTheme()" title="Cambiar tema" aria-label="Cambiar tema">
                <span class="tg-theme-icon-sun">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>
                </span>
                <span class="tg-theme-icon-moon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                </span>
            </button>
        </div>
    </header>

    <main class="container py-4 py-md-5 flex-grow-1" style="max-width: 760px;">
        <div class="mb-4">
            <h1 class="h3 fw-bold mb-1">Instalar Turnoges</h1>
            <p class="small text-secondary mb-0">
                Configura la base de datos y el administrador inicial. Al finalizar, esta pantalla se bloquea automáticamente y la aplicación pasa a modo operativo.
            </p>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger small py-2 px-3 mb-4" role="alert">
                <strong>Revisa los siguientes campos:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('install.store') }}" x-data="{ driver: '{{ old('db_connection', $defaults['db_connection'] === 'sqlite' ? 'sqlite' : 'mysql') }}' }">
            @csrf

            <section class="card mb-4">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <h2 class="h6 fw-bold mb-0">
                            1. Base de datos y URL
                            <x-info-tip text="Introduce los datos de la base de datos MySQL/MariaDB creada en tu servidor (Plesk) o usa SQLite para pruebas locales." />
                        </h2>
                        <button type="button" id="btn-test-db" class="btn btn-sm btn-soft px-3">Probar conexión</button>
                    </div>

                    <div id="db-test-feedback" class="alert small py-2 px-3 d-none mb-3"></div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-5">
                            <label for="app_name" class="form-label small fw-semibold">Nombre de la aplicación</label>
                            <input id="app_name" name="app_name" type="text" value="{{ old('app_name', $defaults['app_name']) }}" class="form-control" required>
                        </div>
                        <div class="col-md-7">
                            <label for="app_url" class="form-label small fw-semibold">URL pública</label>
                            <input id="app_url" name="app_url" type="url" value="{{ old('app_url', $defaults['app_url']) }}" class="form-control" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="db_connection" class="form-label small fw-semibold">Motor de base de datos</label>
                        <select id="db_connection" name="db_connection" class="form-select" x-model="driver">
                            <option value="mysql">MySQL / MariaDB (Plesk / producción)</option>
                            <option value="sqlite">SQLite (desarrollo local)</option>
                        </select>
                    </div>

                    <div x-show="driver === 'mysql'" x-cloak>
                        <div class="row g-3 mb-3">
                            <div class="col-md-8">
                                <label for="db_host" class="form-label small fw-semibold">Servidor (Host)</label>
                                <input id="db_host" name="db_host" type="text" value="{{ old('db_host', $defaults['db_host']) }}" placeholder="localhost" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label for="db_port" class="form-label small fw-semibold">Puerto</label>
                                <input id="db_port" name="db_port" type="number" value="{{ old('db_port', $defaults['db_port']) }}" placeholder="3306" class="form-control">
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="db_database" class="form-label small fw-semibold">Base de datos</label>
                                <input id="db_database" name="db_database" type="text" value="{{ old('db_database', $defaults['db_connection'] === 'mysql' ? $defaults['db_database'] : '') }}" placeholder="turnoges_db" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label for="db_username" class="form-label small fw-semibold">Usuario BD</label>
                                <input id="db_username" name="db_username" type="text" value="{{ old('db_username', $defaults['db_username']) }}" placeholder="turnoges_user" class="form-control" autocomplete="off">
                            </div>
                            <div class="col-md-4">
                                <label for="db_password" class="form-label small fw-semibold">Contraseña BD</label>
                                <input id="db_password" name="db_password" type="password" class="form-control" autocomplete="new-password">
                            </div>
                        </div>
                    </div>

                    <div x-show="driver === 'sqlite'" x-cloak class="small text-secondary">
                        SQLite se guardará en <code>database/database.sqlite</code>.
                    </div>
                </div>
            </section>

            <section class="card mb-4">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">
                        2. Administrador inicial y copias cifradas
                        <x-info-tip text="Esta cuenta tendrá permisos completos para crear usuarios, configurar el correo SMTP, gestionar backups y resetear el sistema." />
                    </h2>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="admin_name" class="form-label small fw-semibold">Nombre</label>
                            <input id="admin_name" name="admin_name" type="text" value="{{ old('admin_name', 'Admin') }}" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label for="admin_email" class="form-label small fw-semibold">Correo del administrador</label>
                            <input id="admin_email" name="admin_email" type="email" value="{{ old('admin_email') }}" placeholder="admin@tudominio.com" class="form-control" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="admin_password" class="form-label small fw-semibold">Contraseña</label>
                            <input id="admin_password" name="admin_password" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                        <div class="col-md-6">
                            <label for="admin_password_confirmation" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <input id="admin_password_confirmation" name="admin_password_confirmation" type="password" class="form-control" required autocomplete="new-password">
                        </div>
                    </div>

                    <div>
                        <label for="backup_password" class="form-label small fw-semibold">
                            Clave para copias ZIP cifradas (opcional)
                            <x-info-tip text="Protege las copias de seguridad ZIP con cifrado AES-256. También puedes configurarla después desde Administración." />
                        </label>
                        <input id="backup_password" name="backup_password" type="password" placeholder="Mínimo 8 caracteres" class="form-control" autocomplete="new-password">
                    </div>
                </div>
            </section>

            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-dark px-4 py-2">Instalar y pasar a modo operativo</button>
            </div>
        </form>
    </main>

    <script>
        document.getElementById('btn-test-db')?.addEventListener('click', async function () {
            const btn = this;
            const box = document.getElementById('db-test-feedback');
            if (!box) return;

            btn.disabled = true;
            box.className = 'alert alert-secondary small py-2 px-3 mb-3';
            box.textContent = 'Probando conexión...';

            const driver = document.getElementById('db_connection')?.value;
            try {
                const res = await fetch("{{ route('install.test-db') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        db_connection: driver,
                        db_host: document.getElementById('db_host')?.value,
                        db_port: document.getElementById('db_port')?.value,
                        db_database: driver === 'sqlite' ? undefined : document.getElementById('db_database')?.value,
                        db_username: document.getElementById('db_username')?.value,
                        db_password: document.getElementById('db_password')?.value,
                    }),
                });
                const data = await res.json();
                box.className = 'alert small py-2 px-3 mb-3 ' + (res.ok && data.ok ? 'alert-success' : 'alert-danger');
                box.textContent = data.message || (res.ok ? 'Conexión correcta.' : 'No se pudo conectar.');
            } catch (e) {
                box.className = 'alert alert-danger small py-2 px-3 mb-3';
                box.textContent = 'Error de red al probar la conexión.';
            } finally {
                btn.disabled = false;
            }
        });
    </script>
</body>
</html>
