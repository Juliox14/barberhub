<x-guest-layout>
    <header>
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Aún no tienes un espacio de cliente</h1>
        <p class="mt-3 text-sm leading-6 text-barvelio-muted">Tu cuenta de Barvel no está vinculada a una barbería. Puedes continuar como invitado al reservar o regresar a la página de una barbería para unirte de forma explícita.</p>
    </header>
    <div class="mt-7 flex flex-col gap-3">
        <a href="{{ url('/') }}" class="flex w-full items-center justify-center rounded-xl bg-barvelio-gold px-4 py-3.5 text-sm font-bold text-barvelio-dark outline-none transition hover:bg-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold">Volver al inicio</a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full rounded-xl border border-barvelio-border px-4 py-3 text-sm font-semibold text-barvelio-muted outline-none transition hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold">Cerrar sesión</button>
        </form>
    </div>
</x-guest-layout>
