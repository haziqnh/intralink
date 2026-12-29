<x-layouts.app :title="$title">
    <div class="max-w-2xl mx-auto bg-white border border-slate-200 rounded-2xl p-8 shadow-sm">
        <span class="inline-flex rounded-full bg-indigo-100 text-indigo-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
            Scheduled for {{ $phase }}
        </span>
        <h1 class="text-2xl font-bold text-slate-900">{{ $title }}</h1>
        <p class="mt-3 text-sm text-slate-600 leading-relaxed">{{ $description }}</p>
        <a href="{{ route('student.dashboard') }}" class="mt-6 inline-flex items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
            ← Back to Dashboard
        </a>
    </div>
</x-layouts.app>
