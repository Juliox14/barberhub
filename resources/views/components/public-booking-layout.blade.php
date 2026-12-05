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
            <nav class="bh-public-header-actions" aria-label="Cuenta y reservas">
                @if (auth()->check())
                    @if (auth()->user()->customers()->where('barbershop_id', $barbershop->id)->exists())
                        <a href="{{ route('customer.profile.show', $barbershop) }}" class="bh-public-link">Mi perfil</a>
                    @else
                        <a href="{{ route('customer.join.show', $barbershop) }}" class="bh-public-link">Únete a {{ $barbershop->name }}</a>
                    @endif
                @else
                    <a href="{{ route('customer.auth.login', $barbershop) }}" class="bh-public-link">Iniciar sesión</a>
                    <a href="{{ route('customer.auth.register', $barbershop) }}" class="bh-public-link">Únete a {{ $barbershop->name }}</a>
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
    <footer class="bh-public-footer">Reservas con {{ config('app.name', 'Barvel') }} · Horarios de {{ $barbershop->timezone }}@unless ($preview) · <a href="https://icons8.com" class="bh-public-link">Iconos de Icons8</a>@endunless</footer>
</body>
</html>
