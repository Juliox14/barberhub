<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="mt-2 text-3xl font-bold tracking-[-0.035em] bh-auth-text">Elige una nueva contraseña</h1>
        <p class="mt-2 text-sm leading-6 bh-auth-muted">Restablecerás la contraseña de la cuenta asociada a {{ $email }}.</p>
    </header>

    <form method="POST" action="{{ route('customer.auth.password.store', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div>
            <label for="password" class="block text-sm font-semibold bh-auth-text">Nueva contraseña</label>
            <x-password-field id="password" class="mt-2">
                <x-text-input id="password" class="block w-full pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password" required autocomplete="new-password" />
            </x-password-field>
            <x-customer-auth-password-requirements />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold bh-auth-text">Confirmar contraseña</label>
            <x-password-field id="password_confirmation" class="mt-2">
                <x-text-input id="password_confirmation" class="block w-full pr-12" type="password" x-bind:type="passwordVisible ? 'text' : 'password'" name="password_confirmation" required autocomplete="new-password" />
            </x-password-field>
        </div>

        <button type="submit" class="bh-public-button bh-auth-submit">Restablecer contraseña</button>
    </form>
</x-customer-auth-layout>
