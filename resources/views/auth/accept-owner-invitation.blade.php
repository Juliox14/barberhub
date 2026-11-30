<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-white">Configura tu contraseña</h1>
        <p class="mt-2 text-sm leading-6 text-barvelio-muted">Al guardar tu contraseña, verificaremos este correo y podrás administrar tu barbería en {{ config('app.name', 'Barvel') }}.</p>
    </div>

    <form method="POST" action="{{ route('owner-invitations.complete') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div>
            <label for="email_display" class="block text-sm font-semibold text-barvelio-ivory">Correo electrónico</label>
            <input id="email_display" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-muted shadow-inner shadow-black/20 disabled:cursor-not-allowed" type="email" value="{{ $email }}" disabled autocomplete="username" />
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-barvelio-ivory">Nueva contraseña</label>
            <x-password-field id="password" class="mt-2">
                <input id="password" class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark pl-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25 pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password" required autofocus autocomplete="new-password" />
            </x-password-field>
            <x-password-requirements />
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-barvelio-ivory">Confirma la contraseña</label>
            <x-password-field id="password_confirmation" class="mt-2">
                <input id="password_confirmation" class="block w-full rounded-xl border border-barvelio-border bg-barvelio-dark pl-4 py-3 text-sm text-barvelio-ivory placeholder:text-barvelio-subtle shadow-inner shadow-black/20 outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25 pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
            </x-password-field>
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.16)] outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark active:bg-barvelio-gold-dark">Configurar contraseña</button>
        </div>
    </form>
</x-guest-layout>
