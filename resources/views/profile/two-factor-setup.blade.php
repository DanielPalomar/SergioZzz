<x-app-layout>
    <x-slot name="header">
        <div class="d-flex align-items-center justify-content-between">
            <div>
                <h1 class="h4 fw-bold mb-0">Vincular app autenticadora</h1>
                <p class="small text-secondary mb-0">Escanea el código con tu móvil para proteger tu cuenta.</p>
            </div>
            <a href="{{ route('profile.edit') }}" class="btn btn-soft btn-sm px-3">← Volver</a>
        </div>
    </x-slot>

    <div class="container" style="max-width: 520px;">
        <div class="card">
            <div class="card-body p-4 text-center">
                <p class="small text-secondary mb-3">
                    Abre Google Authenticator, Microsoft Authenticator o Contraseñas de Apple, escanea este QR y escribe los 6 dígitos que aparezcan.
                </p>

                <div class="d-inline-block p-3 border rounded-4 mb-4" style="background: #FFFFFF !important;">
                    {!! $user->twoFactorQrCodeSvg() !!}
                </div>

                <form method="POST" action="{{ route('two-factor.confirm') }}" class="text-start">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label small fw-semibold">Código de 6 dígitos</label>
                        <input id="code" name="code" type="text" inputmode="numeric" maxlength="6" placeholder="000000" class="form-control text-center font-monospace fs-4" style="letter-spacing: 0.3em;" required autofocus>
                        <x-input-error :messages="$errors->confirmTwoFactorAuthentication->get('code')" />
                    </div>
                    <button type="submit" class="btn btn-dark w-100 py-2">Confirmar vinculación</button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
