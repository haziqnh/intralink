<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">E-Logbook &amp; AI Copilot</h1>
            <p class="text-sm text-slate-600">Entries in an <code>ACKNOWLEDGED_LOCKED</code> month are permanently immutable. AI Copilot never auto-saves.</p>
        </div>
        <a href="{{ route('student.monthly-summary') }}" class="rounded-lg border border-indigo-300 bg-indigo-50 text-indigo-800 px-3.5 py-2 text-xs font-semibold hover:bg-indigo-100">
            Monthly Summary &amp; AI Generator →
        </a>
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
            {{-- AI Logbook Copilot Panel --}}
            <div class="bg-indigo-50/70 rounded-xl border border-indigo-200 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-indigo-950 text-sm">AI Logbook Copilot (Local Ollama · Human-in-the-Loop)</h2>
                        <p class="text-xs text-indigo-700">Paste rough bullet points. PII (NRIC, emails, phone numbers) is scrubbed automatically before prompting.</p>
                    </div>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-white text-indigo-700 border border-indigo-200">
                        {{ config('ai.providers.ollama.models.text.default') }}
                    </span>
                </div>
                <textarea wire:model="roughNotes" rows="3" placeholder="- fixed login bug&#10;- wrote Pest unit tests for order API&#10;- met supervisor about sprint 2"
                          class="w-full rounded-lg border border-indigo-200 bg-white px-3 py-2 text-sm"></textarea>
                <div class="flex flex-wrap items-center gap-3">
                    <input wire:model="keywords" placeholder="Optional keywords (e.g. Laravel, REST API)" class="flex-1 min-w-[200px] rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs">
                    <button wire:click="refineWithCopilot" wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white text-xs font-semibold px-4 py-2 transition disabled:opacity-60">
                        <span wire:loading.remove wire:target="refineWithCopilot">Refine with AI Copilot</span>
                        <span wire:loading wire:target="refineWithCopilot">Refining locally…</span>
                    </button>
                </div>
            </div>

            {{-- Side-by-Side Comparison Preview (Original Rough Notes vs AI-Refined Draft) --}}
            @if($showCopilotPreview)
                <div class="bg-white rounded-2xl border-2 border-indigo-300 shadow-sm p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="font-bold text-slate-900">Side-by-Side Copilot Preview ({{ $aiProviderUsed }} · {{ $aiModelUsed }})</h3>
                        <span class="text-xs text-amber-700 font-semibold">Not saved yet — review carefully!</span>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 text-sm">
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                            <div class="text-xs font-bold uppercase text-slate-500 mb-2">Original Rough Notes (Read-Only)</div>
                            <pre class="whitespace-pre-wrap font-sans text-xs text-slate-700">{{ $roughNotes }}</pre>
                        </div>
                        <div class="rounded-xl bg-indigo-50/40 border border-indigo-200 p-4 space-y-2.5">
                            <div class="text-xs font-bold uppercase text-indigo-700">AI-Refined Draft (Editable)</div>
                            <input wire:model="aiTitle" class="w-full rounded border border-indigo-200 bg-white px-2.5 py-1.5 text-xs" placeholder="Suggested Title">
                            <textarea wire:model="aiTaskDescription" rows="2" class="w-full rounded border border-indigo-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                            <textarea wire:model="aiActivitiesProduced" rows="2" class="w-full rounded border border-indigo-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                            <textarea wire:model="aiCommentsConclusion" rows="2" class="w-full rounded border border-indigo-200 bg-white px-2.5 py-1.5 text-xs"></textarea>
                            @if($aiCoachingTip)
                                <div class="text-[11px] text-indigo-800 bg-white rounded border border-indigo-100 p-2"><strong>Coaching Tip:</strong> {{ $aiCoachingTip }}</div>
                            @endif
                        </div>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button wire:click="discardCopilotDraft" class="rounded-lg border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700">Discard</button>
                        <button wire:click="acceptCopilotDraft(true)" class="rounded-lg bg-amber-600 hover:bg-amber-700 text-white px-3.5 py-2 text-xs font-semibold">Edit &amp; Accept</button>
                        <button wire:click="acceptCopilotDraft(false)" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-3.5 py-2 text-xs font-semibold">Accept Draft</button>
                    </div>
                </div>
            @endif

            {{-- Main Manual Entry Form --}}
            <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-slate-900">Daily Entry — Month-{{ $selectedMonth->month_number }}</h2>
                    <span class="text-xs text-slate-500">{{ $selectedMonth->start_date->format('d M Y') }} – {{ $selectedMonth->end_date->format('d M Y') }}</span>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <input wire:model="entry_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="title" placeholder="Entry Title *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <textarea wire:model="task_description" placeholder="Descriptions of Jobs/Tasks/Project *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                    <textarea wire:model="activities_produced" placeholder="Activities/Work Produced *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                    <textarea wire:model="comments_conclusion" placeholder="Comments/Conclusion *" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2"></textarea>
                </div>
                <div class="flex items-center gap-3">
                    <button wire:click="save" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                        Save Daily Entry
                    </button>
                    @if($aiAssisted)
                        <span class="rounded-full bg-indigo-100 text-indigo-800 px-2.5 py-0.5 text-[11px] font-semibold">AI-Assisted Draft Loaded (Unsaved)</span>
                    @endif
                </div>
            </div>
        @elseif($selectedMonth)
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <strong>Month-{{ $selectedMonth->month_number }} is ACKNOWLEDGED &amp; LOCKED.</strong> Daily entries cannot be edited or deleted.
            </div>
        @endif

        <div class="space-y-3">
            @forelse($entries as $entry)
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="font-bold text-slate-900">{{ $entry->entry_date->format('d M Y') }} — {{ $entry->title }}</div>
                        <div class="flex gap-1.5">
                            @if($entry->ai_assisted)
                                <span class="rounded-full bg-indigo-100 text-indigo-800 px-2.5 py-0.5 text-[10px] font-semibold">AI-ASSISTED</span>
                            @endif
                            @if($entry->is_locked)
                                <span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-[10px] font-semibold">LOCKED</span>
                            @endif
                        </div>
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
