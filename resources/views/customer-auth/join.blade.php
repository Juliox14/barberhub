<x-customer-auth-layout :barbershop="$barbershop">
    <header class="mb-7">
        <h1 class="mt-2 text-3xl font-bold tracking-[-0.035em] bh-auth-text">Confirma tu incorporación</h1>
        <p class="mt-3 text-sm leading-6 bh-auth-muted">Vincularemos tu cuenta verificada con una ficha de esta barbería si existe. Tu historial y tus preferencias se conservarán sin combinar datos de otros establecimientos.</p>
    </header>

    <x-input-error :messages="$errors->get('join')" class="mb-5" />

    <form method="POST" action="{{ route('customer.join.store', $barbershop) }}" class="bh-auth-form">
        @csrf
        <input type="hidden" name="intent" value="{{ $intent }}">
        <button type="submit" class="bh-public-button bh-auth-submit">Confirmar que quiero unirme</button>
    </form>

    <p class="mt-6 text-center text-sm bh-auth-muted"><a class="font-semibold bh-auth-link underline underline-offset-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('public.booking.create', $barbershop) }}">Continuar como invitado</a></p>
</x-customer-auth-layout>
