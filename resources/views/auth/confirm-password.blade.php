<x-guest-layout>
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Confirma que eres tú</h1>
        <p class="text-secondary small mb-0">Introduce tu contraseña actual para continuar con este ajuste de seguridad.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm.store') }}">
        @csrf

        <div class="mb-4">
            <label for="password" class="form-label small fw-semibold">Contraseña actual</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autofocus autocomplete="current-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2">Continuar</button>
    </form>
</x-guest-layout>
