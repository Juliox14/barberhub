<x-guest-layout>
    <p class="mb-8 rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-center text-sm text-barvelio-muted">
        Para unirte como cliente, inicia desde la página de la barbería.
    </p>

    @if (($sessionNotice ?? null) === 'revoked')
        <p role="status" class="mb-6 rounded-xl border border-barvelio-gold/40 bg-barvelio-gold/10 px-4 py-3 text-sm text-barvelio-gold-soft">
            Tu sesión se cerró porque iniciaste sesión en otro dispositivo.
        </p>
    @elseif (($sessionNotice ?? null) === 'expired')
        <p role="status" class="mb-6 rounded-xl border border-barvelio-gold/40 bg-barvelio-gold/10 px-4 py-3 text-sm text-barvelio-gold-soft">
            Tu sesión expiró. Inicia sesión nuevamente.
        </p>
    @endif

    <header class="mb-8">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">
            Bienvenido de nuevo
        </h1>

        <p class="mt-2 text-sm leading-6 text-barvelio-muted">
            Ingresa a tu cuenta para continuar administrando tu barbería.
        </p>
    </header>

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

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
                    autofocus
                    autocomplete="username"
                    placeholder="tu@correo.com"
                />

            </div>
        </div>

        <div x-data="{ visible: false }">

            <div class="flex items-center justify-between gap-4">

                <label for="password" class="block text-sm font-semibold text-barvelio-ivory">
                    Contraseña
                </label>

                @if (Route::has('password.request'))
                    <a
                        class="text-sm font-semibold text-barvelio-gold-soft underline decoration-barvelio-gold/50 underline-offset-4 outline-none transition hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface"
                        href="{{ route('password.request') }}">
                        ¿Olvidaste tu contraseña?
                    </a>
                @endif

            </div>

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
                    autocomplete="current-password"
                    placeholder="Tu contraseña"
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

        <label for="remember" class="flex w-fit cursor-pointer items-center gap-3 text-sm text-barvelio-muted">

            <input
                id="remember"
                type="checkbox"
                class="h-4 w-4 rounded border-barvelio-border bg-barvelio-dark text-barvelio-gold focus:ring-barvelio-gold/40"
                name="remember">

            Recordarme

        </label>

        <x-recaptcha-challenge
            :required="$recaptchaRequired ?? false"
            :available="$recaptchaAvailable ?? false"
            :site-key="$recaptchaSiteKey ?? null"
        />

        <button
            type="submit"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.16)] outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold-soft focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-surface active:bg-barvelio-gold active:brightness-90">

            Entrar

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

    <p class="mt-8 text-center text-sm leading-6 text-barvelio-muted">
        El acceso de clientes se inicia desde la página de cada barbería.
    </p>

    @if (! empty($sessionConflict))
        @if (is_string($contextToken ?? null))
            <section class="mt-6 rounded-xl border border-barvelio-gold/40 bg-barvelio-gold/10 p-5" aria-labelledby="context-session-conflict-title">
                <h2 id="context-session-conflict-title" class="text-lg font-bold text-barvelio-ivory">Ya hay una sesión abierta</h2>
                <p class="mt-2 text-sm leading-6 text-barvelio-muted">Tu cuenta está abierta en otro dispositivo. Confirma si quieres cambiarla a este dispositivo. La sesión anterior se cerrará.</p>
                <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                    <form method="POST" action="{{ route('login.session-conflict.cancel') }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="_context" value="{{ $contextToken }}">
                        <button type="submit" class="w-full rounded-xl border border-barvelio-border px-4 py-3 text-sm font-semibold text-barvelio-muted outline-none transition hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold">Cancelar</button>
                    </form>
                    <form method="POST" action="{{ route('login.session-conflict.confirm') }}" class="flex-1">
                        @csrf
                        <input type="hidden" name="_context" value="{{ $contextToken }}">
                        <button type="submit" class="w-full rounded-xl bg-barvelio-gold px-4 py-3 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold">Cambiar a este dispositivo</button>
                    </form>
                </div>
            </section>
        @else
            <x-session-conflict-modal />
        @endif
    @endif

</x-guest-layout>