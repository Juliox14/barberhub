<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] bh-auth-text">Crea tu cuenta</h1>
        <p class="mt-2 text-sm leading-6 bh-auth-muted">Crea una cuenta para acceder a tu espacio de cliente. Confirmaremos tu correo antes de continuar.</p>
    </header>

    @if (session('status'))
        <p role="status" class="mb-5 rounded-xl border border-barvelio-gold/40 bh-auth-primary/10 px-4 py-3 text-sm bh-auth-link">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('customer.auth.register.store', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">

        <div>
            <label for="name" class="block text-sm font-semibold bh-auth-text">Nombre completo</label>
            <input id="name" class="mt-2 block w-full rounded-xl border bh-auth-border bh-auth-surface px-4 py-3 text-sm bh-auth-text outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold bh-auth-text">Correo electrónico</label>
            <input id="email" class="mt-2 block w-full rounded-xl border bh-auth-border bh-auth-surface px-4 py-3 text-sm bh-auth-text outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" inputmode="email">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold bh-auth-text">Contraseña</label>
            <x-password-field id="password"  class="mt-2">
                <x-text-input id="password" class="block w-full pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password" required autocomplete="new-password" />
            </x-password-field>
            <x-customer-auth-password-requirements />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold bh-auth-text">Confirmar contraseña</label>
            <x-password-field id="password_confirmation"  class="mt-2">
                <x-text-input id="password_confirmation" class="block w-full pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
            </x-password-field>
        </div>

        <x-recaptcha-challenge :required="$recaptchaRequired ?? false" :available="$recaptchaAvailable ?? false" :site-key="$recaptchaSiteKey ?? null" />
        <button type="submit" class="bh-public-button bh-auth-submit">Crear cuenta y verificar correo</button>
    </form>

    <p class="mt-7 text-center text-sm bh-auth-muted">¿Ya tienes una cuenta? <a class="font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('customer.auth.login', $barbershop) }}">Iniciar sesión</a></p>
</x-customer-auth-layout>
