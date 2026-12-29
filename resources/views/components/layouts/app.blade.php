<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Student Portal' }} — INTRALink</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="min-h-screen flex flex-col">
        <header class="bg-white border-b border-slate-200 sticky top-0 z-30">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
                <a href="{{ route('student.dashboard') }}" class="flex items-center gap-2.5 shrink-0">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-700 text-white font-bold text-xs">
                        {{ config('intralink.university_short_code') }}
                    </span>
                    <span class="font-bold text-slate-900">INTRALink <span class="text-xs font-normal text-slate-500">Student</span></span>
                </a>

                <nav class="hidden md:flex items-center gap-0.5 text-xs lg:text-sm font-medium whitespace-nowrap">
                    @foreach([
                        ['student.dashboard', 'Dashboard'],
                        ['student.briefings', 'Briefings'],
                        ['student.companies', 'Companies'],
                        ['student.recommendations', 'Fit Score'],
                        ['student.applications', 'Applications'],
                        ['student.report-duty', 'Report Duty'],
                        ['student.logbook', 'Logbook'],
                        ['student.monthly-summary', 'Summary'],
                        ['student.industrial-report', 'Report'],
                        ['student.presentation', 'Results'],
                        ['student.appeals', 'Appeals'],
                        ['student.policy-assistant', 'Policy AI'],
                    ] as [$routeName, $label])
                        <a href="{{ route($routeName) }}"
                           class="px-2 py-1.5 rounded-lg transition {{ request()->routeIs($routeName) ? 'bg-emerald-50 text-emerald-800' : 'text-slate-600 hover:bg-slate-100' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-xs text-slate-600 font-medium">{{ auth('web')->user()?->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            Sign Out
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-7xl mx-auto w-full px-4 sm:px-6 py-8">
            {{ $slot }}
        </main>
        @if(!request()->routeIs('student.policy-assistant'))
            <livewire:student.policy-chatbot-widget />
        @endif
    </div>
    @livewireScripts
</body>
</html>
