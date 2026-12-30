<x-layouts.guest title="Session Terminated">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-8 text-center">
            <h1 class="text-xl font-bold text-red-700">External Session Ended</h1>
            <p class="mt-3 text-sm text-slate-600">
                {{ session('status') ?? 'Your external Zero-Trust session has expired or was revoked.' }}
            </p>
            <p class="mt-2 text-xs text-slate-500">
                Please request a new single-use signed magic link from Unit INTRA or your Company HR administrator.
            </p>
            <a href="{{ route('visitor') }}" class="mt-6 inline-flex rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-4 py-2">
                Back to Visitor Portal
            </a>
        </div>
    </div>
</x-layouts.guest>
