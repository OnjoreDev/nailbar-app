<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'NailPro SaaS') }}</title>

        <!-- Fonts & Tailwind CSS via Vite -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-50 text-gray-900 antialiased font-sans selection:bg-pink-500 selection:text-white min-h-screen flex flex-col justify-between">
        <div class="flex-1 flex flex-col sm:justify-center items-center py-10 px-4 sm:px-6">
            <!-- NailPro Brand Mark -->
            <div class="mb-6">
                <a href="/" class="flex items-center gap-3">
                    <div class="w-11 h-11 rounded-xl bg-pink-600 flex items-center justify-center text-white font-bold text-xl shadow-lg shadow-pink-600/20">
                        💅
                    </div>
                    <span class="font-bold text-2xl tracking-tight text-gray-900">
                        Nail<span class="text-pink-600">Pro</span>
                    </span>
                </a>
            </div>

            <!-- Guest Card Container -->
            <div class="w-full sm:max-w-md bg-white shadow-md overflow-hidden rounded-2xl border border-gray-100">
                <div class="h-1.5 w-full bg-gradient-to-r from-pink-500 via-rose-500 to-amber-400"></div>
                <div class="p-6 sm:p-8">
                    {{ $slot }}
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-white border-t border-gray-200 py-6 text-center text-sm text-gray-500">
            <p>&copy; {{ date('Y') }} NailPro SaaS. Built with Laravel & Tailwind CSS.</p>
        </footer>
    </body>
</html>