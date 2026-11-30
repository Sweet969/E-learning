<!doctype html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Masuk') — {{ config('branding.name') }}</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="antialiased">
    <div class="mhy-auth-page">
        <div class="container container-tight">
            @yield('content')

            <div class="text-center text-secondary small mt-3">
                {{ config('branding.footer') }}
            </div>
            <div class="text-center mt-2">
                @include('layouts._db-mode-indicator')
            </div>
        </div>
    </div>

    @stack('scripts')
</body>
</html>
