<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Configuración del sistema</h1>
                <p class="small text-secondary mb-0">Ajustes generales, copias cifradas, retención RGPD y conexión a base de datos desde administración.</p>
            </div>
            <div class="d-inline-flex p-1 rounded-pill tg-subbox gap-1">
                <a href="{{ route('system.general.index') }}" class="btn btn-sm btn-pill btn-dark px-3">General y BD</a>
                <a href="{{ route('system.smtp.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Correo SMTP</a>
                <a href="{{ route('system.reset.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Reseteo</a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        {{-- Diagnóstico rápido del servidor --}}
        <section class="card mb-4">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Estado del servidor y base de datos</h2>
                        <p class="small text-secondary mb-0">Comprobación en tiempo real de extensiones PHP, permisos de escritura y conexión activa.</p>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="tg-pill {{ $dbHealthy ? 'tg-pill-success' : 'tg-pill-danger' }}">
                            {{ $dbHealthy ? 'BD conectada ('.strtoupper($database['db_connection']).')' : 'Error de conexión BD' }}
                        </span>
                        <span class="tg-pill {{ $allChecksOk ? 'tg-pill-success' : 'tg-pill-warning' }}">
                            {{ $allChecksOk ? 'Servidor listo' : 'Revisar permisos' }}
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <span class="tg-pill {{ $checks['php_ok'] ? 'tg-pill-success' : 'tg-pill-danger' }}">
                        PHP {{ $checks['php_version'] }}
                    </span>
                    @foreach ($checks['extensions'] as $ext => $ok)
                        <span class="tg-pill {{ $ok ? 'tg-pill-success' : 'tg-pill-danger' }}">
                            {{ $ok ? '✓' : '✕' }} {{ $ext }}
                        </span>
                    @endforeach
                    @foreach ($checks['paths'] as $pathLabel => $ok)
                        <span class="tg-pill {{ $ok ? 'tg-pill-success' : 'tg-pill-warning' }}">
                            {{ $ok ? '✓' : '✕' }} escritura {{ $pathLabel }}
                        </span>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="row g-4">
            {{-- Columna izquierda: Ajustes generales, Backups y RGPD --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">Ajustes generales, copias y RGPD</h2>
                        <p class="small text-secondary mb-3">Nombre visible, dirección pública, clave de cifrado para backups ZIP y plazo legal de conservación.</p>

                        <form method="POST" action="{{ route('system.general.update') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="app_name" class="form-label small fw-semibold">Nombre de la aplicación</label>
                                <input id="app_name" name="app_name" type="text" value="{{ old('app_name', $general['app_name']) }}" class="form-control @error('app_name') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('app_name')" />
                            </div>

                            <div class="mb-3">
                                <label for="app_url" class="form-label small fw-semibold">URL pública de la aplicación</label>
                                <input id="app_url" name="app_url" type="url" value="{{ old('app_url', $general['app_url']) }}" placeholder="https://turnoges.soportetecnico.online" class="form-control @error('app_url') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('app_url')" />
                            </div>

                            <div class="mb-3">
                                <label for="rgpd_retention_years" class="form-label small fw-semibold">Retención de datos RGPD (años)</label>
                                <input id="rgpd_retention_years" name="rgpd_retention_years" type="number" min="1" max="30" value="{{ old('rgpd_retention_years', $general['rgpd_retention_years']) }}" class="form-control @error('rgpd_retention_years') is-invalid @enderror" required>
                                <div class="form-text small">Plazo de conservación antes de depurar registros antiguos (por defecto 6 años).</div>
                                <x-input-error :messages="$errors->get('rgpd_retention_years')" />
                            </div>

                            <div class="mb-3">
                                <label for="backup_password" class="form-label small fw-semibold">
                                    Clave de cifrado para backups ZIP (AES-256)
                                    @if ($general['has_backup_password'])
                                        <span class="tg-pill tg-pill-success ms-1" style="font-size: 0.68rem;">Configurada</span>
                                    @else
                                        <span class="tg-pill tg-pill-warning ms-1" style="font-size: 0.68rem;">Sin clave</span>
                                    @endif
                                </label>
                                <input id="backup_password" name="backup_password" type="password" placeholder="{{ $general['has_backup_password'] ? 'Dejar vacío para mantener la clave actual' : 'Mínimo 8 caracteres' }}" class="form-control @error('backup_password') is-invalid @enderror" autocomplete="new-password">
                                <x-input-error :messages="$errors->get('backup_password')" />

                                @if ($general['has_backup_password'])
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" value="1" id="clear_backup_password" name="clear_backup_password">
                                        <label class="form-check-label small text-secondary" for="clear_backup_password">
                                            Quitar clave de cifrado actual de backups ZIP
                                        </label>
                                    </div>
                                @endif
                            </div>

                            <hr class="my-3 opacity-25">

                            <div class="mb-4">
                                <label for="general_current_password" class="form-label small fw-semibold">Confirma con tu contraseña de administrador</label>
                                <input id="general_current_password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                                <x-input-error :messages="$errors->get('current_password')" />
                            </div>

                            <button type="submit" class="btn btn-dark px-4">Guardar ajustes generales</button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Columna derecha: Conexión de Base de Datos --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4" x-data="{ driver: '{{ old('db_connection', $database['db_connection']) }}' }">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <h2 class="h5 fw-bold mb-0">Base de datos</h2>
                            <button type="button" id="btn-test-admin-db" class="btn btn-sm btn-soft px-3">
                                Probar conexión
                            </button>
                        </div>
                        <p class="small text-secondary mb-3">Configura o verifica la conexión MySQL / MariaDB del servidor.</p>

                        <div id="admin-db-test-feedback" class="alert small py-2 px-3 d-none mb-3"></div>

                        <form method="POST" action="{{ route('system.database.update') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="db_connection" class="form-label small fw-semibold">Motor de base de datos</label>
                                <select id="db_connection" name="db_connection" class="form-select" x-model="driver">
                                    <option value="mysql">MySQL / MariaDB (Plesk / producción)</option>
                                    <option value="sqlite">SQLite local (archivo interno)</option>
                                </select>
                                <x-input-error :messages="$errors->databaseSettings->get('db_connection')" />
                            </div>

                            <div x-show="driver === 'mysql'" x-cloak>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-8">
                                        <label for="db_host" class="form-label small fw-semibold">Servidor (Host)</label>
                                        <input id="db_host" name="db_host" type="text" value="{{ old('db_host', $database['db_host']) }}" placeholder="localhost" class="form-control">
                                        <x-input-error :messages="$errors->databaseSettings->get('db_host')" />
                                    </div>
                                    <div class="col-md-4">
                                        <label for="db_port" class="form-label small fw-semibold">Puerto</label>
                                        <input id="db_port" name="db_port" type="number" value="{{ old('db_port', $database['db_port']) }}" placeholder="3306" class="form-control">
                                        <x-input-error :messages="$errors->databaseSettings->get('db_port')" />
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="db_database" class="form-label small fw-semibold">Nombre de la base de datos</label>
                                    <input id="db_database" name="db_database" type="text" value="{{ old('db_database', $database['db_connection'] === 'mysql' ? $database['db_database'] : '') }}" placeholder="turnoges_db" class="form-control">
                                    <x-input-error :messages="$errors->databaseSettings->get('db_database')" />
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="db_username" class="form-label small fw-semibold">Usuario BD</label>
                                        <input id="db_username" name="db_username" type="text" value="{{ old('db_username', $database['db_username']) }}" placeholder="turnoges_user" class="form-control" autocomplete="off">
                                        <x-input-error :messages="$errors->databaseSettings->get('db_username')" />
                                    </div>
                                    <div class="col-md-6">
                                        <label for="db_password" class="form-label small fw-semibold">
                                            Contraseña BD
                                            @if ($database['has_db_password'])
                                                <span class="tg-pill tg-pill-success ms-1" style="font-size: 0.68rem;">Configurada</span>
                                            @endif
                                        </label>
                                        <input id="db_password" name="db_password" type="password" placeholder="{{ $database['has_db_password'] ? 'Vacío para mantener la actual' : 'Contraseña BD' }}" class="form-control" autocomplete="new-password">
                                        <x-input-error :messages="$errors->databaseSettings->get('db_password')" />
                                    </div>
                                </div>
                            </div>

                            <div x-show="driver === 'sqlite'" x-cloak class="p-3 rounded-3 tg-subbox small text-secondary mb-3">
                                SQLite utilizará el archivo interno protegido <code>database/database.sqlite</code>.
                            </div>

                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="run_migrations" name="run_migrations" checked>
                                <label class="form-check-label small text-secondary" for="run_migrations">
                                    Ejecutar migraciones y permisos automáticamente si faltan tablas
                                </label>
                            </div>

                            <hr class="my-3 opacity-25">

                            <div class="mb-4">
                                <label for="db_current_password" class="form-label small fw-semibold">Confirma con tu contraseña de administrador</label>
                                <input id="db_current_password" name="current_password" type="password" class="form-control" required autocomplete="current-password">
                                <x-input-error :messages="$errors->databaseSettings->get('current_password')" />
                            </div>

                            <button type="submit" class="btn btn-dark px-4">Actualizar conexión BD</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('btn-test-admin-db')?.addEventListener('click', async function () {
            const btn = this;
            const box = document.getElementById('admin-db-test-feedback');
            if (!box) return;

            btn.disabled = true;
            box.className = 'alert alert-secondary small py-2 px-3 mb-3';
            box.textContent = 'Probando conexión con la base de datos...';

            const driver = document.getElementById('db_connection')?.value;

            try {
                const res = await fetch("{{ route('system.database.test') }}", {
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
                box.textContent = data.message || (res.ok ? 'Conexión verificada.' : 'Error al conectar.');
            } catch (e) {
                box.className = 'alert alert-danger small py-2 px-3 mb-3';
                box.textContent = 'No se pudo completar la prueba de conexión.';
            } finally {
                btn.disabled = false;
            }
        });
    </script>
</x-app-layout>
