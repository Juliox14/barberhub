<x-customer-auth-layout :barbershop="$barbershop">
    <header>
        <h1>Ya hay una sesión abierta</h1>
        <p>Tu cuenta está abierta en otro dispositivo. Confirma si quieres cambiarla a este dispositivo. La sesión anterior se cerrará.</p>
    </header>
    <form method="POST" action="{{ route('login.session-conflict.confirm') }}">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <button type="submit" class="bh-public-button bh-auth-submit">Cambiar a este dispositivo</button>
    </form>
    <form method="POST" action="{{ route('login.session-conflict.cancel') }}" class="mt-4">
        @csrf
        <input type="hidden" name="_context" value="{{ $contextToken }}">
        <button type="submit" class="bh-public-button bh-auth-submit bh-auth-secondary">Cancelar</button>
    </form>
</x-customer-auth-layout>
