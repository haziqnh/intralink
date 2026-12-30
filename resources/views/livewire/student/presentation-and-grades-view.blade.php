<div class="space-y-6 max-w-3xl">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Presentation Schedule &amp; Results</h1>
        <p class="text-sm text-slate-600">Read-only view. Company Supervisor scores and qualitative remarks remain confidential until final grading (<code>GRADED</code>).</p>
    </div>

    @if(!$placement)
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No active placement yet.</div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-2 text-sm">
            <h2 class="font-bold text-slate-900">Presentation Schedule</h2>
            @if($placement->presentation)
                <div><strong>Date &amp; Time:</strong> {{ $placement->presentation->scheduled_at->format('d M Y, H:i') }}</div>
                <div><strong>Venue / Link:</strong> {{ $placement->presentation->venue_or_link }}</div>
                <div><strong>Status:</strong> {{ $placement->presentation->status->value }}</div>
                @if($placement->presentation->notes)
                    <div class="text-xs text-slate-600 mt-2"><strong>Notes:</strong> {{ $placement->presentation->notes }}</div>
                @endif
            @else
                <p class="text-slate-500 text-xs">Not yet scheduled by your University Supervisor [USV].</p>
            @endif
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-3 text-sm">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-slate-900">Evaluation Status &amp; Final Result</h2>
                <span class="rounded-full bg-indigo-100 text-indigo-800 px-3 py-0.5 text-xs font-semibold">{{ $placement->status->value }}</span>
            </div>

            @foreach($placement->evaluations as $eval)
                <div class="rounded-lg border border-slate-200 p-3 text-xs">
                    <div class="flex justify-between">
                        <span class="font-bold">{{ $eval->eval_type->value }}</span>
                        <span>{{ $eval->status->isLocked() ? 'Submitted' : 'Pending' }}</span>
                    </div>
                    @if($isGraded)
                        <div class="mt-1 text-slate-700">Score: <strong>{{ $eval->total_score }}%</strong></div>
                        @if($eval->supervisor_remark)
                            <div class="mt-1 text-slate-600">Remark: {{ $eval->supervisor_remark }}</div>
                        @endif
                    @else
                        <div class="mt-1 text-slate-400 italic">Scores &amp; remarks hidden until placement is GRADED.</div>
                    @endif
                </div>
            @endforeach

            @if($isGraded)
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 flex items-center justify-between">
                    <span class="font-bold text-emerald-900">Final Weighted Mark &amp; Grade</span>
                    <span class="text-2xl font-extrabold text-emerald-800">{{ $placement->final_mark }}% ({{ $placement->final_grade }})</span>
                </div>
            @endif
        </div>
    @endif
</div>
