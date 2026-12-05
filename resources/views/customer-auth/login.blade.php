<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] bh-auth-text">Inicia sesión</h1>
        <p class="mt-2 text-sm leading-6 bh-auth-muted">Accede a tu cuenta para continuar con la reserva.</p>
    </header>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-xl border border-barvelio-gold/40 bh-auth-primary/10 px-4 py-3 text-sm bh-auth-link">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('customer.auth.login.store', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">

        <div>
            <label for="email" class="block text-sm font-semibold bh-auth-text">Correo electrónico</label>
            <input id="email" class="mt-2 block w-full rounded-xl border bh-auth-border bh-auth-surface px-4 py-3 text-sm bh-auth-text outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" inputmode="email">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <div class="flex items-center justify-between gap-3">
                <label for="password" class="block text-sm font-semibold bh-auth-text">Contraseña</label>
                <a class="text-sm font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('customer.auth.password.request', $barbershop) }}">¿La olvidaste?</a>
            </div>
            <x-password-field id="password" class="mt-2">
                <x-text-input id="password" class="block w-full pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password" required autocomplete="current-password" />
            </x-password-field>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <label for="remember" class="flex w-fit cursor-pointer items-center gap-3 text-sm bh-auth-muted">
            <input id="remember" type="checkbox" name="remember" class="h-4 w-4 rounded bh-auth-border bh-auth-surface text-barvelio-gold focus:ring-barvelio-gold/40">
            Recordarme
        </label>

        <x-recaptcha-challenge :required="$recaptchaRequired ?? false" :available="$recaptchaAvailable ?? false" :site-key="$recaptchaSiteKey ?? null" />

        <button type="submit" class="bh-public-button bh-auth-submit">Iniciar sesión</button>
    </form>

    <p class="mt-7 text-center text-sm bh-auth-muted">¿Aún no tienes cuenta? <a class="font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('customer.auth.register', $barbershop) }}">Crear cuenta</a></p>
</x-customer-auth-layout>
