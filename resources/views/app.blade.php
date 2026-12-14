<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700" rel="stylesheet" />

        @routes
        @vite(['resources/js/app.ts'])
        @inertiaHead

        {{-- Colores configurables (Configuracion > Colores). Va despues de la hoja de estilos para ganarle a los valores de fabrica. --}}
        <style id="theme-vars">:root{ {!! \App\Support\Theme::css() !!} }</style>
    </head>
    <body class="bg-surface font-sans text-gray-800 antialiased">
        @inertia
    </body>
</html>
