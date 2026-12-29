<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Smart Internship Recommender &amp; Fit Score</h1>
            <p class="text-sm text-slate-600">
                Explainable 6-factor match for <strong>{{ $student->programme->name }}</strong> (CGPA {{ number_format((float) $student->cgpa, 2) }}).
                Weights: Programme {{ $weights['programme'] }}% · Skills {{ $weights['skills_exact'] }}% · CGPA {{ $weights['cgpa'] }}% · Semantic {{ $weights['semantic'] }}% · Alumni {{ $weights['alumni'] }}% · Location {{ $weights['location_mode'] }}%.
            </p>
        </div>
        @if($hasDegraded)
            <span class="rounded-full bg-amber-100 border border-amber-200 text-amber-800 px-3 py-1 text-xs font-semibold">
                Deterministic Mode (AI offline)
            </span>
        @else
            <span class="rounded-full bg-indigo-100 border border-indigo-200 text-indigo-800 px-3 py-1 text-xs font-semibold">
                Hybrid AI + Deterministic ({{ $totalCount }} matches · {{ $fallbackCount }} fallback)
            </span>
        @endif
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-wrap items-center gap-3">
        <input wire:model.live.debounce.250ms="search" type="search" placeholder="Search company, role, or city..."
               class="flex-1 min-w-[200px] rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
        <select wire:model.live="filterType" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm">
            <option value="ALL">All Matches ({{ $totalCount }})</option>
            <option value="OPENING">Active Openings Only</option>
            <option value="COMPANY_FALLBACK">Company Profile Fallback ({{ $fallbackCount }})</option>
        </select>
        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
            <input wire:model.live="eligibleOnly" type="checkbox" class="rounded border-slate-300">
            Eligible Only
        </label>
    </div>

    <div class="grid grid-cols-1 gap-4">
        @forelse($items as $item)
            @php
                $cardKey = $item['target_type'].':'.$item['target_id'];
                $score = (float) $item['fit_score'];
                $scoreColor = $score >= 75 ? 'text-emerald-700 bg-emerald-50 border-emerald-200' : ($score >= 55 ? 'text-indigo-700 bg-indigo-50 border-indigo-200' : 'text-amber-700 bg-amber-50 border-amber-200');
                $eligible = !empty($item['hard_constraints']['eligible']);
                $warnings = $item['hard_constraints']['warnings'] ?? [];
                $subs = $item['sub_scores'];
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-1 flex-1 min-w-[240px]">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold text-slate-900">{{ $item['title'] }}</h2>
                            @if($item['target_type'] === 'COMPANY_FALLBACK')
                                <span class="rounded-full bg-sky-100 text-sky-800 border border-sky-200 px-2.5 py-0.5 text-[10px] font-semibold">
                                    Company Profile Match (General Application)
                                </span>
                            @endif
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $eligible ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $eligible ? 'Eligible' : 'Warning' }}
                            </span>
                        </div>
                        <div class="text-sm font-medium text-slate-700">
                            {{ $item['company_name'] }} · {{ $item['city'] }}, {{ $item['state'] }} ({{ $item['work_mode'] }})
                        </div>
                        <div class="text-xs text-slate-500">
                            Min CGPA: {{ number_format((float) $item['min_cgpa'], 2) }}
                            @if($item['allowance_myr'] !== null) · Allowance: RM {{ number_format((float) $item['allowance_myr'], 2) }}/mo @endif
                            @if($item['quota_remaining'] !== null) · Quota left: {{ $item['quota_remaining'] }} @endif
                        </div>
                    </div>

                    <div class="shrink-0 rounded-xl border px-4 py-2 text-center min-w-[92px] {{ $scoreColor }}">
                        <div class="text-2xl font-extrabold leading-none">{{ number_format($score, 1) }}%</div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide mt-1">Fit Score</div>
                    </div>
                </div>

                @if($warnings !== [])
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($warnings as $warn)
                            <span class="rounded-md bg-amber-50 border border-amber-200 text-amber-900 px-2.5 py-1 text-xs font-medium">
                                ⚠ {{ $warn }}
                            </span>
                        @endforeach
                    </div>
                @endif

                {{-- Per-Factor Sub-Score Progress Bars --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-1">
                    @foreach([
                        ['programme', 'Programme', $weights['programme']],
                        ['skills_exact', 'Skills', $weights['skills_exact']],
                        ['cgpa', 'CGPA', $weights['cgpa']],
                        ['semantic', 'Semantic AI', $weights['semantic']],
                        ['alumni', 'Alumni', $weights['alumni']],
                        ['location_mode', 'Location', $weights['location_mode']],
                    ] as [$key, $label, $w])
                        @php $val = $subs[$key] ?? null; @endphp
                        <div>
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="text-slate-600 font-medium">{{ $label }} <span class="text-slate-400">({{ $w }}%)</span></span>
                                <span class="font-bold text-slate-800">{{ $val !== null ? round((float) $val).'%' : 'N/A' }}</span>
                            </div>
                            <div class="h-1.5 bg-slate-100 rounded-full overflow-hidden">
                                @if($val !== null)
                                    <div class="h-full rounded-full {{ $val >= 75 ? 'bg-emerald-500' : ($val >= 50 ? 'bg-indigo-500' : 'bg-amber-500') }}" style="width: {{ min(100, max(0, (float) $val)) }}%"></div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    <button wire:click="toggleBreakdown('{{ $cardKey }}')" class="text-xs font-semibold text-indigo-700 hover:underline">
                        {{ $expandedKey === $cardKey ? 'Hide Explanations ▲' : 'Why this score? ▼' }}
                    </button>
                    <a href="{{ route('student.applications') }}" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3.5 py-1.5">
                        Apply via Portal →
                    </a>
                </div>

                @if($expandedKey === $cardKey)
                    <ul class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5 text-xs text-slate-700 list-disc list-inside">
                        @foreach($item['explanations'] as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No internship matches found for the current filters.</div>
        @endforelse
    </div>
</div>
