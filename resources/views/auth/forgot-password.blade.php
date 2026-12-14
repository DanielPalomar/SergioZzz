<x-guest-layout>
    <h1 class="h5 fw-bold mb-2">Recuperar contraseña</h1>
    <p class="text-secondary small mb-4">Introduce tu correo electrónico y te enviaremos un enlace para restablecer tu contraseña.</p>

    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-dark fw-semibold">Enviar enlace de recuperación</button>
            <a href="{{ route('login') }}" class="btn btn-link btn-sm text-secondary text-decoration-none">&larr; Volver al login</a>
        </div>
    </form>
</x-guest-layout>
