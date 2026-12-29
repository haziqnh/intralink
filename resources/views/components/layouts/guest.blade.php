<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'INTRALink' }} — {{ config('intralink.university_short_code') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-slate-200">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-3">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-900 text-white font-bold text-sm">
                        {{ config('intralink.university_short_code') }}
                    </span>
                    <div>
                        <div class="font-bold text-slate-900 leading-tight">INTRALink</div>
                        <div class="text-xs text-slate-500">{{ config('intralink.university_name') }}</div>
                    </div>
                </a>
                <a href="{{ route('home') }}" class="text-sm text-slate-600 hover:text-indigo-700 font-medium">Home</a>
            </div>
        </header>

        <main class="flex-1 flex flex-col justify-center">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500">
            {{ config('intralink.university_name') }} ({{ config('intralink.university_short_code') }}) · {{ config('intralink.unit_name') }} · Local Academic Demonstration
        </footer>
    </div>
</body>
</html>
