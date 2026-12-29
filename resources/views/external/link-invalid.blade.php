<x-layouts.guest title="Access Link Invalid">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-red-200 shadow-sm p-8 text-center">
            <h1 class="text-xl font-bold text-red-700">Access Link Unavailable</h1>
            <p class="mt-3 text-sm text-slate-600">
                {{ session('status') ?? 'This signed magic link is invalid, expired, already used, or has been revoked.' }}
            </p>
            <p class="mt-2 text-xs text-slate-500">
                You can request a fresh 15-minute login link anytime by entering your linked email on the Visitor Portal.
            </p>
            <a href="{{ route('visitor') }}" class="mt-6 inline-flex rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-4 py-2">
                Request New Magic Link
            </a>
        </div>
    </div>
</x-layouts.guest>
