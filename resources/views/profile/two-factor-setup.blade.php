<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <h1 class="h4 fw-bold mb-0">Configurar aplicación autenticadora (2FA)</h1>
            <a href="{{ route('profile.edit') }}" class="btn btn-outline-secondary btn-sm">&larr; Volver al perfil</a>
        </div>
    </x-slot>

    <div class="container" style="max-width: 600px;">
        <div class="card shadow-sm">
            <div class="card-body p-4 text-center">
                <p class="small text-secondary mb-3">
                    Escanea este código QR con Google Authenticator, Microsoft Authenticator o Apple Passwords e introduce el código de 6 dígitos generado.
                </p>

                <div class="d-inline-block p-3 bg-white border rounded mb-3">
                    {!! $user->twoFactorQrCodeSvg() !!}
                </div>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="text-start">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label small fw-semibold">Código de confirmación (6 dígitos)</label>
                        <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" class="form-control text-center font-monospace fs-4" required autofocus>
                        <x-input-error :messages="$errors->confirmTwoFactorAuthentication->get('code')" />
                    </div>
                    <button type="submit" class="btn btn-dark w-100 fw-semibold">Confirmar vinculación</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
