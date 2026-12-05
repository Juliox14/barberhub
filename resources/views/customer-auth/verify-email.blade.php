<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="mt-2 text-3xl font-bold tracking-[-0.035em] bh-auth-text">Verifica tu correo</h1>
        <p class="mt-2 text-sm leading-6 bh-auth-muted">Enviaremos un código de seis dígitos a {{ $maskedEmail }}. Confirma tu identidad para continuar.</p>
    </header>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-xl border border-barvelio-gold/40 bh-auth-primary/10 px-4 py-3 text-sm bh-auth-link">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('customer.auth.verification.verify', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <div>
            <label for="code" class="block text-sm font-semibold bh-auth-text">Código de verificación</label>
            <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" required autofocus class="mt-2 block w-full rounded-xl border bh-auth-border bh-auth-surface px-4 py-3 text-base tracking-[0.25em] bh-auth-text outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" aria-describedby="code-help">
            <p id="code-help" class="mt-2 text-xs leading-5 bh-auth-muted">El código vence en 10 minutos. No lo compartas con nadie.</p>
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>
        <button type="submit" class="bh-public-button bh-auth-submit">Verificar correo</button>
    </form>

    <form method="POST" action="{{ route('customer.auth.verification.send', $barbershop) }}" class="mt-4">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <button type="submit" class="bh-public-button bh-auth-submit bh-auth-secondary">Reenviar código</button>
    </form>

    <p class="mt-6 text-center text-sm bh-auth-muted"><a class="font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('customer.auth.login', $barbershop) }}">Volver a iniciar sesión</a></p>
</x-customer-auth-layout>
