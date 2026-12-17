<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Configuración del sistema</h1>
                <p class="small text-secondary mb-0">Ajustes generales, copias cifradas, privacidad y servidor de correo para códigos 2FA.</p>
            </div>
            <x-admin-nav />
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            {{-- Columna izquierda: Ajustes generales, Backups y RGPD --}}
            <div class="col-12 col-lg-5">
                <section class="card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <h2 class="h5 fw-bold mb-0">
                                Ajustes generales y copias
                                <x-info-tip text="Configura el nombre visible, la URL pública, el plazo RGPD y la clave AES-256 para las copias ZIP." />
                            </h2>
                            <a href="{{ route('manuals.admin') }}" data-no-loading class="btn btn-soft btn-sm px-3">Manual admin (PDF)</a>
                        </div>
                        <p class="small text-secondary mb-3">Nombre de la aplicación, URL pública, clave de copias ZIP y plazo RGPD.</p>

                        <form method="POST" action="{{ route('system.general.update') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="app_name" class="form-label small fw-semibold">Nombre de la aplicación</label>
                                <input id="app_name" name="app_name" type="text" value="{{ old('app_name', $general['app_name']) }}" class="form-control @error('app_name') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('app_name')" />
                            </div>

                            <div class="mb-3">
                                <label for="app_url" class="form-label small fw-semibold">URL pública</label>
                                <input id="app_url" name="app_url" type="url" value="{{ old('app_url', $general['app_url']) }}" placeholder="https://turnoges.soportetecnico.online" class="form-control @error('app_url') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('app_url')" />
                            </div>

                            <div class="mb-3">
                                <label for="rgpd_retention_years" class="form-label small fw-semibold">Conservación RGPD (años)</label>
                                <input id="rgpd_retention_years" name="rgpd_retention_years" type="number" min="1" max="30" value="{{ old('rgpd_retention_years', $general['rgpd_retention_years']) }}" class="form-control @error('rgpd_retention_years') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('rgpd_retention_years')" />
                            </div>

                            <div class="mb-3">
                                <label for="backup_password" class="form-label small fw-semibold">
                                    Clave para copias ZIP cifradas
                                    @if ($general['has_backup_password'])
                                        <span class="tg-pill tg-pill-success ms-1" style="font-size: 0.68rem;">Activa</span>
                                    @else
                                        <span class="tg-pill tg-pill-warning ms-1" style="font-size: 0.68rem;">Sin clave</span>
                                    @endif
                                </label>
                                <input id="backup_password" name="backup_password" type="password" placeholder="{{ $general['has_backup_password'] ? 'Vacío para mantener la actual' : 'Mínimo 8 caracteres' }}" class="form-control @error('backup_password') is-invalid @enderror" autocomplete="new-password">
                                <x-input-error :messages="$errors->get('backup_password')" />

                                @if ($general['has_backup_password'])
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" value="1" id="clear_backup_password" name="clear_backup_password">
                                        <label class="form-check-label small text-secondary" for="clear_backup_password">
                                            Quitar clave actual de copias ZIP
                                        </label>
                                    </div>
                                @endif
                            </div>

                            <hr class="my-3 opacity-25">

                            <div class="mb-4">
                                <label for="general_current_password" class="form-label small fw-semibold">Tu contraseña actual</label>
                                <input id="general_current_password" name="current_password" type="password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                                <x-input-error :messages="$errors->get('current_password')" />
                            </div>

                            <button type="submit" class="btn btn-dark w-100">Guardar ajustes generales</button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Columna derecha: Servidor de Correo SMTP + Envío de prueba en la misma tarjeta --}}
            <div class="col-12 col-lg-7">
                <section class="card h-100">
                    <div class="card-body p-4" x-data="{ mailer: '{{ old('mail_mailer', $settings['mail_mailer']) }}' }">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <h2 class="h5 fw-bold mb-0">
                                Correo saliente (SMTP)
                                <x-info-tip text="Servidor de correo que usa Turnoges para enviar códigos de verificación en dos pasos (2FA) y recuperación de contraseñas." />
                            </h2>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-soft" onclick="window.applySmtpPreset('ssl', 465)">SSL · 465</button>
                                <button type="button" class="btn btn-sm btn-soft" onclick="window.applySmtpPreset('tls', 587)">STARTTLS · 587</button>
                            </div>
                        </div>
                        <p class="small text-secondary mb-3">Necesario para enviar códigos de doble factor por correo y enlaces de recuperación.</p>

                        <form method="POST" action="{{ route('system.smtp.update') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="mail_mailer" class="form-label small fw-semibold">Modo de envío</label>
                                <select id="mail_mailer" name="mail_mailer" class="form-select" x-model="mailer">
                                    <option value="smtp">Servidor SMTP activo</option>
                                    <option value="log">Solo registro interno (sin envío real)</option>
                                </select>
                            </div>

                            <div x-show="mailer === 'smtp'" x-cloak>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-8">
                                        <label for="mail_host" class="form-label small fw-semibold">Servidor SMTP</label>
                                        <input id="mail_host" name="mail_host" type="text" value="{{ old('mail_host', $settings['mail_host']) }}" placeholder="smtp.tudominio.com" class="form-control @error('mail_host') is-invalid @enderror">
                                        <x-input-error :messages="$errors->get('mail_host')" />
                                    </div>
                                    <div class="col-md-4">
                                        <label for="mail_port" class="form-label small fw-semibold">Puerto</label>
                                        <input id="mail_port" name="mail_port" type="number" value="{{ old('mail_port', $settings['mail_port']) }}" placeholder="587" class="form-control @error('mail_port') is-invalid @enderror">
                                        <x-input-error :messages="$errors->get('mail_port')" />
                                    </div>
                                </div>

                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <label for="mail_username" class="form-label small fw-semibold">Usuario</label>
                                        <input id="mail_username" name="mail_username" type="text" value="{{ old('mail_username', $settings['mail_username']) }}" placeholder="no-reply@tudominio.com" class="form-control" autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="mail_password" class="form-label small fw-semibold">
                                            Contraseña
                                            @if ($settings['has_password'])
                                                <span class="tg-pill tg-pill-success ms-1" style="font-size: 0.68rem;">Cifrada</span>
                                            @endif
                                        </label>
                                        <input id="mail_password" name="mail_password" type="password" placeholder="{{ $settings['has_password'] ? 'Vacío para mantener la actual' : 'Contraseña del buzón' }}" class="form-control" autocomplete="new-password">
                                    </div>
                                </div>

                                @if ($settings['has_password'])
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" value="1" id="clear_password" name="clear_password">
                                        <label class="form-check-label small text-secondary" for="clear_password">
                                            Borrar contraseña SMTP guardada
                                        </label>
                                    </div>
                                @endif

                                <div class="mb-3">
                                    <label for="mail_encryption" class="form-label small fw-semibold">Seguridad</label>
                                    <select id="mail_encryption" name="mail_encryption" class="form-select">
                                        <option value="tls" @selected(old('mail_encryption', $settings['mail_encryption']) === 'tls')>STARTTLS (puerto 587)</option>
                                        <option value="ssl" @selected(old('mail_encryption', $settings['mail_encryption']) === 'ssl')>SSL / TLS (puerto 465)</option>
                                        <option value="none" @selected(old('mail_encryption', $settings['mail_encryption']) === 'none')>Sin cifrado</option>
                                    </select>
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="mail_from_address" class="form-label small fw-semibold">Correo remitente</label>
                                    <input id="mail_from_address" name="mail_from_address" type="email" value="{{ old('mail_from_address', $settings['mail_from_address']) }}" class="form-control @error('mail_from_address') is-invalid @enderror" required>
                                    <x-input-error :messages="$errors->get('mail_from_address')" />
                                </div>
                                <div class="col-md-6">
                                    <label for="mail_from_name" class="form-label small fw-semibold">Nombre remitente</label>
                                    <input id="mail_from_name" name="mail_from_name" type="text" value="{{ old('mail_from_name', $settings['mail_from_name']) }}" class="form-control @error('mail_from_name') is-invalid @enderror" required>
                                    <x-input-error :messages="$errors->get('mail_from_name')" />
                                </div>
                            </div>

                            <button type="submit" class="btn btn-dark px-4">Guardar correo SMTP</button>
                        </form>

                        <hr class="my-4 opacity-25">

                        <form method="POST" action="{{ route('system.smtp.test') }}" class="row g-2 align-items-end">
                            @csrf
                            <div class="col-12 col-sm-8">
                                <label for="test_email" class="form-label small fw-semibold mb-1">Probar envío ahora</label>
                                <input id="test_email" name="test_email" type="email" value="{{ old('test_email', Auth::user()->email) }}" placeholder="destino@correo.com" class="form-control form-control-sm @error('test_email') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('test_email')" />
                            </div>
                            <div class="col-12 col-sm-4">
                                <button type="submit" class="btn btn-soft btn-sm w-100 py-2">Enviar prueba</button>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <script>
        window.applySmtpPreset = function (encryption, port) {
            const mailer = document.getElementById('mail_mailer');
            const enc = document.getElementById('mail_encryption');
            const portInput = document.getElementById('mail_port');
            if (mailer) {
                mailer.value = 'smtp';
                mailer.dispatchEvent(new Event('change'));
            }
            if (enc) enc.value = encryption;
            if (portInput) portInput.value = port;
        };
    </script>
</x-app-layout>
