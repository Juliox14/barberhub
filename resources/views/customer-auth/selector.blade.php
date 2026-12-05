<x-guest-layout>
    <header class="mb-7">
        <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory">Tus barberías</h1>
        <p class="mt-2 text-sm leading-6 text-barvelio-muted">Elige el espacio vinculado a tu cuenta. Cada barbería conserva su propio historial y perfil.</p>
    </header>

    <ul class="space-y-3">
        @foreach ($customers as $customer)
            @php($barbershop = $customer->barbershop)
            <li>
                <a href="{{ auth()->user()->email_verified_at === null ? route('customer.auth.verification.notice', $barbershop) : route('customer.profile.show', $barbershop) }}" class="flex items-center justify-between gap-4 rounded-xl border border-barvelio-border bg-barvelio-dark px-4 py-4 text-barvelio-ivory outline-none transition hover:border-barvelio-gold/60 focus-visible:ring-2 focus-visible:ring-barvelio-gold">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-semibold">{{ $barbershop->name }}</span>
                        <span class="mt-1 block text-xs text-barvelio-muted">{{ auth()->user()->email_verified_at === null ? 'Verifica tu correo para continuar' : 'Mi perfil e historial' }}</span>
                    </span>
                    <span class="shrink-0 text-sm font-semibold text-barvelio-gold-soft">Continuar</span>
                </a>
            </li>
        @endforeach
    </ul>
</x-guest-layout>
