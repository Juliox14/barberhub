<x-account-security-layout :title="$title">
    <div class="mx-auto max-w-7xl space-y-6">
        <header>
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">{{ $title }}</h1>
            <p class="mt-2 max-w-3xl text-sm leading-6 text-barvelio-muted">Guárdalos en un lugar seguro. Cada código solo puede usarse una vez y no volverán a mostrarse.</p>
        </header>

        <section class="overflow-hidden rounded-xl border border-barvelio-border bg-barvelio-surface" aria-label="Códigos de recuperación">
            <ul class="grid min-w-0 grid-cols-1 divide-y divide-barvelio-border sm:grid-cols-2 sm:divide-x sm:divide-y-0">
                @foreach ($recoveryCodes as $recoveryCode)
                    <li class="min-w-0 break-all px-5 py-4 font-mono text-sm text-barvelio-gold-soft sm:px-6">{{ $recoveryCode }}</li>
                @endforeach
            </ul>
        </section>

        <a class="inline-flex min-h-11 items-center rounded-md text-sm font-semibold text-barvelio-gold-soft underline decoration-barvelio-gold/40 underline-offset-4 outline-none hover:text-barvelio-ivory focus-visible:ring-2 focus-visible:ring-barvelio-gold" href="{{ route('two-factor.settings') }}">Volver a la configuración</a>
    </div>
</x-account-security-layout>
