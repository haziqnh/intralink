<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">E-Logbook (4-Week Rolling Cycles)</h1>
        <p class="text-sm text-slate-600">Entries in an <code>ACKNOWLEDGED_LOCKED</code> month are permanently immutable.</p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif

    @if(!$placement)
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-600">No active INTRA placement yet.</div>
    @else
        <div class="flex flex-wrap gap-2">
            @foreach($months as $month)
                <button wire:click="$set('selectedMonthId', {{ $month->id }})"
                        class="rounded-lg border px-3 py-2 text-xs font-semibold transition {{ $selectedMonth?->id === $month->id ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                    Month-{{ $month->month_number }} ({{ $month->status->value }})
                </button>
            @endforeach
        </div>

        @if($selectedMonth && !$selectedMonth->isLocked())
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">Add Daily Entry — Month-{{ $selectedMonth->month_number }}</h2>
                    <span class="text-xs text-slate-500">{{ $selectedMonth->start_date->format('d M Y') }} – {{ $selectedMonth->end_date->format('d M Y') }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <input wire:model="entry_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="title" placeholder="Entry Title *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <textarea wire:model="task_description" placeholder="Descriptions of Jobs/Tasks/Project *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                    <textarea wire:model="activities_produced" placeholder="Activities/Work Produced *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                    <textarea wire:model="comments_conclusion" placeholder="Comments/Conclusion *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                </div>
                <button wire:click="save" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                    Save Daily Entry
                </button>
                <span class="ml-3 text-xs text-slate-500">AI Copilot side-by-side drafting activates in Phase 3.</span>
            </div>
        @elseif($selectedMonth)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Month-{{ $selectedMonth->month_number }} is ACKNOWLEDGED &amp; LOCKED.</strong> Daily entries cannot be edited or deleted.
            </div>
        @endif

        <div class="space-y-3">
            @forelse($entries as $entry)
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-slate-900">{{ $entry->entry_date->format('d M Y') }} — {{ $entry->title }}</div>
                        @if($entry->is_locked)
                            <span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-[10px] font-semibold">LOCKED</span>
                        @endif
                    </div>
                    <p class="mt-2 text-xs text-slate-600"><strong>Tasks:</strong> {{ $entry->task_description }}</p>
                    <p class="mt-1 text-xs text-slate-600"><strong>Output:</strong> {{ $entry->activities_produced }}</p>
                    <p class="mt-1 text-xs text-slate-600"><strong>Conclusion:</strong> {{ $entry->comments_conclusion }}</p>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No entries logged for this month yet.</div>
            @endforelse
        </div>
    @endif
</div>
