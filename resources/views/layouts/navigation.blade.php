@php
    $dashboardDestination = \App\Support\TenantDashboard::destinationFor(Auth::user());
    $dashboardRoute = $dashboardDestination['route'] ?? null;
    $dashboardParameters = $dashboardDestination['parameters'] ?? [];
    $dashboardLabel = \App\Support\TenantDashboard::labelFor(Auth::user());
    $dashboardHref = $dashboardRoute !== null ? route($dashboardRoute, $dashboardParameters) : url('/dashboard');
@endphp

<nav x-data="{ open: false }" class="bg-barvelio-dark border-b border-barvelio-border">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ $dashboardHref }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-barvelio-ivory" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @if ($dashboardRoute !== null && $dashboardLabel !== null)
                        <x-nav-link :href="$dashboardHref" :active="request()->routeIs($dashboardRoute) || request()->routeIs('dashboard')">
                            {{ $dashboardLabel }}
                        </x-nav-link>
                    @endif
                    @if (Auth::user()?->is_platform_admin)
                        <details data-security-navigation="desktop" class="group relative self-center" @if (request()->routeIs('platform.security.*', 'platform.security-audit-logs.*')) open @endif>
                            <summary class="flex cursor-pointer list-none items-center gap-3 rounded-md px-3 py-2 text-sm font-medium text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold [&::-webkit-details-marker]:hidden">
                                <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2.75 20 6v5.25c0 4.9-3.35 8.6-8 10-4.65-1.4-8-5.1-8-10V6l8-3.25Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.75 12 2.1 2.1 4.4-4.4"/></svg>
                                <span>Seguridad</span>
                                <svg class="ml-auto h-4 w-4 shrink-0 group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                            </summary>
                            <div class="absolute left-0 z-50 mt-2 w-56 rounded-md border border-barvelio-border bg-barvelio-surface p-2 shadow-lg">
                                <x-responsive-nav-link :href="route('platform.security.index')" :active="request()->routeIs('platform.security.*')">
                                    Contención de seguridad
                                </x-responsive-nav-link>
                                <x-responsive-nav-link :href="route('platform.security-audit-logs.index')" :active="request()->routeIs('platform.security-audit-logs.*')">
                                    Bitácora y alertas
                                </x-responsive-nav-link>
                            </div>
                        </details>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-barvelio-muted bg-barvelio-dark hover:text-barvelio-ivory focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-barvelio-muted hover:text-barvelio-ivory hover:bg-barvelio-surface-muted focus:outline-none focus:bg-barvelio-surface-muted focus:text-barvelio-ivory transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if ($dashboardRoute !== null && $dashboardLabel !== null)
                <x-responsive-nav-link :href="$dashboardHref" :active="request()->routeIs($dashboardRoute) || request()->routeIs('dashboard')">
                    {{ $dashboardLabel }}
                </x-responsive-nav-link>
            @endif
            @if (Auth::user()?->is_platform_admin)
                <details open data-security-navigation="mobile" class="group">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-2 text-base font-medium text-barvelio-muted hover:bg-barvelio-surface-muted focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-barvelio-gold [&::-webkit-details-marker]:hidden">
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2.75 20 6v5.25c0 4.9-3.35 8.6-8 10-4.65-1.4-8-5.1-8-10V6l8-3.25Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m8.75 12 2.1 2.1 4.4-4.4"/></svg>
                        <span>Seguridad</span>
                        <svg class="ml-auto h-4 w-4 shrink-0 group-open:rotate-180" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </summary>
                    <div class="ml-4 border-l border-barvelio-border">
                        <x-responsive-nav-link :href="route('platform.security.index')" :active="request()->routeIs('platform.security.*')">
                            Contención de seguridad
                        </x-responsive-nav-link>
                        <x-responsive-nav-link :href="route('platform.security-audit-logs.index')" :active="request()->routeIs('platform.security-audit-logs.*')">
                            Bitácora y alertas
                        </x-responsive-nav-link>
                    </div>
                </details>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-barvelio-border">
            <div class="px-4">
                <div class="font-medium text-base text-barvelio-ivory">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-barvelio-muted">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
