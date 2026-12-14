<x-guest-layout>
    <div class="mb-4">
        <div class="d-flex align-items-center gap-1 mb-3">
            <span class="badge rounded-pill px-2 py-1" style="background: #F5A623; color: #1F2A44; font-size: 0.7rem;">Mañana</span>
            <span class="badge rounded-pill px-2 py-1" style="background: #2F80ED; color: #FFFFFF; font-size: 0.7rem;">Tarde</span>
            <span class="badge rounded-pill px-2 py-1" style="background: #E07A5F; color: #FFFFFF; font-size: 0.7rem;">Noche</span>
            <span class="badge rounded-pill px-2 py-1" style="background: #2E9E5B; color: #FFFFFF; font-size: 0.7rem;">Cambios</span>
        </div>
        <h1 class="h4 fw-bold mb-1" style="letter-spacing: -0.025em;">Hola de nuevo</h1>
        <p class="text-secondary small mb-0">Entra para ver tus turnos, anotar cambios y llevar tus horas sin complicarte.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small py-2 px-3 mb-3">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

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
                        ¿La olvidaste?
                    </a>
                @endif
            </div>
            <div class="position-relative">
                <input
                    id="password"
                    :type="show ? 'text' : 'password'"
                    name="password"
                    placeholder="••••••••"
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
            <label for="remember_me" class="form-check-label small text-secondary">Mantener mi sesión abierta</label>
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2">Entrar a mi calendario</button>
    </form>

    <div class="text-center mt-4 pt-3 border-top small text-secondary">
        ¿Aún no tienes cuenta?
        <a href="{{ route('register') }}" class="fw-semibold text-decoration-none">Regístrate</a>
    </div>
</x-guest-layout>
