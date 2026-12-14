<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1 class="h4 fw-bold mb-1">Editar usuario</h1>
                <p class="small text-secondary mb-0">{{ $user->name }} ({{ $user->email }})</p>
            </div>
            <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm">&larr; Volver</a>
        </div>
    </x-slot>

    <div class="container" style="max-width: 720px;">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('users.update', $user) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label small fw-semibold">Nombre completo</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        <x-input-error :messages="$errors->get('name')" />
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="role" class="form-label small fw-semibold">Rol</label>
                            @php $currentRole = old('role', $user->getRoleNames()->first() ?? 'user'); @endphp
                            <select id="role" name="role" class="form-select @error('role') is-invalid @enderror" required>
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected($currentRole === $role->value)>
                                        {{ $role->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" />
                        </div>
                        <div class="col-md-6">
                            <label for="is_active" class="form-label small fw-semibold">Estado</label>
                            <select id="is_active" name="is_active" class="form-select" required>
                                <option value="1" @selected(old('is_active', $user->is_active ? '1' : '0') == '1')>Activo</option>
                                <option value="0" @selected(old('is_active', $user->is_active ? '1' : '0') == '0')>Inactivo</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="two_factor_email_enabled" name="two_factor_email_enabled" value="1" @checked(old('two_factor_email_enabled', $user->two_factor_email_enabled))>
                        <label class="form-check-label small fw-semibold" for="two_factor_email_enabled">
                            Activar doble factor (2FA) por correo electrónico
                        </label>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="password" class="form-label small fw-semibold">Nueva contraseña (opcional)</label>
                            <input id="password" name="password" type="password" class="form-control @error('password') is-invalid @enderror">
                            <x-input-error :messages="$errors->get('password')" />
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirmation" class="form-label small fw-semibold">Confirmar contraseña</label>
                            <input id="password_confirmation" name="password_confirmation" type="password" class="form-control">
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('users.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        <button type="submit" class="btn btn-dark fw-semibold px-4">Guardar cambios</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
