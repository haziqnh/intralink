<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Briefing Sessions</h1>
        <p class="text-sm text-slate-600">Click <strong>Time In</strong> to confirm attendance (recorded as <code>ATTEND</code>) and unlock your application eligibility gate.</p>
    </div>

    @if($message)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $message }}</div>
    @endif

    <div class="grid gap-4">
        @forelse($sessions as $session)
            @php $attended = in_array($session->id, $attendedIds, true); @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="font-bold text-slate-900">{{ $session->event_name }}</div>
                    <div class="text-xs text-slate-500 mt-1">
                        {{ $session->scheduled_at->format('d M Y, H:i') }} – {{ $session->end_at->format('H:i') }} ·
                        {{ $session->venue_or_link }} · Coordinator: {{ $session->coordinator_name }}
                    </div>
                </div>
                @if($attended)
                    <span class="rounded-full bg-emerald-100 text-emerald-800 px-3 py-1 text-xs font-semibold">ATTEND</span>
                @elseif($session->is_active)
                    <button wire:click="promptTimeIn({{ $session->id }})" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                        Time In
                    </button>
                @else
                    <span class="rounded-full bg-slate-100 text-slate-600 px-3 py-1 text-xs font-semibold">CLOSED</span>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No briefing sessions scheduled for this semester yet.</div>
        @endforelse
    </div>

    @if($confirmingSessionId)
        <div class="fixed inset-0 bg-slate-900/50 flex items-center justify-center p-4 z-50">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl">
                <h2 class="text-lg font-bold text-slate-900">Confirm Briefing Attendance</h2>
                <p class="mt-2 text-sm text-slate-600">Your attendance will be permanently recorded as <strong>ATTEND</strong> with timestamp and IP address.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button wire:click="$set('confirmingSessionId', null)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm text-slate-700">Cancel</button>
                    <button wire:click="confirmTimeIn" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">Confirm Time In</button>
                </div>
            </div>
        </div>
    @endif
</div>
