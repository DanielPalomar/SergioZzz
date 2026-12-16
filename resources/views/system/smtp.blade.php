<x-app-layout>
    <x-slot name="header">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h1 class="h4 fw-bold mb-0">Configuración de correo (SMTP)</h1>
                <p class="small text-secondary mb-0">Configura el servidor de correo que usará Turnoges para códigos 2FA y recuperación de contraseñas.</p>
            </div>
            <div class="d-inline-flex p-1 rounded-pill tg-subbox gap-1">
                <a href="{{ route('system.general.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">General y BD</a>
                <a href="{{ route('system.smtp.index') }}" class="btn btn-sm btn-pill btn-dark px-3">Correo SMTP</a>
                <a href="{{ route('system.reset.index') }}" class="btn btn-sm btn-pill btn-link text-secondary text-decoration-none px-3">Reseteo</a>
            </div>
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            {{-- Formulario SMTP --}}
            <div class="col-12 col-lg-7">
                <section class="card">
                    <div class="card-body p-4" x-data="{ mailer: '{{ old('mail_mailer', $settings['mail_mailer']) }}' }">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h2 class="h5 fw-bold mb-0">Servidor saliente</h2>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-soft" onclick="window.applySmtpPreset('ssl', 465)">SSL · 465</button>
                                <button type="button" class="btn btn-sm btn-soft" onclick="window.applySmtpPreset('tls', 587)">STARTTLS · 587</button>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('system.smtp.update') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="mail_mailer" class="form-label small fw-semibold">Modo de envío</label>
                                <select id="mail_mailer" name="mail_mailer" class="form-select" x-model="mailer">
                                    <option value="smtp">Servidor SMTP real (recomendado para producción)</option>
                                    <option value="log">Solo registro local (log, para pruebas sin SMTP)</option>
                                </select>
                            </div>

                            <div x-show="mailer === 'smtp'" x-cloak>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-8">
                                        <label for="mail_host" class="form-label small fw-semibold">Servidor SMTP (Host)</label>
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
                                        <label for="mail_username" class="form-label small fw-semibold">Usuario SMTP</label>
                                        <input id="mail_username" name="mail_username" type="text" value="{{ old('mail_username', $settings['mail_username']) }}" placeholder="no-reply@tudominio.com" class="form-control" autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="mail_password" class="form-label small fw-semibold">
                                            Contraseña SMTP
                                            @if ($settings['has_password'])
                                                <span class="tg-pill tg-pill-success ms-1" style="font-size: 0.68rem;">Guardada y cifrada</span>
                                            @endif
                                        </label>
                                        <input id="mail_password" name="mail_password" type="password" placeholder="{{ $settings['has_password'] ? 'Dejar vacío para mantener la actual' : 'Contraseña del buzón' }}" class="form-control" autocomplete="new-password">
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
                                    <label for="mail_encryption" class="form-label small fw-semibold">Tipo de seguridad</label>
                                    <select id="mail_encryption" name="mail_encryption" class="form-select">
                                        <option value="tls" @selected(old('mail_encryption', $settings['mail_encryption']) === 'tls')>STARTTLS (puerto 587 habitual)</option>
                                        <option value="ssl" @selected(old('mail_encryption', $settings['mail_encryption']) === 'ssl')>SSL / TLS implícito (puerto 465 habitual)</option>
                                        <option value="none" @selected(old('mail_encryption', $settings['mail_encryption']) === 'none')>Sin cifrado (solo redes locales)</option>
                                    </select>
                                </div>
                            </div>

                            <hr class="my-4 opacity-25">

                            <div class="row g-3 mb-4">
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

                            <button type="submit" class="btn btn-dark px-4">Guardar configuración</button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Prueba de envío --}}
            <div class="col-12 col-lg-5">
                <section class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">Probar envío ahora</h2>
                        <p class="small text-secondary mb-3">
                            Envía un correo de comprobación para verificar que tu servidor SMTP entrega los códigos 2FA sin errores.
                        </p>

                        <form method="POST" action="{{ route('system.smtp.test') }}">
                            @csrf
                            <div class="mb-3">
                                <label for="test_email" class="form-label small fw-semibold">Enviar prueba a</label>
                                <input id="test_email" name="test_email" type="email" value="{{ old('test_email', Auth::user()->email) }}" class="form-control @error('test_email') is-invalid @enderror" required>
                                <x-input-error :messages="$errors->get('test_email')" />
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Enviar correo de prueba</button>
                        </form>
                    </div>
                </section>

                <section class="card">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-bold mb-2">Seguridad y Plesk</h3>
                        <ul class="small text-secondary ps-3 mb-0 lh-lg">
                            <li>La contraseña SMTP se guarda cifrada con <strong>AES-256</strong> mediante el cifrado nativo de Laravel (<code>Crypt</code>).</li>
                            <li>En Plesk suele funcionar mejor con <strong>SSL (puerto 465)</strong> o <strong>STARTTLS (puerto 587)</strong> usando un buzón creado en el propio dominio.</li>
                            <li>Comprueba el envío de prueba antes de pedir a tus usuarios que activen el 2FA por correo.</li>
                        </ul>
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
