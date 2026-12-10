<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="{{ config('brand.colors.base') }}">
    <title>@yield('title', \App\Support\Brand::appName()) · {{ \App\Support\Brand::appName() }}</title>
    @include('layouts.partials.favicons')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css">
    <style>
        :root {
            --brand-lightest: {{ config('brand.colors.lightest') }};
            --brand-light: {{ config('brand.colors.light') }};
            --brand-base: {{ config('brand.colors.base') }};
            --brand-dark: {{ config('brand.colors.dark') }};
            --brand-darkest: {{ config('brand.colors.darkest') }};
            --brand-rgb: {{ config('brand.colors.rgb', '14, 159, 154') }};

            --bs-primary: var(--brand-base);
            --bs-primary-rgb: var(--brand-rgb);
            --bs-link-color: var(--brand-dark);
            --bs-link-hover-color: var(--brand-darkest);
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/dexi.css') }}?v={{ @filemtime(public_path('css/dexi.css')) }}">
    @stack('styles')
</head>
<body>
    @yield('content')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
    @stack('scripts')
    {{-- Después de los scripts de la pantalla: selects con buscador y modales que se reabren. --}}
    <script src="{{ asset('js/dexi-select.js') }}?v={{ @filemtime(public_path('js/dexi-select.js')) }}"></script>
</body>
</html>
