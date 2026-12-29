<x-layouts.guest title="External Visitor Access">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-12 w-full">
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-8">
            <span class="inline-flex items-center rounded-full bg-amber-100 text-amber-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Zero-Trust External Portal · [CHR] &amp; [CSV]
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Passwordless Access Only</h1>
            <p class="mt-2 text-sm text-slate-600">
                For security, {{ $universityName }} never issues static passwords or
                plaintext credential emails to Company HR (<code>[CHR]</code>) or Company Supervisors (<code>[CSV]</code>).
            </p>

            @if(session('status'))
                <div class="mt-5 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50/50 p-5">
                <h2 class="text-sm font-bold text-slate-900">Link or OTP Expired? Request a New Access Link</h2>
                <p class="mt-1 text-xs text-slate-600">
                    Enter the corporate email address linked to your INTRALink account. If active, we will send a fresh
                    <strong>15-minute signed magic link</strong> (clicking it will send your 6-digit Email OTP).
                </p>
                <form method="POST" action="{{ route('visitor.request-link') }}" class="mt-4 flex flex-col sm:flex-row gap-3">
                    @csrf
                    <input
                        name="email"
                        type="email"
                        required
                        value="{{ old('email') }}"
                        placeholder="you@company.com"
                        class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-200">
                    <button type="submit" class="rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold px-4 py-2 whitespace-nowrap transition">
                        Send New Magic Link
                    </button>
                </form>
            </div>

            <ol class="mt-6 space-y-2.5 text-sm text-slate-700 list-decimal list-inside">
                <li>Enter your registered corporate email above or click the link from an application email.</li>
                <li>Open the expiring <strong>15-minute signed magic link</strong> in your inbox (local demo: Mailpit at <code>http://127.0.0.1:8025</code>).</li>
                <li>Verify the <strong>6-digit Email OTP</strong> challenge to start a device-bound 30-minute session.</li>
            </ol>

            <div class="mt-6 flex gap-3">
                <a href="{{ route('home') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    ← Back to Portal Home
                </a>
            </div>
        </div>
    </div>
</x-layouts.guest>
