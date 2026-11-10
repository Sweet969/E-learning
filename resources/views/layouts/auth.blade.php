<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Login') — E-Learning M. HYASIN</title>

    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="bg-light d-flex align-items-center min-vh-100 py-5">
    <div class="container">
        @yield('content')
    </div>

    @stack('scripts')
</body>
</html>
