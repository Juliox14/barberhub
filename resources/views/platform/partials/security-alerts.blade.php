<details open data-security-section="alerts" class="mb-6 rounded-xl border border-barvelio-border bg-barvelio-surface p-5 sm:p-6">
    <summary class="cursor-pointer rounded-md text-lg font-bold text-barvelio-ivory outline-none hover:text-barvelio-gold-soft focus-visible:ring-2 focus-visible:ring-barvelio-gold">Alertas de seguridad</summary>
    <p class="mt-2 text-sm text-barvelio-subtle">Últimos 20 grupos. Cada grupo conserva el total de ocurrencias y la última acción; la bitácora inferior conserva los eventos individuales. El correo se limita a uno por grupo cada 15 minutos.</p>
    <p class="mt-2 text-xs text-barvelio-subtle">
        Responsable: {{ config('security.alert_recipient') ?: 'sin configurar (solo alertas internas)' }}.
        Configurá SECURITY_ALERT_RECIPIENT y un transporte de correo real para recibir avisos externos.
        @if (in_array(config('mail.default'), ['log', 'array'], true))
            El transporte actual es {{ config('mail.default') }}: no entrega correo externo.
        @endif
    </p>
    <div class="mt-4 divide-y divide-barvelio-border">
        @forelse ($securityAlerts as $alert)
            <article class="space-y-1 py-3 text-sm text-barvelio-muted">
                <p class="font-semibold text-amber-100">{{ \App\Notifications\SecurityIncidentAlert::TITLES[$alert->event] ?? $alert->event }}</p>
                @if ($alert->subject_id !== null)
                    <p>{{ $alert->account_name ?? 'Cuenta eliminada' }} · {{ $alert->account_email ?? 'sin correo disponible' }} · Cuenta #{{ $alert->subject_id }}</p>
                @else
                    <p>{{ $alert->shop_name ?? 'Barbería eliminada' }} · Barbería #{{ $alert->barbershop_id }} · Módulo: {{ $alert->module }}</p>
                @endif
                <p class="break-words">{{ $alert->reason }}</p>
                <p class="text-xs text-barvelio-subtle">{{ $alert->occurrences }} {{ $alert->occurrences === 1 ? 'ocurrencia' : 'ocurrencias' }} · Última: {{ $alert->updated_at }}</p>
            </article>
        @empty
            <p class="py-3 text-sm text-barvelio-subtle">Todavía no hay alertas de contención.</p>
        @endforelse
    </div>
</details>
