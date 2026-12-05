<x-guest-layout>
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Recupera tu contraseña</h1>
        <p class="mt-2 text-sm leading-6 text-barvelio-muted">Si tu cuenta pertenece al equipo de una barbería, solicita aquí un enlace seguro. Para una cuenta de cliente, vuelve a la página de su barbería y usa el acceso contextual.</p>
    </header>


    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <div>
            <label for="email" class="block text-sm font-semibold text-barvelio-ivory">Correo electrónico</label>
            <input id="email" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" inputmode="email">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <x-recaptcha-challenge :required="$recaptchaRequired ?? false" :available="$recaptchaAvailable ?? false" :site-key="$recaptchaSiteKey ?? null" />
        <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold">Enviar enlace de recuperación</button>
    </form>

    <p class="mt-6 text-center text-sm text-barvelio-muted"><a class="font-semibold text-barvelio-gold-soft underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
</x-guest-layout>
