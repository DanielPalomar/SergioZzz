<x-guest-layout>
    <h1 class="h5 fw-bold mb-2">Confirmar contraseña</h1>
    <p class="text-secondary small mb-4">Por seguridad, confirma tu contraseña antes de continuar.</p>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Contraseña actual</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn btn-dark w-100 fw-semibold">Confirmar</button>
    </form>
</x-guest-layout>
