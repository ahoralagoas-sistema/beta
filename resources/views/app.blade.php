<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        @vite('resources/js/app.ts')
        @inertiaHead
    </head>
    <body class="bg-stone-50 font-sans antialiased">
        <noscript>Ative o JavaScript para carregar esta página.</noscript>
        @inertia
    </body>
</html>
