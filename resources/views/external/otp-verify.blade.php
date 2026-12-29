<x-layouts.guest title="Verify Email OTP">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-8">
            <span class="inline-flex rounded-full bg-amber-100 text-amber-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Zero-Trust MFA Step 2 of 2
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Enter 6-Digit Verification Code</h1>
            <p class="mt-2 text-sm text-slate-600">
                A one-time code was dispatched to your verified corporate email (local demo:
                <strong>Mailpit</strong> at <code>http://127.0.0.1:8025</code>).
                Expires {{ $challenge->expires_at->diffForHumans() }}.
            </p>

            @if($errors->any())
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('external.otp.verify', $challenge->uuid) }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="code" class="block text-sm font-medium text-slate-700 mb-1">6-Digit OTP Code</label>
                    <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                           required autofocus placeholder="000000"
                           class="w-full text-center tracking-[0.5em] font-mono text-2xl rounded-lg border border-slate-300 px-3 py-3 focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                </div>
                <button type="submit" class="w-full rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm py-2.5 transition">
                    Verify &amp; Start Device-Bound Session
                </button>
            </form>
            <p class="mt-4 text-xs text-slate-500 text-center">
                Attempts remaining: {{ max(0, $challenge->max_attempts - $challenge->attempts) }} / {{ $challenge->max_attempts }}
            </p>
            <p class="mt-2 text-xs text-slate-500 text-center">
                Link or OTP expired? <a href="{{ route('visitor') }}" class="text-amber-700 font-medium hover:underline">Request a new magic link</a>.
            </p>
        </div>
    </div>
</x-layouts.guest>
