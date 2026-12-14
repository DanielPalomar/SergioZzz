<x-guest-layout>
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Recupera tu acceso</h1>
        <p class="text-secondary small mb-0">Dinos tu correo y te enviaremos un enlace para elegir una nueva contraseña.</p>
    </div>

    @if (session('status'))
        <div class="alert alert-success small py-2 px-3">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Tu correo</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="nombre@correo.com" class="form-control @error('email') is-invalid @enderror" required autofocus>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-dark py-2">Enviar enlace</button>
            <a href="{{ route('login') }}" class="btn btn-link btn-sm text-secondary text-decoration-none">← Volver al acceso</a>
        </div>
    </form>
</x-guest-layout>
