<x-layouts.guest title="Student Sign In">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-8">
            <span class="inline-flex rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Student Portal [S]
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Sign in to INTRALink</h1>
            <p class="mt-1 text-sm text-slate-500">Use your {{ config('intralink.university_short_code') }} student email and password.</p>

            @if(session('status'))
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('student.login.store') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Student Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="password">Password</label>
                    <input id="password" name="password" type="password" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
                <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300">
                    Remember me on this device
                </label>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm py-2.5 transition">
                    Sign In
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
