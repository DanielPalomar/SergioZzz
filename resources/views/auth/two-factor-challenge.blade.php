<x-guest-layout>
    <div class="mb-4">
        <h1 class="h4 fw-bold mb-1">Código de verificación</h1>
        <p class="text-secondary small mb-0">
            Introduce el código de 6 dígitos enviado a <strong>{{ $maskedEmail }}</strong>.
        </p>
    </div>

    @if (session('status') === 'two-factor-email-sent')
        <div class="alert alert-success small py-2 px-3 mb-3" role="alert">
            Código enviado a <strong>{{ $maskedEmail }}</strong> · Caduca en 5 minutos.
        </div>
    @elseif (session('status') === 'two-factor-email-failed')
        <div class="alert alert-warning small py-2 px-3 mb-3" role="alert">
            No se pudo enviar el correo con el código. Pulsa «Reenviar código» o avisa al administrador para revisar el SMTP.
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf

        <div class="mb-3">
            <label for="code" class="visually-hidden">Código de 6 dígitos</label>
            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                maxlength="6"
                placeholder="000000"
                autocomplete="one-time-code"
                class="form-control form-control-lg text-center font-monospace fw-bold fs-3 {{ $errors->has('code') ? 'is-invalid' : '' }}"
                style="letter-spacing: 0.32em;"
                required
                autofocus
            >
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2 mb-3">
            Confirmar acceso
        </button>
    </form>

    <div class="pt-3 border-top d-grid gap-2">
        @if ($canReceiveEmailCode)
            <form method="POST" action="{{ route('two-factor.email.send') }}">
                @csrf
                <button type="submit" class="btn btn-soft btn-sm w-100">
                    Reenviar código a {{ $maskedEmail }}
                </button>
            </form>
        @endif

        <form method="POST" action="{{ route('two-factor.cancel') }}">
            @csrf
            <button type="submit" class="btn btn-link btn-sm text-secondary text-decoration-none w-100">
                Usar otra cuenta
            </button>
        </form>
    </div>
</x-guest-layout>
