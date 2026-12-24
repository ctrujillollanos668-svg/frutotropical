<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0F172A">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FrutoTropicales — Membresías VIP')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen text-[#0F172A] antialiased">
    @yield('content')

    @if(session('success') || session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.showNotify) {
                    window.showNotify(
                        @json(session('success') ? 'success' : 'error'),
                        @json(session('success') ? '¡Listo!' : 'Atención'),
                        @json(session('success') ?? session('error'))
                    );
                }
            });
        </script>
    @endif
</body>
</html>
