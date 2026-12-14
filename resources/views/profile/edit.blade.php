<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h1 class="h4 fw-bold mb-1">Mi perfil, seguridad y RGPD</h1>
                <p class="small text-secondary mb-0">Gestiona tus datos, el doble factor por correo electrónico y la portabilidad de tus turnos.</p>
            </div>
            @if ($user->requiresTwoFactorChallenge())
                <span class="badge text-bg-success px-3 py-2 rounded-pill">2FA Activo</span>
            @endif
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            {{-- 2FA por correo electrónico --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm h-100 border-start border-4 border-primary">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h2 class="h5 fw-bold mb-0">Doble factor por correo (2FA)</h2>
                            <span class="badge {{ $user->two_factor_email_enabled ? 'text-bg-success' : 'text-bg-secondary' }}">
                                {{ $user->two_factor_email_enabled ? 'Activado' : 'Desactivado' }}
                            </span>
                        </div>
                        <p class="small text-secondary mb-3">
                            Al iniciar sesión recibirás un código temporal de 6 dígitos en <strong>{{ $user->email }}</strong> con validez de 5 minutos.
                        </p>
                        <form method="POST" action="{{ route('profile.two-factor-email.toggle') }}">
                            @csrf
                            <button type="submit" class="btn {{ $user->two_factor_email_enabled ? 'btn-outline-danger' : 'btn-dark' }} btn-sm fw-semibold">
                                {{ $user->two_factor_email_enabled ? 'Desactivar 2FA por correo' : 'Activar 2FA por correo' }}
                            </button>
                        </form>

                        <hr class="my-3">

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h3 class="h6 fw-bold mb-0">App autenticadora (TOTP opcional)</h3>
                            <span class="badge {{ $user->hasTotpTwoFactor() ? 'text-bg-success' : 'text-bg-light text-dark border' }}">
                                {{ $user->hasTotpTwoFactor() ? 'Vinculada' : 'No configurada' }}
                            </span>
                        </div>
                        @if (! $user->hasTotpTwoFactor())
                            <form method="POST" action="{{ route('profile.two-factor-start') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-secondary btn-sm">Vincular app autenticadora (QR)</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="¿Desactivar la app autenticadora?" data-confirm-title="Desactivar TOTP">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Desvincular app</button>
                            </form>
                        @endif
                    </div>
                </section>
            </div>

            {{-- RGPD: Consentimiento y Portabilidad --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm h-100 border-start border-4 border-success">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <h2 class="h5 fw-bold mb-2">Privacidad y Derechos RGPD</h2>
                            <p class="small text-secondary mb-2">
                                Conforme al Art. 20 del RGPD, puedes descargar una copia estructurada en JSON con tu perfil, todos tus turnos, cambios registrados y tus accesos recientes.
                            </p>
                            <div class="small mb-2">
                                <strong>Estado de consentimiento RGPD:</strong>
                                @if ($user->rgpd_accepted_at)
                                    <span class="text-success fw-semibold">Aceptado el {{ $user->rgpd_accepted_at->format('d/m/Y H:i') }}</span>
                                @else
                                    <span class="text-warning fw-semibold">Pendiente de confirmar</span>
                                @endif
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('profile.export-data') }}" data-no-loading class="btn btn-outline-primary btn-sm fw-semibold">
                                Descargar mis datos (JSON)
                            </a>
                            <a href="{{ route('privacy') }}" class="btn btn-outline-secondary btn-sm">
                                Ver Política de Privacidad
                            </a>
                            @if (! $user->rgpd_accepted_at)
                                <form method="POST" action="{{ route('profile.rgpd.accept') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-success btn-sm">Confirmar política RGPD</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- Datos de perfil --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Datos personales</h2>
                        <form method="POST" action="{{ route('profile.update') }}">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="name" class="form-label small fw-semibold">Nombre</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm fw-semibold">Guardar datos</button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Cambio de contraseña --}}
            <div class="col-12 col-lg-6">
                <section class="card shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-3">Cambiar contraseña</h2>
                        <form method="POST" action="{{ route('password.update') }}">
                            @csrf
                            @method('PUT')

                            <div class="mb-2">
                                <label for="current_password" class="form-label small fw-semibold">Contraseña actual</label>
                                <input id="current_password" name="current_password" type="password" class="form-control form-control-sm" required>
                                <x-input-error :messages="$errors->updatePassword->get('current_password')" />
                            </div>
                            <div class="mb-2">
                                <label for="new_password" class="form-label small fw-semibold">Nueva contraseña</label>
                                <input id="new_password" name="password" type="password" class="form-control form-control-sm" required>
                                <x-input-error :messages="$errors->updatePassword->get('password')" />
                            </div>
                            <div class="mb-3">
                                <label for="new_password_confirmation" class="form-label small fw-semibold">Confirmar contraseña</label>
                                <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control form-control-sm" required>
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm fw-semibold">Actualizar contraseña</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
