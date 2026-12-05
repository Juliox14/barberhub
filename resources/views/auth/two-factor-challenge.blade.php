<x-guest-layout>
    <h1 class="text-2xl font-bold text-barvelio-ivory">Verifica tu identidad</h1>
    <p class="mt-3 text-sm text-barvelio-muted">Ingresa el código de tu aplicación autenticadora o uno de tus códigos de recuperación. No compartas estos códigos.</p>
    <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 space-y-4">
        @csrf
        @if (is_string($contextToken ?? null))
            <input type="hidden" name="_context" value="{{ $contextToken }}">
        @endif
        <div>
            <label for="code" class="block text-sm font-semibold text-barvelio-ivory">Código de autenticación</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" autofocus />
        </div>
        <p class="text-sm text-barvelio-muted">O, si no tienes acceso a tu aplicación:</p>
        <div>
            <label for="recovery_code" class="block text-sm font-semibold text-barvelio-ivory">Código de recuperación de un solo uso</label>
            <input id="recovery_code" name="recovery_code" autocomplete="off" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" />
        </div>
        <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.16)] outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark active:bg-barvelio-gold-dark">Verificar y continuar</button>
    </form>
    @auth
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="flex w-full items-center justify-center rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm font-semibold text-barvelio-muted outline-none transition hover:border-barvelio-subtle hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Cerrar sesión</button>
        </form>
    @else
        <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4">
            @csrf
            @if (is_string($contextToken ?? null))
                <input type="hidden" name="_context" value="{{ $contextToken }}">
            @endif
            <button type="submit" class="flex w-full items-center justify-center rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm font-semibold text-barvelio-muted outline-none transition hover:border-barvelio-subtle hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Volver al inicio de sesión</button>
        </form>
    @endauth
</x-guest-layout>
