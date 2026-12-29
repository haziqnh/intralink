<x-layouts.guest title="External Visitor Access">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-12 w-full">
        <div class="bg-white rounded-2xl border border-amber-200 shadow-sm p-8">
            <span class="inline-flex items-center rounded-full bg-amber-100 text-amber-800 px-3 py-1 text-xs font-semibold uppercase mb-3">
                Zero-Trust External Portal · [CHR] &amp; [CSV]
            </span>
            <h1 class="text-2xl font-bold text-slate-900">Passwordless Access Only</h1>
            <p class="mt-2 text-sm text-slate-600">
                For security and PDPA compliance, {{ $universityName }} never issues static passwords or
                plaintext credential emails to Company HR (<code>[CHR]</code>) or Company Supervisors (<code>[CSV]</code>).
            </p>

            @if(session('status'))
                <div class="mt-5 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    {{ session('status') }}
                </div>
            @endif

            <ol class="mt-6 space-y-3 text-sm text-slate-700 list-decimal list-inside">
                <li>Ensure your corporate contact email has been verified by <strong>{{ $unitName }}</strong>.</li>
                <li>Open the expiring <strong>15-minute signed magic link</strong> sent to your corporate inbox (local demo: Mailpit at <code>http://127.0.0.1:8025</code>).</li>
                <li>Verify the <strong>6-digit Email OTP</strong> challenge to start a device-bound 30-minute session.</li>
            </ol>

            <div class="mt-6 rounded-lg bg-slate-50 border border-slate-200 p-4 text-xs text-slate-600">
                <strong>Phase 1 Status:</strong> Isolated external Filament panels (<code>/hr</code> &amp; <code>/supervisor</code>) and the
                <code>external</code> auth guard are provisioned and strictly locked. Live signed magic-link + Mailpit OTP
                authentication activates in <strong>Phase 2</strong>.
            </div>

            <div class="mt-6 flex gap-3">
                <a href="{{ route('home') }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    ← Back to Portal Home
                </a>
            </div>
        </div>
    </div>
</x-layouts.guest>
