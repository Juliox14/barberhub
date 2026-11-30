<x-platform-layout :title="'Bitácora de seguridad · '.config('app.name', 'Barvel')" active-page="security-audit-logs">
    <div class="mx-auto max-w-[1440px] space-y-6">
        <header>
            <h1 class="text-3xl font-bold tracking-[-0.035em] text-barvelio-ivory sm:text-4xl">Bitácora de seguridad</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-barvelio-subtle">Historial de accesos y cambios administrativos relevantes de la plataforma.</p>
        </header>

        <div data-audit-poller data-endpoint="{{ $auditPollEndpoint }}">
            <div data-audit-results>
                @include('platform.partials.security-audit-results')
            </div>
            <p data-audit-status class="mt-2 min-h-5 text-xs text-barvelio-subtle" role="status" aria-live="polite" aria-atomic="true"></p>
        </div>
    </div>
</x-platform-layout>
