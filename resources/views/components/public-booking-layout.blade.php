@props(['barbershop', 'branding', 'title' => 'Reserva tu cita', 'preview' => false])
<!DOCTYPE html>
<html lang="es" data-app-name="{{ config('app.name', 'Barvel') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @unless ($preview)<meta name="csrf-token" content="{{ csrf_token() }}">@endunless
    <title>{{ $title }} · {{ $barbershop->name }}</title>
    @if ($preview)
        <link rel="stylesheet" href="{{ \Illuminate\Support\Facades\Vite::asset('resources/css/app.css') }}">
        @php
            $previewBookingStyles = file_get_contents(resource_path('css/public-booking.css'));
            foreach ([
                'plus-jakarta-sans-400.ttf',
                'plus-jakarta-sans-500.ttf',
                'plus-jakarta-sans-600.ttf',
                'plus-jakarta-sans-700.ttf',
                'instrument-serif-italic.ttf',
            ] as $font) {
                $source = "url('../fonts/public-booking/{$font}')";
                $fontPath = '\'' . \Illuminate\Support\Facades\Vite::asset('resources/fonts/public-booking/'.$font) . '\'';
                $previewBookingStyles = str_replace($source, 'url('.$fontPath.')', $previewBookingStyles);
            }
        @endphp
        <style>{!! $previewBookingStyles !!}</style>
    @else
        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/pwa.js'])
    @endif
</head>
<body class="bh-public @if ($preview) bh-public--preview @endif" data-theme="{{ $branding['theme'] }}" style="color-scheme: {{ $branding['theme'] }}; --bh-canvas: {{ $branding['text'] }}; --bh-foreground: {{ $branding['surface'] }}; --bh-muted: {{ $branding['muted'] }}; --bh-subtle: {{ $branding['subtle'] }}; --bh-border: {{ $branding['border'] }}; --bh-brand-primary: {{ $branding['primary'] }}; --bh-brand-primary-ink: {{ $branding['primary_foreground'] }}; --bh-brand-primary-text: {{ $branding['primary_text'] }}; --bh-brand-accent: {{ $branding['accent'] }}; --bh-brand-accent-ink: {{ $branding['accent_foreground'] }}; --bh-brand-surface: {{ $branding['surface'] }};">
    <header class="bh-public-header">
        @if ($preview)
            <span class="bh-public-identity">
                @if ($barbershop->brand_logo_path)
                    <img data-branding-preview-logo src="{{ route('tenant.branding.asset', [$barbershop, 'logo']) }}" alt="" width="56" height="56">
                @else
                    <img data-branding-preview-logo alt="" width="56" height="56" hidden>
                @endif
                <span data-branding-preview-shop-name>{{ $barbershop->name }}</span>
            </span>
            <nav class="bh-public-header-actions" aria-label="Cuenta y reservas"><span class="bh-public-link" aria-disabled="true">Iniciar sesión</span></nav>
        @else
            <a href="{{ route('public.booking.create', $barbershop) }}" class="bh-public-identity">
                @if ($barbershop->brand_logo_path)
                    <img src="{{ route('tenant.branding.asset', [$barbershop, 'logo']) }}" alt="" width="56" height="56">
                @endif
                <span>{{ $barbershop->name }}</span>
            </a>
            <nav class="bh-public-header-actions" aria-label="Cuenta y reservas" data-customer-state="{{ !auth()->check() ? 'guest' : (auth()->user()->customers()->where('barbershop_id', $barbershop->id)->exists() ? 'linked' : 'unlinked') }}" data-customer-verified="{{ auth()->user()?->email_verified_at !== null ? 'true' : 'false' }}" data-customer-id="{{ auth()->id() }}">
                @if (auth()->check())
                    @if (auth()->user()->customers()->where('barbershop_id', $barbershop->id)->exists())
                        <a href="{{ route('customer.profile.show', $barbershop) }}" class="bh-public-link">Mi perfil</a>
                    @else
                        <a href="{{ route('customer.join.show', $barbershop) }}" class="bh-booking-auth-action bh-booking-auth-action--primary" data-booking-auth-open aria-label="Únete a {{ $barbershop->name }}"><span class="bh-booking-auth-long">Únete a {{ $barbershop->name }}</span><span class="bh-booking-auth-short" aria-hidden="true">Únete</span></a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="bh-booking-auth-action bh-booking-auth-action--ghost" style="width: 2.75rem; padding: .625rem;" aria-label="Cerrar sesión" title="Cerrar sesión">
                            <span aria-hidden="true" style="display: block; width: 1.25rem; height: 1.25rem; background-color: currentColor; -webkit-mask: url('{{ asset('images/icons/booking-logout.png') }}') center / contain no-repeat; mask: url('{{ asset('images/icons/booking-logout.png') }}') center / contain no-repeat;"></span>
                        </button>
                    </form>
                @else
                    <a href="{{ route('customer.auth.login', $barbershop) }}" class="bh-booking-auth-action bh-booking-auth-action--ghost" data-booking-auth-open aria-label="Iniciar sesión"><span class="bh-booking-auth-long">Iniciar sesión</span><span class="bh-booking-auth-short" aria-hidden="true">Ingresar</span></a>
                    <a href="{{ route('customer.auth.register', $barbershop) }}" class="bh-booking-auth-action bh-booking-auth-action--primary" data-booking-auth-open aria-label="Únete a {{ $barbershop->name }}"><span class="bh-booking-auth-long">Únete a {{ $barbershop->name }}</span><span class="bh-booking-auth-short" aria-hidden="true">Únete</span></a>
                @endif
            </nav>
        @endif
    </header>
    <main id="main-content" class="bh-public-main">
        @if (!$preview && $errors->any())
            <section role="alert" class="bh-public-error" aria-label="Revisa estos datos">
                <h2>No pudimos continuar</h2>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </section>
        @endif
        {{ $slot }}
    </main>
    @unless ($preview)
        <dialog class="bh-booking-auth-dialog" data-booking-auth-dialog aria-modal="true" aria-labelledby="booking-auth-title" data-booking-url="{{ route('public.booking.create', $barbershop) }}" data-session-url="{{ route('session.status') }}">
            <div class="bh-booking-auth-toolbar">
                <h2 id="booking-auth-title" class="sr-only">Acceso de clientes · {{ $barbershop->name }}</h2>
                <button type="button" class="bh-booking-auth-close" data-booking-auth-close aria-label="Cerrar autenticación"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round" /></svg></button>
            </div>
            <p role="status" class="bh-booking-auth-status" data-booking-auth-status>Cargando…</p>
            <iframe title="Acceso de clientes de {{ $barbershop->name }}" data-booking-auth-frame hidden></iframe>
        </dialog>
        <p class="bh-booking-auth-notice" role="status" data-booking-auth-notice hidden></p>
    @endunless
    <footer class="bh-public-footer">Reservas con {{ config('app.name', 'Barvel') }} · Horarios de {{ $barbershop->timezone }}@unless ($preview) · <a href="https://icons8.com" class="bh-public-link">Iconos de Icons8</a>@endunless</footer>
</body>
</html>
