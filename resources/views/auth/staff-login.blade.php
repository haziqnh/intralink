<x-layouts.guest title="Staff Sign In">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-indigo-200 shadow-sm p-8">
            <span class="inline-flex rounded-full bg-indigo-100 text-indigo-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Staff Portal · [INTRA] &amp; [USV]
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Staff Sign In</h1>
            <p class="mt-1 text-sm text-slate-500">Redirects automatically to Unit INTRA (/admin) or University Supervisor (/usv).</p>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('staff.login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Staff Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="password">Password</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                </div>
                <button type="submit" class="w-full rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white font-semibold text-sm py-2.5 transition">
                    Sign In
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
