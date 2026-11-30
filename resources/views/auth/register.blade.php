<x-guest-layout>
    <nav class="mb-8 grid grid-cols-2 rounded-xl border border-barvelio-border bg-barvelio-dark p-1" aria-label="Acceso a cuenta">

        <a href="{{ route('login') }}"
            class="rounded-lg px-3 py-2.5 text-center text-sm font-semibold text-barvelio-muted outline-none transition hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
            Iniciar sesión
        </a>

        <a href="{{ route('register') }}"
            aria-current="page"
            class="rounded-lg border border-barvelio-gold/60 bg-barvelio-gold/10 px-3 py-2.5 text-center text-sm font-bold text-barvelio-gold-soft shadow-sm outline-none transition hover:bg-barvelio-gold/[0.15] focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">
            Crear cuenta
        </a>

    </nav>

    <header class="mb-8">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">
            Crea tu cuenta
        </h1>

        <p class="mt-2 text-sm leading-6 text-barvelio-muted">
            Regístrate para comenzar a conocer {{ config('app.name', 'Barvel') }}.
        </p>
    </header>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-barvelio-ivory">
                Nombre completo
            </label>

            <div class="relative mt-2">

                <svg
                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-barvelio-subtle"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <circle cx="12" cy="8" r="3.25"/>
                    <path stroke-linecap="round" d="M5.5 20c.7-3.2 3.2-5 6.5-5s5.8 1.8 6.5 5"/>

                </svg>

                <input
                    id="name"
                    class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark py-3 pl-11 pr-4 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25"
                    type="text"
                    name="name"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Tu nombre"
                />

            </div>
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-barvelio-ivory">
                Correo electrónico
            </label>

            <div class="relative mt-2">

                <svg
                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-barvelio-subtle"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 7 9 6 9-6"/>

                </svg>

                <input
                    id="email"
                    class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark py-3 pl-11 pr-4 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="username"
                    placeholder="tu@correo.com"
                />

            </div>
        </div>

        <div x-data="{ visible: false }">

            <label for="password" class="block text-sm font-semibold text-barvelio-ivory">
                Contraseña
            </label>

            <div class="relative mt-2">

                <svg
                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-barvelio-subtle"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <rect x="4" y="10" width="16" height="10" rx="2"/>
                    <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path stroke-linecap="round" d="M12 14v2"/>

                </svg>

                <input
                    id="password"
                    class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark py-3 pl-11 pr-12 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25"
                    type="password"
                    x-bind:type="visible ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="new-password"
                    placeholder="Crea una contraseña"
                />

                <button
                    type="button"
                    x-on:click="visible = ! visible"
                    x-bind:aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-barvelio-subtle outline-none transition hover:text-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-barvelio-gold">

                    <svg
                        x-show="! visible"
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12S5.625 5.25 12 5.25 21.75 12 21.75 12 18.375 18.75 12 18.75 2.25 12 2.25 12Z"/>
                        <circle cx="12" cy="12" r="2.75"/>

                    </svg>

                    <svg
                        x-cloak
                        x-show="visible"
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">

                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.58A2 2 0 0 0 13.4 13.4M9.88 5.36A10.7 10.7 0 0 1 12 5.25c6.375 0 9.75 6.75 9.75 6.75a18.6 18.6 0 0 1-3.03 3.74M6.23 6.23A18.75 18.75 0 0 0 2.25 12s3.375 6.75 9.75 6.75a10.8 10.8 0 0 0 3.43-.56"/>

                    </svg>

                </button>

            </div>

            <x-password-requirements />

        </div>

        <div x-data="{ visible: false }">

            <label for="password_confirmation" class="block text-sm font-semibold text-barvelio-ivory">
                Confirmar contraseña
            </label>

            <div class="relative mt-2">

                <svg
                    class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-barvelio-subtle"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <rect x="4" y="10" width="16" height="10" rx="2"/>
                    <path stroke-linecap="round" d="M8 10V7a4 4 0 0 1 8 0v3"/>
                    <path stroke-linecap="round" d="M12 14v2"/>

                </svg>

                <input
                    id="password_confirmation"
                    class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark py-3 pl-11 pr-12 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25"
                    type="password"
                    x-bind:type="visible ? 'text' : 'password'"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                    placeholder="Repite tu contraseña"
                />

                <button
                    type="button"
                    x-on:click="visible = ! visible"
                    x-bind:aria-label="visible ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                    class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-barvelio-subtle outline-none transition hover:text-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-barvelio-gold">

                    <svg
                        x-show="! visible"
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">

                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12S5.625 5.25 12 5.25 21.75 12 21.75 12 18.375 18.75 12 18.75 2.25 12 2.25 12Z"/>
                        <circle cx="12" cy="12" r="2.75"/>

                    </svg>

                    <svg
                        x-cloak
                        x-show="visible"
                        class="h-5 w-5"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">

                        <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.58 10.58A2 2 0 0 0 13.4 13.4M9.88 5.36A10.7 10.7 0 0 1 12 5.25c6.375 0 9.75 6.75 9.75 6.75a18.6 18.6 0 0 1-3.03 3.74M6.23 6.23A18.75 18.75 0 0 0 2.25 12s3.375 6.75 9.75 6.75a10.8 10.8 0 0 0 3.43-.56"/>

                    </svg>

                </button>

            </div>
        </div>

        <x-recaptcha-challenge
            :required="$recaptchaRequired ?? false"
            :available="$recaptchaAvailable ?? false"
            :site-key="$recaptchaSiteKey ?? null"
        />

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.16)] outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold-soft focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface active:bg-barvelio-gold active:brightness-90">

            Crear cuenta

            <svg
                class="h-4 w-4"
                viewBox="0 0 20 20"
                fill="none"
                stroke="currentColor"
                stroke-width="2"
                aria-hidden="true">

                <path stroke-linecap="round" stroke-linejoin="round" d="M4 10h12m-5-5 5 5-5 5"/>

            </svg>

        </button>

    </form>

    <p class="mt-8 text-center text-sm text-barvelio-muted">

        ¿Ya tienes una cuenta?

        <a href="{{ route('login') }}"
            class="ml-1 font-semibold text-barvelio-gold-soft underline decoration-barvelio-gold/50 underline-offset-4 outline-none transition hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface">

            Iniciar sesión

        </a>

    </p>

</x-guest-layout>