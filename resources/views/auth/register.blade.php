<x-guest-layout>
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1" style="letter-spacing: -0.02em;">Crea tu cuenta</h1>
        <p class="text-secondary small mb-0">Regístrate para empezar a gestionar tus turnos.</p>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="mb-3">
            <label for="name" class="form-label small fw-semibold">Nombre</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                placeholder="Tu nombre"
                class="form-control @error('name') is-invalid @enderror"
                required
                autofocus
                autocomplete="name"
            >
            <x-input-error :messages="$errors->get('name')" />
        </div>

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Tu correo</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="nombre@correo.com"
                class="form-control @error('email') is-invalid @enderror"
                required
                autocomplete="email"
            >
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3" x-data="{ show: false }">
            <label for="password" class="form-label small fw-semibold">Contraseña</label>
            <div class="position-relative">
                <input
                    id="password"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    placeholder="••••••••"
                    class="form-control pe-5 @error('password') is-invalid @enderror"
                    required
                    autocomplete="new-password"
                >
                <button
                    type="button"
                    class="btn btn-link btn-sm text-secondary text-decoration-none position-absolute top-50 end-0 translate-middle-y me-1"
                    @click="show = !show"
                    x-text="show ? 'Ocultar' : 'Ver'"
                    :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    :aria-pressed="show"
                ></button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="mb-4" x-data="{ show: false }">
            <label for="password_confirmation" class="form-label small fw-semibold">Confirma tu contraseña</label>
            <div class="position-relative">
                <input
                    id="password_confirmation"
                    :type="show ? 'text' : 'password'"
                    name="password_confirmation"
                    placeholder="••••••••"
                    class="form-control pe-5"
                    required
                    autocomplete="new-password"
                >
                <button
                    type="button"
                    class="btn btn-link btn-sm text-secondary text-decoration-none position-absolute top-50 end-0 translate-middle-y me-1"
                    @click="show = !show"
                    x-text="show ? 'Ocultar' : 'Ver'"
                    :aria-label="show ? 'Ocultar confirmación de contraseña' : 'Mostrar confirmación de contraseña'"
                    :aria-pressed="show"
                ></button>
            </div>
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2">Crear cuenta</button>
    </form>

    <div class="text-center mt-4 pt-3 border-top small text-secondary">
        ¿Ya tienes cuenta?
        <a href="{{ route('login') }}" class="fw-semibold text-decoration-none">Inicia sesión</a>
    </div>
</x-guest-layout>
