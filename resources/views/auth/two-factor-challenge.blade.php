<x-guest-layout>
    <div class="text-center mb-4">
        <span class="tg-pill tg-pill-primary mb-2">Verificación rápida</span>
        <h1 class="h4 fw-bold mb-1">Verificación en dos pasos</h1>
        <p class="text-secondary small mb-0">
            @if ($hasEmailTwoFactor && ! $hasTotp)
                Te hemos enviado un código de 6 dígitos a <strong>{{ $maskedEmail }}</strong>.
            @else
                Escribe el código de 6 dígitos que recibiste por correo o el de tu app autenticadora.
            @endif
        </p>
    </div>

    @if (session('status') === 'two-factor-email-sent')
        <div class="alert alert-success small py-2 px-3 mb-3 text-center" role="alert">
            Código enviado a <strong>{{ $maskedEmail }}</strong> · Caduca en 5 minutos.
        </div>
    @elseif (session('status') === 'two-factor-email-failed')
        <div class="alert alert-warning small py-2 px-3 mb-3 text-center" role="alert">
            No se pudo enviar el correo con el código. Pulsa «Reenviar código» o avisa al administrador para revisar el SMTP.
        </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login.store') }}">
        @csrf

        <div class="mb-3 text-center">
            <label for="code" class="visually-hidden">Código de 6 dígitos</label>
            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                maxlength="6"
                placeholder="000000"
                autocomplete="one-time-code"
                class="form-control form-control-lg text-center font-monospace fw-bold fs-2 {{ $errors->has('code') ? 'is-invalid' : '' }}"
                style="letter-spacing: 0.35em;"
                required
                autofocus
            >
            <x-input-error :messages="$errors->get('code')" class="text-start mt-2" />
        </div>

        <button type="submit" class="btn btn-dark w-100 py-2 mb-3">
            Confirmar y entrar
        </button>
    </form>

    <div class="pt-2 border-top d-grid gap-2">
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
                ← Usar otra cuenta
            </button>
        </form>
    </div>
</x-guest-layout>
