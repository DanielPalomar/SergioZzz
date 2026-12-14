<x-guest-layout>
    <h1 class="h4 fw-bold mb-1">Iniciar sesión</h1>
    <p class="text-secondary small mb-4">Accede a tu calendario personal de turnos en Turnoges.</p>

    @if (session('status'))
        <div class="alert alert-success small py-2">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="username">
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Contraseña</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="form-check mb-3">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label for="remember_me" class="form-check-label small">Recordarme en este dispositivo</label>
        </div>

        <div class="d-grid gap-2 mt-4">
            <button type="submit" class="btn btn-dark fw-semibold py-2">Entrar</button>
            @if (Route::has('password.request'))
                <a class="btn btn-link btn-sm text-secondary text-decoration-none" href="{{ route('password.request') }}">
                    ¿Has olvidado tu contraseña?
                </a>
            @endif
        </div>
    </form>
</x-guest-layout>
