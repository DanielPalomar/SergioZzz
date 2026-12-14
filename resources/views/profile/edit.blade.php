@php
    $initials = collect(explode(' ', trim($user->name)))
        ->filter()
        ->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <span class="tg-avatar tg-avatar-lg">{{ $initials }}</span>
                <div>
                    <h1 class="h4 fw-bold mb-0">{{ $user->name }}</h1>
                    <p class="small text-secondary mb-0">{{ $user->email }} · {{ $user->isAdmin() ? 'Administrador' : 'Usuario' }}</p>
                </div>
            </div>
            @if ($user->requiresTwoFactorChallenge())
                <span class="tg-pill tg-pill-success">Cuenta protegida con 2FA</span>
            @else
                <span class="tg-pill">Acceso con contraseña</span>
            @endif
        </div>
    </x-slot>

    <div class="container">
        <div class="row g-4">
            {{-- Seguridad y doble verificación --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h2 class="h5 fw-bold mb-0">Verificación en dos pasos</h2>
                            <span class="tg-pill {{ $user->two_factor_email_enabled ? 'tg-pill-success' : '' }}">
                                {{ $user->two_factor_email_enabled ? 'Activa por correo' : 'Desactivada' }}
                            </span>
                        </div>
                        <p class="small text-secondary mb-3">
                            Cuando entres desde un navegador, te mandaremos un código de 6 números a <strong>{{ $user->email }}</strong> para asegurarnos de que eres tú.
                        </p>
                        <form method="POST" action="{{ route('profile.two-factor-email.toggle') }}">
                            @csrf
                            <button type="submit" class="btn {{ $user->two_factor_email_enabled ? 'btn-outline-danger' : 'btn-dark' }} btn-sm px-3">
                                {{ $user->two_factor_email_enabled ? 'Desactivar verificación por correo' : 'Activar verificación por correo' }}
                            </button>
                        </form>

                        <hr class="my-4 opacity-25">

                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div>
                                <h3 class="h6 fw-bold mb-0">App autenticadora</h3>
                                <p class="small text-secondary mb-0">Opcional si prefieres usar Google o Microsoft Authenticator.</p>
                            </div>
                            @if ($user->hasTotpTwoFactor())
                                <span class="tg-pill tg-pill-success">Vinculada</span>
                            @endif
                        </div>

                        <div class="mt-3">
                            @if (! $user->hasTotpTwoFactor())
                                <form method="POST" action="{{ route('profile.two-factor-start') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-soft btn-sm px-3">Vincular con código QR</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="¿Seguro que quieres desvincular tu app autenticadora?" data-confirm-title="Desvincular app">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm px-3">Desvincular app</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- Privacidad y copia de datos --}}
            <div class="col-12 col-lg-6">
                <section class="card h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between gap-3">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h2 class="h5 fw-bold mb-0">Tus datos y privacidad</h2>
                                @if ($user->rgpd_accepted_at)
                                    <span class="tg-pill tg-pill-success">Confirmada</span>
                                @else
                                    <span class="tg-pill tg-pill-warning">Pendiente</span>
                                @endif
                            </div>
                            <p class="small text-secondary mb-3">
                                Tu calendario es solo tuyo. Cuando quieras puedes descargar una copia limpia con tu perfil, tus turnos y tu historial de accesos.
                            </p>
                            @if ($user->rgpd_accepted_at)
                                <p class="small text-secondary mb-0">
                                    Política aceptada el <strong>{{ $user->rgpd_accepted_at->format('d/m/Y') }}</strong>.
                                </p>
                            @endif
                        </div>

                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('profile.export-data') }}" data-no-loading class="btn btn-dark btn-sm px-3">
                                Descargar mis datos (JSON)
                            </a>
                            <a href="{{ route('privacy') }}" class="btn btn-soft btn-sm px-3">
                                Leer política
                            </a>
                            @if (! $user->rgpd_accepted_at)
                                <form method="POST" action="{{ route('profile.rgpd.accept') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm px-3">Aceptar política</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            {{-- Datos personales --}}
            <div class="col-12 col-lg-6">
                <section class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">Información básica</h2>
                        <p class="small text-secondary mb-3">Así es como apareces en tu espacio y en los avisos.</p>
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
                            <button type="submit" class="btn btn-dark btn-sm px-4">Guardar cambios</button>
                        </form>
                    </div>
                </section>
            </div>

            {{-- Contraseña --}}
            <div class="col-12 col-lg-6">
                <section class="card">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">Cambiar contraseña</h2>
                        <p class="small text-secondary mb-3">Te recomendamos renovarla de vez en cuando.</p>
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
                                <label for="new_password_confirmation" class="form-label small fw-semibold">Repite la nueva contraseña</label>
                                <input id="new_password_confirmation" name="password_confirmation" type="password" class="form-control form-control-sm" required>
                            </div>
                            <button type="submit" class="btn btn-dark btn-sm px-4">Actualizar contraseña</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
