<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1 class="h4 fw-bold mb-0">Añadir una persona</h1>
                <p class="small text-secondary mb-0">Crea su acceso para que empiece a llevar su calendario.</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-soft btn-sm px-3">← Volver</a>
        </div>
    </x-slot>

    <div class="container" style="max-width: 660px;">
        <div class="card">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('users.store') }}">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nombre completo</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Ej. Laura Gómez" class="form-control @error('name') is-invalid @enderror" required>
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="laura@empresa.com" class="form-control @error('email') is-invalid @enderror" required>
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold">Tipo de acceso</label>
                            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected(old('role', 'user') === $role->value)>
                                        {{ $role->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" />
                        </div>
                        <div class="col-md-6">
                            <label for="is_active" class="form-label small fw-semibold">Estado inicial</label>
                            <select id="is_active" name="is_active" class="form-select" required>
                                <option value="1" @selected(old('is_active', '1') == '1')>Activa</option>
                                <option value="0" @selected(old('is_active') == '0')>Pausada</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-4">
                        <input class="form-check-input" type="checkbox" role="switch" id="two_factor_email_enabled" name="two_factor_email_enabled" value="1" @checked(old('two_factor_email_enabled'))>
                        <label class="form-check-label small" for="two_factor_email_enabled">
                            Pedir código de verificación por correo al iniciar sesión
                        </label>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold">Contraseña inicial</label>
                            <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror" required>
                            <x-input-error :messages="$errors->get('password')" />
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label small fw-semibold">Repite la contraseña</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('users.index') }}" class="btn btn-soft px-3">Cancelar</a>
                        <button type="submit" class="btn btn-dark px-4">Crear cuenta</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
