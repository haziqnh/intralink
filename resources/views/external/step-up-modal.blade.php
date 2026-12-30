<x-layouts.guest title="Step-Up OTP Verification">
    <div class="max-w-md mx-auto px-4 py-12 w-full">
        <div class="bg-white rounded-2xl border border-indigo-200 shadow-sm p-8">
            <span class="inline-flex rounded-full bg-indigo-100 text-indigo-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                High-Stakes Action Re-Authentication
            </span>
            <h1 class="text-xl font-bold text-slate-900">Step-Up OTP Required</h1>
            <p class="mt-2 text-sm text-slate-600">
                Enter the fresh 6-digit code sent to your corporate email (Mailpit) to authorize
                <strong>{{ $purpose->value }}</strong>. Window valid for 5 minutes.
            </p>

            @if(!empty($pendingSummary))
            <div class="mt-4 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-xs text-indigo-900">
                <strong>Pending action:</strong> {{ $pendingSummary }}<br>
            </div>
            @endif

            @if($errors->any())
            <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                {{ $errors->first() }}
            </div>
            @endif

            <form method="POST" action="{{ route('external.step-up.verify', $challenge->uuid) }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
                <input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                    required autofocus placeholder="000000"
                    class="w-full text-center tracking-[0.5em] font-mono text-2xl rounded-lg border border-slate-300 px-3 py-3 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                <button type="submit" class="w-full rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white font-semibold text-sm py-2.5 transition">
                    Confirm Step-Up Verification
                </button>
            </form>
            <a href="{{ $returnTo }}" class="mt-4 block text-center text-xs text-slate-500 hover:text-slate-700">Cancel and return</a>
        </div>
    </div>
</x-layouts.guest>