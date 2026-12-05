<x-customer-auth-layout :barbershop="$invitation->barbershop">
    @if ($wrongAccount)
        <header class="mb-8">
            <h1 class="text-3xl font-bold tracking-[-0.035em] bh-auth-text">Cambia de cuenta</h1>
            <p class="mt-2 text-sm leading-6 bh-auth-muted">Esta invitación corresponde a otra cuenta. Cierra sesión y vuelve a abrir el enlace para continuar con la cuenta correcta.</p>
        </header>

        <div class="space-y-4 rounded-xl border bh-auth-border bh-auth-surface p-5">
            <p class="text-sm leading-6 bh-auth-muted">No vinculamos ningún historial ni cambiamos la cuenta que está abierta.</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="bh-public-button bh-auth-submit">
                    Cerrar sesión
                </button>
            </form>
        </div>
    @else
        <header class="mb-8">
            <h1 class="text-3xl font-bold tracking-[-0.035em] bh-auth-text">Confirmar vinculación</h1>
            <p class="mt-2 text-sm leading-6 bh-auth-muted">La barbería {{ $invitation->barbershop->name }} quiere vincular la ficha de cliente de {{ $invitation->customer->name }} con tu cuenta.</p>
        </header>

        <div class="space-y-4 rounded-xl border bh-auth-border bh-auth-surface p-5">
            <p class="text-sm leading-6 bh-auth-muted">Al confirmar, tu cuenta tendrá acceso a esta ficha y se conservarán las citas que ya están asociadas. Esta acción no combinará historiales ni modificará tus datos personales.</p>
            <p class="text-sm bh-auth-muted">Invitación dirigida a <span class="font-semibold bh-auth-text">{{ $invitation->email }}</span>. Vence el {{ $invitation->expires_at->format('d/m/Y H:i') }}.</p>
        </div>

        <form method="POST" action="{{ route('customer-invitations.accept', $token) }}" class="mt-6">
            @csrf
            <button type="submit" class="bh-public-button bh-auth-submit">
                Confirmar vinculación
            </button>
        </form>
    @endif
</x-customer-auth-layout>
