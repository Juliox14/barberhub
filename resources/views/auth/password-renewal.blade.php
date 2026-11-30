<x-account-security-layout title="Renueva tu contraseña">
    <div class="mx-auto max-w-7xl space-y-6">
        <header>
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">Renueva tu contraseña</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-barvelio-muted">Tu contraseña ha vencido. Por seguridad, elige una contraseña nueva para continuar usando {{ config('app.name', 'Barvel') }}.</p>
        </header>

        <section class="rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6" aria-labelledby="password-renewal-heading">
            <h2 id="password-renewal-heading" class="text-lg font-bold text-barvelio-ivory">Nueva contraseña</h2>
            <form method="post" action="{{ route('password.update') }}" class="mt-5 max-w-2xl space-y-5">
                @csrf
                @method('put')

                <div>
                    <label for="current_password" class="mb-1 block text-sm font-medium text-barvelio-muted">Contraseña actual</label>
                    <x-password-field id="current_password">
                        <input id="current_password" name="current_password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" required autocomplete="current-password" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                    </x-password-field>
                    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2 !text-rose-300" />
                </div>

                <div>
                    <label for="password" class="mb-1 block text-sm font-medium text-barvelio-muted">Nueva contraseña</label>
                    <x-password-field id="password">
                        <input id="password" name="password" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" required autocomplete="new-password" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                    </x-password-field>
                    <x-password-requirements />
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2 !text-rose-300" />
                </div>

                <div>
                    <label for="password_confirmation" class="mb-1 block text-sm font-medium text-barvelio-muted">Confirma la contraseña</label>
                    <x-password-field id="password_confirmation">
                        <input id="password_confirmation" name="password_confirmation" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" required autocomplete="new-password" class="w-full rounded-md border-barvelio-border bg-barvelio-dark text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold pr-12">
                    </x-password-field>
                </div>

                <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-bold text-barvelio-dark shadow-[0_10px_24px_rgba(218,174,87,0.13)] transition hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold focus-visible:ring-offset-2 focus-visible:ring-offset-barvelio-dark">Renovar contraseña</button>
            </form>
        </section>
    </div>
</x-account-security-layout>
