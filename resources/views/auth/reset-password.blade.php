<x-guest-layout>
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Elige una nueva contraseña</h1>
        <p class="mt-2 text-sm leading-6 text-barvelio-muted">Completa el formulario para recuperar el acceso a tu cuenta.</p>
    </header>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div>
            <label for="email" class="block text-sm font-semibold text-barvelio-ivory">Correo electrónico</label>
            <input id="email" class="mt-2 block w-full rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-3 text-sm text-barvelio-ivory outline-none transition focus:border-barvelio-gold focus:ring-2 focus:ring-barvelio-gold/25" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" inputmode="email">
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>
        <div>
            <label for="password" class="block text-sm font-semibold text-barvelio-ivory">Nueva contraseña</label>
            <x-password-field id="password" class="mt-2">
                <x-text-input id="password" class="block w-full pr-12" type="password" name="password" required autocomplete="new-password" />
            </x-password-field>
            <x-password-requirements />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-barvelio-ivory">Confirmar contraseña</label>
            <x-password-field id="password_confirmation" class="mt-2">
                <x-text-input id="password_confirmation" class="block w-full pr-12" type="password" name="password_confirmation" required autocomplete="new-password" />
            </x-password-field>
        </div>
        <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold">Restablecer contraseña</button>
    </form>
</x-guest-layout>
