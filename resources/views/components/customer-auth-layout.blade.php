@props(['barbershop'])
@php($branding = \App\Support\TenantBranding::resolve($barbershop))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Acceso de clientes · {{ $barbershop->name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bh-public bh-customer-auth" data-customer-auth-page data-theme="{{ $branding['theme'] }}" style="color-scheme: {{ $branding['theme'] }}; --bh-canvas: {{ $branding['text'] }}; --bh-foreground: {{ $branding['surface'] }}; --bh-muted: {{ $branding['muted'] }}; --bh-subtle: {{ $branding['subtle'] }}; --bh-border: {{ $branding['border'] }}; --bh-brand-primary: {{ $branding['primary'] }}; --bh-brand-primary-ink: {{ $branding['primary_foreground'] }}; --bh-brand-primary-text: {{ $branding['primary_text'] }}; --bh-brand-accent: {{ $branding['accent'] }}; --bh-brand-accent-ink: {{ $branding['accent_foreground'] }}; --bh-brand-surface: {{ $branding['surface'] }};">
    <main class="bh-customer-auth-card">
        <div class="bh-customer-auth-identity">
            @if ($barbershop->brand_logo_path)
                <img src="{{ route('tenant.branding.asset', [$barbershop, 'logo']) }}" alt="" width="48" height="48">
            @endif
            <strong>{{ $barbershop->name }}</strong>
        </div>
        {{ $slot }}
        <p class="bh-customer-auth-signature">Tecnología de {{ config('app.name', 'Barvel') }}</p>
    </main>
</body>
</html>
