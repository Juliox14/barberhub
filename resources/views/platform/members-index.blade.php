<x-platform-layout :title="'Miembros · '.config('app.name', 'Barvel')" active-page="members">
    <div class="mx-auto max-w-[1440px] space-y-6">
        <header>
            <h1 class="text-3xl font-bold tracking-tight text-barvelio-ivory sm:text-4xl">Miembros de las barberías</h1>
            <p class="mt-2 text-sm leading-6 text-barvelio-subtle">Consulta dueños, administradores, barberos y clientes. Esta vista es de solo lectura.</p>
        </header>

        <x-ui.surface as="section" class="p-5 sm:p-6">
            <form method="GET" action="{{ route('platform.members.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="w-full sm:max-w-md">
                    <label for="barbershop" class="block text-sm font-semibold text-barvelio-muted">Barbería</label>
                    <select id="barbershop" name="barbershop" class="mt-2 w-full rounded-lg border-barvelio-border bg-barvelio-surface text-sm text-barvelio-ivory focus:border-barvelio-gold focus:ring-barvelio-gold">
                        <option value="">Todas las barberías</option>
                        @foreach ($barbershops as $barbershop)
                            <option value="{{ $barbershop->slug }}" @selected($selectedBarbershop?->id === $barbershop->id)>{{ $barbershop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-barvelio-gold px-4 py-2.5 text-sm font-bold text-barvelio-dark hover:bg-barvelio-gold-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold">Filtrar</button>
            </form>
        </x-ui.surface>

        <x-ui.surface as="section" class="overflow-hidden">
            <header class="border-b border-barvelio-border px-5 py-5 sm:px-6">
                <h2 class="text-lg font-bold text-barvelio-ivory">Equipo · {{ $memberships->total() }}</h2>
                <p class="mt-1 text-sm text-barvelio-subtle">Dueños, administradores y barberos, incluidas las membresías inactivas.</p>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-barvelio-border text-left text-sm">
                    <thead class="bg-barvelio-surface text-barvelio-subtle">
                        <tr>
                            <x-sortable-heading column="name" label="Nombre" :sort="$teamSort['sort']" :direction="$teamSort['direction']" sort-parameter="team_sort" direction-parameter="team_direction" page-parameter="team_page" />
                            <x-sortable-heading column="email" label="Correo" :sort="$teamSort['sort']" :direction="$teamSort['direction']" sort-parameter="team_sort" direction-parameter="team_direction" page-parameter="team_page" />
                            <x-sortable-heading column="barbershop" label="Barbería" :sort="$teamSort['sort']" :direction="$teamSort['direction']" sort-parameter="team_sort" direction-parameter="team_direction" page-parameter="team_page" />
                            <x-sortable-heading column="role" label="Rol" :sort="$teamSort['sort']" :direction="$teamSort['direction']" sort-parameter="team_sort" direction-parameter="team_direction" page-parameter="team_page" />
                            <x-sortable-heading column="status" label="Estado" :sort="$teamSort['sort']" :direction="$teamSort['direction']" sort-parameter="team_sort" direction-parameter="team_direction" page-parameter="team_page" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-barvelio-border text-barvelio-muted">
                        @forelse ($memberships as $membership)
                            <tr>
                                <td class="px-5 py-4 font-semibold text-barvelio-ivory">{{ $membership->user->name }}</td>
                                <td class="px-5 py-4">{{ $membership->user->email }}</td>
                                <td class="px-5 py-4">{{ $membership->barbershop->name }}</td>
                                <td class="px-5 py-4">{{ $roleLabels[$membership->role] ?? $membership->role }}</td>
                                <td class="px-5 py-4">{{ $membership->status === \App\Models\Membership::STATUS_ACTIVE ? 'Activo' : 'Inactivo' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-barvelio-subtle">No hay miembros del equipo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($memberships->hasPages())
                <div class="border-t border-barvelio-border p-5">{{ $memberships->links() }}</div>
            @endif
        </x-ui.surface>

        <x-ui.surface as="section" class="overflow-hidden">
            <header class="border-b border-barvelio-border px-5 py-5 sm:px-6">
                <h2 class="text-lg font-bold text-barvelio-ivory">Clientes · {{ $customers->total() }}</h2>
                <p class="mt-1 text-sm text-barvelio-subtle">Incluye clientes que todavía no tienen una cuenta vinculada.</p>
            </header>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-barvelio-border text-left text-sm">
                    <thead class="bg-barvelio-surface text-barvelio-subtle">
                        <tr>
                            <x-sortable-heading column="name" label="Nombre" :sort="$customerSort['sort']" :direction="$customerSort['direction']" sort-parameter="customers_sort" direction-parameter="customers_direction" page-parameter="customers_page" />
                            <x-sortable-heading column="email" label="Correo" :sort="$customerSort['sort']" :direction="$customerSort['direction']" sort-parameter="customers_sort" direction-parameter="customers_direction" page-parameter="customers_page" />
                            <x-sortable-heading column="phone" label="Teléfono" :sort="$customerSort['sort']" :direction="$customerSort['direction']" sort-parameter="customers_sort" direction-parameter="customers_direction" page-parameter="customers_page" />
                            <x-sortable-heading column="barbershop" label="Barbería" :sort="$customerSort['sort']" :direction="$customerSort['direction']" sort-parameter="customers_sort" direction-parameter="customers_direction" page-parameter="customers_page" />
                            <x-sortable-heading column="account" label="Cuenta" :sort="$customerSort['sort']" :direction="$customerSort['direction']" sort-parameter="customers_sort" direction-parameter="customers_direction" page-parameter="customers_page" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-barvelio-border text-barvelio-muted">
                        @forelse ($customers as $customer)
                            <tr>
                                <td class="px-5 py-4 font-semibold text-barvelio-ivory">{{ $customer->name }}</td>
                                <td class="px-5 py-4">{{ $customer->email ?? 'Sin correo' }}</td>
                                <td class="px-5 py-4">{{ $customer->phone ?? 'Sin teléfono' }}</td>
                                <td class="px-5 py-4">{{ $customer->barbershop->name }}</td>
                                <td class="px-5 py-4">{{ $customer->user_id ? 'Vinculada' : 'Sin cuenta' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-10 text-center text-barvelio-subtle">No hay clientes registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($customers->hasPages())
                <div class="border-t border-barvelio-border p-5">{{ $customers->links() }}</div>
            @endif
        </x-ui.surface>
    </div>
</x-platform-layout>
