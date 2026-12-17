<x-guest-layout>
    <div class="mb-4">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
            <h1 class="h4 fw-bold mb-0">Iniciar sesión</h1>
            <x-info-tip text="Las cuentas las crea el administrador. Cada usuario accede únicamente a su propio calendario." />
        </div>
        <p class="text-secondary small mb-0">Accede con tu correo y contraseña para ver tu cuadrante.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small py-2 px-3 mb-3">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                placeholder="tu.correo@ejemplo.com"
                class="form-control @error('email') is-invalid @enderror"
                required
                autofocus
                autocomplete="username"
            >
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3" x-data="{ show: false }">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label for="password" class="form-label small fw-semibold mb-0">Contraseña</label>
                @if (Route::has('password.request'))
                    <a class="small text-secondary text-decoration-none" href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif
            </div>
            <div class="position-relative">
                <input
                    id="password"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    placeholder="Introduce tu contraseña"
                    class="form-control pe-5 @error('password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                >
                <button
                    type="button"
                    class="btn btn-link btn-sm text-secondary text-decoration-none position-absolute top-50 end-0 translate-middle-y me-1"
                    @click="show = !show"
                    x-text="show ? 'Ocultar' : 'Ver'"
                    tabindex="-1"
                ></button>
            </div>
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-check mb-4">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label for="remember_me" class="form-check-label small text-secondary">Mantener sesión iniciada</label>
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2">Entrar</button>
    </form>
</x-guest-layout>
