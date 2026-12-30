<div class="space-y-6 max-w-4xl">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Monthly Logbook Analysis &amp; AI Summary</h1>
            <p class="text-sm text-slate-600">Grounded strictly in that month's saved daily entries. Review and edit before submitting to your Company Supervisor.</p>
        </div>
        <a href="{{ route('student.logbook') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">← Back to Daily Logbook</a>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif
    @if($limitedEntriesWarning)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800">
            Heads up: fewer than 3 daily entries exist for this month — consider adding more entries before submitting.
        </div>
    @endif

    @if(!$placement)
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-600">No active INTRA placement yet.</div>
    @else
        <div class="flex flex-wrap gap-2">
            @foreach($months as $month)
                <button wire:click="selectMonth({{ $month->id }})"
                        class="rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $selectedMonth?->id === $month->id ? 'bg-indigo-700 text-white border-indigo-700' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Month-{{ $month->month_number }} · {{ $month->entries_count }} entries ({{ $month->status->value }})
                </button>
            @endforeach
        </div>

        @if($selectedMonth)
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-bold text-slate-900">
                        Month-{{ $selectedMonth->month_number }} ({{ $selectedMonth->start_date->format('d M Y') }} – {{ $selectedMonth->end_date->format('d M Y') }})
                    </div>
                    @if(!$selectedMonth->isLocked())
                        <button wire:click="generateSummary" wire:loading.attr="disabled"
                                class="rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold px-4 py-2 transition disabled:opacity-60">
                            <span wire:loading.remove wire:target="generateSummary">Generate AI Monthly Summary</span>
                            <span wire:loading wire:target="generateSummary">Summarizing entries…</span>
                        </button>
                    @endif
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Summary Title</label>
                        <input wire:model="title" @disabled($selectedMonth->isLocked()) class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-700 mb-1">Student Remarks (Mandatory Review Before Submit)</label>
                        <textarea wire:model="student_remarks" @disabled($selectedMonth->isLocked()) rows="6" class="w-full rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-100"></textarea>
                    </div>
                </div>

                @if($groundedDates !== [])
                    <div class="text-xs text-slate-500">
                        <strong>Grounded Entry Dates Verified:</strong> {{ implode(', ', $groundedDates) }}
                    </div>
                @endif

                @if(!$selectedMonth->isLocked() && $selectedMonth->status->value !== 'PENDING_REVIEW')
                    <button wire:click="submitToSupervisor" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                        Submit to Company Supervisor
                    </button>
                @elseif($selectedMonth->isLocked())
                    <div class="rounded-lg bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                        <strong>ACKNOWLEDGED &amp; LOCKED:</strong> {{ $selectedMonth->csv_remarks }}
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
