<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Styles -->
        <link rel="stylesheet" href="{{ asset('css/pos.css') }}">
    </head>
    <body class="auth-body">
        <div class="auth-container">
            <div class="auth-brand-panel">
                <div class="auth-logo">
                    <img src="{{ asset('images/logo.png') }}" alt="Prakas Grill Logo" class="auth-logo-img" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                    <span class="auth-logo-fallback">PG</span>
                </div>
                <div class="auth-brand-text">
                    <h1>Prakas Grill</h1>
                    <p>POS &amp; Inventory Suite</p>
                </div>
                <div class="auth-brand-caption">
                    Streamline orders, track stock, and stay on top of sales with a dark, modern control center.
                </div>
            </div>
            <div class="auth-card">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
