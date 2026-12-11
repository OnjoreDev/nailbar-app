<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Admin Reports' }} - {{ config('app.name', 'NailBar') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 text-gray-900 antialiased">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <aside class="w-64 bg-white border-r border-gray-200 flex-shrink-0 hidden md:flex flex-col justify-between">
            <div>
                <div class="h-16 flex items-center px-6 border-b border-gray-100">
                    <span class="font-bold text-lg text-pink-600">NailBar Admin</span>
                </div>

                <nav class="p-4 space-y-1.5 text-sm font-medium">
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-pink-50 text-pink-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                        <span>📊</span>
                        <span>Overview &amp; Graphs</span>
                    </a>

                    <a href="{{ route('admin.reports') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.reports') ? 'bg-pink-50 text-pink-700 font-semibold' : 'text-gray-600 hover:bg-gray-50' }}">
                        <span>📑</span>
                        <span>All Reports</span>
                    </a>
                </nav>
            </div>

            <div class="p-4 border-t border-gray-100 text-xs text-gray-500">
                <p class="font-semibold text-gray-700 truncate">{{ auth()->user()->name }}</p>
                <p class="truncate">{{ auth()->user()->email }}</p>
                <form method="POST" action="{{ route('logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-red-600 hover:underline font-medium">Log Out</button>
                </form>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-gray-200 px-6 flex items-center justify-between">
                <h1 class="font-bold text-lg text-gray-900">{{ $header ?? 'Admin Analytics' }}</h1>
                <div class="flex items-center gap-4 text-sm md:hidden">
                    <a href="{{ route('admin.dashboard') }}" class="text-pink-600 font-semibold">Graphs</a>
                    <a href="{{ route('admin.reports') }}" class="text-gray-700 font-semibold">Reports</a>
                </div>
            </header>

            <main class="p-6 max-w-7xl w-full mx-auto space-y-6">
                {{ $slot }}
            </main>
        </div>
    </div>

    @stack('scripts')
</body>
</html>