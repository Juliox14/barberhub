<x-customer-auth-layout :barbershop="$barbershop">
    <header>
    <h1 class="text-2xl font-bold bh-auth-text">Verifica tu identidad</h1>
    <p class="mt-3 text-sm bh-auth-muted">Ingresa el código de tu aplicación autenticadora o uno de tus códigos de recuperación. No compartas estos códigos.</p>
    </header>
    <form method="POST" action="{{ route('two-factor.verify') }}" class="mt-6 bh-auth-form">
        @csrf
        @if (is_string($contextToken ?? null))
            <input type="hidden" name="_context" value="{{ $contextToken }}">
        @endif
        <div>
            <label for="code" class="block text-sm font-semibold bh-auth-text">Código de autenticación</label>
            <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm bh-auth-text placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" autofocus />
        </div>
        <p class="text-sm bh-auth-muted">O, si no tienes acceso a tu aplicación:</p>
        <div>
            <label for="recovery_code" class="block text-sm font-semibold bh-auth-text">Código de recuperación de un solo uso</label>
            <input id="recovery_code" name="recovery_code" autocomplete="off" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm bh-auth-text placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" />
        </div>
        <button type="submit" class="bh-public-button bh-auth-submit">Verificar y continuar</button>
    </form>
    @auth
        <form method="POST" action="{{ route('logout') }}" class="mt-4">
            @csrf
            <button type="submit" class="bh-public-button bh-auth-submit bh-auth-secondary">Cerrar sesión</button>
        </form>
    @else
        <form method="POST" action="{{ route('two-factor.cancel') }}" class="mt-4">
            @csrf
            @if (is_string($contextToken ?? null))
                <input type="hidden" name="_context" value="{{ $contextToken }}">
            @endif
            <button type="submit" class="bh-public-button bh-auth-submit bh-auth-secondary">Volver al inicio de sesión</button>
        </form>
    @endauth
</x-customer-auth-layout>
