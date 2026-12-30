<x-layouts.guest title="Set Student Password">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm p-8">
            <span class="inline-flex rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Student Account Activation
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Set Your Password</h1>
            <p class="mt-1 text-sm text-slate-500">
                Choose a secure password (minimum 8 characters) to activate your {{ config('intralink.university_short_code') }} INTRALink student account.
            </p>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('student.password.setup.store') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="email">Student Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="password">New Password</label>
                    <input id="password" name="password" type="password" required minlength="8" autofocus
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="password_confirmation">Confirm Password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                </div>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm py-2.5 transition">
                    Save Password &amp; Activate Account
                </button>
            </form>
        </div>
    </div>
</x-layouts.guest>
