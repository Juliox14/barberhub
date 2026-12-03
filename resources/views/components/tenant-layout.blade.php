@props(['barbershop', 'roleLabel', 'activePage' => 'dashboard', 'canManageMembers' => false, 'canManageBranding' => false, 'canViewCustomers' => false])

@php
    $showGoogleCalendarConnectionButton = $canConnectGoogleCalendar;
    $googleCalendarConnected = $googleCalendarConnection?->connected_at !== null;
    $googleCalendarButtonLabel = $googleCalendarConnected
        ? 'Google Calendar conectado'
        : 'Conectar Google Calendar';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-app-name="{{ config('app.name', 'Barvel') }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0C0B09">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="apple-touch-icon" href="/icons/barberhub-180.png">
        <title>{{ $barbershop->name }} · {{ config('app.name', 'Barvel') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/pwa.js'])
    </head>
    <body class="bh-app font-sans antialiased">
        <div x-data="{ menuOpen: false, sidebarCollapsed: localStorage.getItem('bh-sidebar-collapsed') === 'true' }" x-on:keydown.escape.window="if (menuOpen && window.matchMedia('(max-width: 1023px)').matches && !Array.from(document.querySelectorAll('[role=dialog][aria-modal=true], dialog[open]')).some(dialog => dialog.getClientRects().length > 0)) { menuOpen = false; $nextTick(() => $refs.mobileMenuTrigger?.focus()); }" :class="sidebarCollapsed ? 'lg:grid-cols-[5.5rem_minmax(0,1fr)]' : 'lg:grid-cols-[250px_minmax(0,1fr)]'" class="min-h-screen lg:grid lg:transition-[grid-template-columns] lg:duration-300 lg:ease-[cubic-bezier(0.16,1,0.3,1)]">
            <aside
                class="bh-sidebar fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col border-r px-4 py-6 transition-[transform] duration-300 ease-[cubic-bezier(0.16,1,0.3,1)] lg:sticky lg:top-0 lg:h-screen lg:w-auto lg:translate-x-0"
                :class="{ 'translate-x-0': menuOpen, 'bh-sidebar--collapsed': sidebarCollapsed }"
            >
                <div class="bh-sidebar__header flex items-center justify-between gap-4 px-3">
                    <a href="{{ route('tenant.dashboard', $barbershop) }}" class="bh-brand" aria-label="Barvel, inicio">
                        <img src="{{ asset('images/logo.png') }}" alt="Barvel" class="h-10 w-auto shrink-0 object-contain">
                    </a>
                    <button type="button" class="bh-sidebar__collapse-button hidden rounded-md p-2 text-barvelio-subtle transition hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold lg:inline-flex" x-on:click="sidebarCollapsed = ! sidebarCollapsed; localStorage.setItem('bh-sidebar-collapsed', sidebarCollapsed)" :aria-label="sidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral'" :title="sidebarCollapsed ? 'Expandir menú lateral' : 'Contraer menú lateral'">
                        <svg class="h-4 w-4 transition-transform duration-300" :class="sidebarCollapsed ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m12 4-6 6 6 6"/></svg>
                    </button>
                    <button type="button" class="rounded-md p-2 text-barvelio-subtle hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold lg:hidden" x-on:click="menuOpen = false" aria-label="Cerrar menú">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <nav class="mt-10 space-y-1" aria-label="Navegación de barbería">
                    @if ($canManageMembers)
                        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-barvelio-subtle">Operación</p>
                    @else
                        <p class="px-3 pb-2 text-[11px] font-semibold uppercase tracking-[0.14em] text-barvelio-subtle">Mi trabajo</p>
                    @endif
                    <x-ui.nav-link :href="route('tenant.dashboard', $barbershop)" :active="$activePage === 'dashboard'">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10Z"/></svg>
                        Inicio
                    </x-ui.nav-link>

                    @if ($canManageMembers)
                        <x-ui.nav-link :href="route('tenant.appointments.index', $barbershop)" :active="$activePage === 'appointments'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 15 2 2 5-5"/></svg>
                            Agenda
                        </x-ui.nav-link>
                        @if ($canViewCustomers)
                            <x-ui.nav-link :href="route('tenant.customers.index', $barbershop)" :active="$activePage === 'customers'">
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                Clientes
                            </x-ui.nav-link>
                        @endif
                        <x-ui.nav-link :href="route('tenant.members.index', $barbershop)" :active="$activePage === 'members'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Equipo
                        </x-ui.nav-link>
                        <x-ui.nav-link :href="route('tenant.barber-availability.index', $barbershop)" :active="$activePage === 'barber-availability'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h10M4 18h7"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 14v6M15 17h6"/></svg>
                            Disponibilidad
                        </x-ui.nav-link>

                        <p class="px-3 pb-2 pt-4 text-[11px] font-semibold uppercase tracking-[0.14em] text-barvelio-subtle">Negocio</p>
                        <x-ui.nav-link :href="route('tenant.services.index', $barbershop)" :active="$activePage === 'services'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10"/><path stroke-linecap="round" stroke-linejoin="round" d="M18 15.5c0 1.38-1.12 2.5-2.5 2.5S13 16.88 13 15.5s1.12-2.5 2.5-2.5S18 14.12 18 15.5Z"/></svg>
                            Servicios
                        </x-ui.nav-link>
                        <x-ui.nav-link :href="route('tenant.business-hours.index', $barbershop)" :active="$activePage === 'business-hours'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2"/></svg>
                            Horarios
                        </x-ui.nav-link>
                        @if ($canManageBranding)
                            <x-ui.nav-link :href="route('tenant.branding.edit', $barbershop)" :active="$activePage === 'branding'">
                                <img src="{{ asset('images/icons/brand-palette.png') }}" alt="" class="h-5 w-5" width="20" height="20" aria-hidden="true">
                                Marca
                            </x-ui.nav-link>
                        @endif
                        <details data-report-navigation="desktop mobile" class="group mt-6 border-t border-barvelio-border pt-5" @if ($activePage === 'reports') open @endif>
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-sm font-semibold text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold [&::-webkit-details-marker]:hidden">
                                <span class="inline-flex items-center gap-3">
                                    <img src="{{ asset('images/icons/dashboard-status.png') }}" alt="" width="20" height="20" class="h-5 w-5 shrink-0" aria-hidden="true">
                                    Reportes
                                </span>
                                <svg class="h-4 w-4 shrink-0 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                            </summary>
                            <div class="mt-1 space-y-1 pl-2">
                                @foreach ([
                                    'summary' => 'Resumen de citas',
                                    'evolution' => 'Evolución de atenciones',
                                    'demand' => 'Demanda por día y horario',
                                    'services' => 'Servicios más realizados',
                                    'barbers' => 'Actividad por barbero',
                                    'customers' => 'Clientes nuevos y recurrentes',
                                ] as $report => $reportLabel)
                                    <x-ui.nav-link :href="route('tenant.reports.'.$report, $barbershop)" :active="request()->routeIs('tenant.reports.'.$report)">
                                        {{ $reportLabel }}
                                    </x-ui.nav-link>
                                @endforeach
                            </div>
                        </details>
                    @else
                        <x-ui.nav-link :href="route('tenant.appointments.index', $barbershop)" :active="$activePage === 'appointments'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 15 2 2 5-5"/></svg>
                            Mi agenda
                        </x-ui.nav-link>
                        @if ($canViewCustomers)
                            <x-ui.nav-link :href="route('tenant.customers.index', $barbershop)" :active="$activePage === 'customers'">
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                Mis clientes
                            </x-ui.nav-link>
                        @endif
                        <x-ui.nav-link :href="route('tenant.barber-services.self.edit', $barbershop)" :active="$activePage === 'barber-services'">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M4 12h16M4 17h10"/></svg>
                            Mis servicios
                        </x-ui.nav-link>
                        <x-ui.nav-link :href="route('profile.edit')">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 21a7 7 0 0 1 14 0"/></svg>
                            Mi perfil
                        </x-ui.nav-link>
                    @endif
                </nav>

                @if ($showGoogleCalendarConnectionButton)
                    <nav class="mt-auto mb-4" aria-label="Integraciones de barbería">
                        <button type="button" x-on:click="$dispatch('open-modal', 'google-calendar-connection')" aria-haspopup="dialog" aria-controls="google-calendar-connection-dialog" class="flex min-h-14 w-full items-center justify-center gap-2 rounded-lg border border-barvelio-border bg-barvelio-surface px-3 py-2 text-center text-xs font-semibold leading-4 text-barvelio-ivory transition hover:border-barvelio-subtle hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : ''" title="{{ $googleCalendarButtonLabel }}">
                            <img src="{{ asset('images/icons/google-calendar.png') }}" alt="" width="20" height="20" class="h-5 w-5 shrink-0" aria-hidden="true">
                            <span :class="sidebarCollapsed ? 'lg:sr-only' : ''">{{ $googleCalendarButtonLabel }}</span>
                        </button>
                    </nav>
                @endif

                <x-ui.surface as="div" class="{{ $showGoogleCalendarConnectionButton ? '' : 'mt-auto' }} p-4">
                    <p class="text-sm font-semibold text-barvelio-ivory">{{ $barbershop->name }}</p>
                </x-ui.surface>
            </aside>

            <div class="min-w-0">
                <header class="bh-topbar sticky top-0 z-30 flex min-h-16 items-center justify-between gap-3 border-b px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button type="button" x-ref="mobileMenuTrigger" class="rounded-md p-2 text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold lg:hidden" x-on:click="menuOpen = true" aria-label="Abrir menú">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                        </button>
                        @if ($barbershop->brand_logo_path)
                            <img src="{{ route('tenant.branding.asset', [$barbershop, 'logo']) }}" alt="" class="h-9 w-9 shrink-0 rounded-md bg-barvelio-ivory object-contain p-0.5">
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-barvelio-ivory">{{ $barbershop->name }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="hidden text-right sm:block">
                            <p class="text-sm font-semibold text-barvelio-ivory">{{ Auth::user()->name }}</p>
                            <p class="text-xs text-barvelio-muted">{{ $roleLabel }}</p>
                        </div>
                        <div class="bh-user-avatar" aria-hidden="true">{{ str(Auth::user()->name)->substr(0, 1)->upper() }}</div>
                        <x-account-settings-menu :tenant-settings-url="$canManageMembers && $activePage !== 'account-security' ? route('tenant.settings.edit', $barbershop) : null" />
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-md p-2 text-barvelio-subtle transition hover:bg-barvelio-surface-muted hover:text-barvelio-ivory focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold" aria-label="Cerrar sesión">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m8-8v-1a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v18a2 2 0 0 1-2 2h-6a2 2 0 0 1-2-2v-1"/></svg>
                            </button>
                        </form>
                    </div>
                </header>
                <main class="p-4 sm:p-6 lg:p-8">
                    <x-credential-security-notice />
                    <x-pwa-controls :barbershop="$barbershop" />
                    {{ $slot }}
                </main>
                <x-credits-footer />
            </div>
        </div>
        @if ($canConnectGoogleCalendar)
            @include('tenant.partials.google-calendar-modal')
        @endif
        <x-form-feedback />
        <x-session-monitor />
    </body>
</html>
