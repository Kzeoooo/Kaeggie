<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>Kaeggie — Comfort &amp; Care for Little Ones</title>

        @include('layouts.partials.head-brand')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-brand-ink antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-brand-surface">
            <div>
                <a href="/">
                    <x-application-logo layout="stacked" variant="dark" class="h-24 w-auto" />
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-lg border border-brand-gray-light/40 sm:rounded-2xl overflow-hidden">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>