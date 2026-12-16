<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Configuración del sistema</h1>
                <p class="small text-secondary mb-0">Ajustes generales de la aplicación, copias cifradas y plazo de conservación RGPD.</p>
            </div>
            <div class="d-inline-flex p-1 rounded-pill tg-subbox gap-1">
                <a href="{{ route('system.general.index') }}" class="btn btn-sm btn-pill btn-dark px-3">General</a>
                <a href="{{ route('system.smtp.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Correo SMTP</a>
                <a href="{{ route('system.reset.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Reseteo</a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            {{-- Columna principal: Ajustes generales, Backups y RGPD --}}
            <div class="col-12 col-lg-7">
                <section class="card">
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

            {{-- Columna lateral: Estado del entorno y accesos rápidos --}}
            <div class="col-12 col-lg-5">
                <section class="card mb-4">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h2 class="h6 fw-bold mb-0">Estado del servidor</h2>
                            <span class="tg-pill {{ $allChecksOk ? 'tg-pill-success' : 'tg-pill-warning' }}">
                                {{ $allChecksOk ? 'Operativo' : 'Revisar permisos' }}
                            </span>
                        </div>
                        <p class="small text-secondary mb-3">Comprobación de extensiones y permisos requeridos por Turnoges.</p>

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
                                    {{ $ok ? '✓' : '✕' }} {{ $pathLabel }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </section>

                <section class="card">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-2">Accesos de administración</h3>
                        <p class="small text-secondary mb-3">Gestiona el resto de secciones del sistema desde aquí:</p>
                        <div class="d-grid gap-2">
                            <a href="{{ route('system.smtp.index') }}" class="btn btn-soft btn-sm text-start px-3 py-2">
                                Configurar servidor de correo SMTP (2FA)
                            </a>
                            <a href="{{ route('backups.index') }}" class="btn btn-soft btn-sm text-start px-3 py-2">
                                Copias de seguridad y restauración
                            </a>
                            <a href="{{ route('users.index') }}" class="btn btn-soft btn-sm text-start px-3 py-2">
                                Gestionar cuentas de usuarios
                            </a>
                            <a href="{{ route('system.reset.index') }}" class="btn btn-soft btn-sm text-start px-3 py-2">
                                Reseteo de turnos y sistema
                            </a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
