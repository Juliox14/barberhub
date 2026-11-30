@php
    $homeUrl = \Illuminate\Support\Facades\Route::has('home') ? route('home') : url('/');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-app-name="{{ config('app.name', 'Barvel') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ config('app.name', 'Barvel') }}</title>
    <style>
        :root {
            color-scheme: dark;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #0C0B09;
            color: #F7F3EB;
        }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; background: #0C0B09; }
        a { color: inherit; }
        a:focus-visible { outline: 2px solid #DAAE57; outline-offset: 5px; }
        .error {
            min-height: 100vh;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            align-items: center;
            justify-items: center;
            gap: clamp(12px, 3vh, 28px);
            padding: clamp(32px, 7vw, 88px) 24px;
            overflow: hidden;
        }
        .copy { width: min(100%, 440px); text-align: center; }
        .code {
            display: flex;
            align-items: baseline;
            justify-content: center;
            gap: 0.5rem;
            color: #F7F3EB;
            font-size: clamp(4rem, 9vw, 6rem);
            font-weight: 800;
            letter-spacing: -0.04em;
            line-height: 1;
        }
        .code span { color: #DAAE57; font-size: 0.875rem; font-weight: 600; letter-spacing: 0.12em; }
        h1 {
            margin: 24px 0 0;
            color: #F7F3EB;
            font-size: clamp(1.4rem, 3vw, 2rem);
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.25;
            text-wrap: balance;
        }
        p { max-width: 38ch; margin: 16px auto 0; color: #BDB6AA; font-size: 1rem; line-height: 1.65; }
        .guidance { margin-top: 10px; color: #A39D91; font-size: 0.875rem; }
        .action {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            margin-top: 32px;
            padding: 0 24px;
            border: 1px solid #DAAE57;
            border-radius: 999px;
            color: #F7F3EB;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            transition: border-color 160ms ease-out, color 160ms ease-out;
        }
        .action:hover { border-color: #E8C77E; color: #E8C77E; }
        .illustration {
            display: grid;
            width: min(100%, 540px);
            place-items: center;
        }
        .illustration img {
            display: block;
            width: 100%;
            height: auto;
            max-height: 42vh;
            object-fit: contain;
            filter: drop-shadow(0 0 22px rgb(218 174 87 / 12%));
        }
        @media (min-width: 760px) {
            .error {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
                gap: clamp(16px, 4vw, 64px);
                padding: 48px clamp(36px, 8vw, 120px);
            }
            .copy { justify-self: end; }
            .illustration { justify-self: start; }
            .illustration img { max-height: 72vh; }
        }
        @media (max-width: 759px) {
            .error { align-content: center; }
            .illustration { width: min(100%, 390px); }
            .illustration img { max-height: 34vh; }
        }
        @media (prefers-reduced-motion: reduce) {
            .action { transition: none; }
        }
    </style>
</head>
<body>
    <main class="error" id="main-content">
        <section class="copy" aria-labelledby="error-title">
            <span class="code" aria-hidden="true">{{ $code }}<span>-error</span></span>
            <h1 id="error-title">{{ $title }}</h1>
            <p>{{ $message }}</p>
            <p class="guidance">{{ $guidance }}</p>
            <a class="action" href="{{ $homeUrl }}">{{ __('errors.home') }}</a>
        </section>
        <div class="illustration">
            <img src="{{ asset('images/errors/logo-disconnected.png') }}" alt="Logotipo de {{ config('app.name', 'Barvel') }} con el cable desconectado">
        </div>
    </main>
</body>
</html>
