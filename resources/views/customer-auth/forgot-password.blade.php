<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="mt-2 text-3xl font-bold tracking-[-0.035em] bh-auth-text">Recupera tu contraseña</h1>
        <p class="mt-2 text-sm leading-6 bh-auth-muted">Si existe una cuenta con ese correo, enviaremos un enlace seguro para restablecerla.</p>
    </header>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-xl border border-barvelio-gold/40 bh-auth-primary/10 px-4 py-3 text-sm bh-auth-link">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('customer.auth.password.email', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <div>
            <label for="email" class="block text-sm font-semibold bh-auth-text">Correo electrónico</label>
            <input id="email" class="mt-2 block w-full rounded-xl border bh-auth-border bh-auth-surface px-4 py-3 text-sm bh-auth-text outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-recaptcha-challenge :required="$recaptchaRequired ?? false" :available="$recaptchaAvailable ?? false" :site-key="$recaptchaSiteKey ?? null" />
        <button type="submit" class="bh-public-button bh-auth-submit">Enviar enlace de recuperación</button>
    </form>

    <p class="mt-6 text-center text-sm bh-auth-muted"><a class="font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('customer.auth.login', $barbershop) }}">Volver a iniciar sesión</a></p>
</x-customer-auth-layout>
