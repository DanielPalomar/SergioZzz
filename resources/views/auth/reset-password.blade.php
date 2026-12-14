<x-guest-layout>
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Elige una nueva contraseña</h1>
        <p class="text-secondary small mb-0">Usa al menos 8 caracteres para mantener tu cuenta segura.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div class="mb-3">
            <label for="email" class="form-label small fw-semibold">Tu correo</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" class="form-control @error('email') is-invalid @enderror" required>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-semibold">Nueva contraseña</label>
            <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="mb-4">
            <label for="password_confirmation" class="form-label small fw-semibold">Repite la contraseña</label>
            <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2">Guardar nueva contraseña</button>
    </form>
</x-guest-layout>
