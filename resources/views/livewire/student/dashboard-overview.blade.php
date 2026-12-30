<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Student Dashboard</h1>
            <p class="text-sm text-slate-600">
                {{ $student->student_id_no }} · {{ $student->programme->name }} ({{ $student->programme->code }}) · {{ $student->semester->name }}
            </p>
        </div>
        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $eligible ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
            {{ $eligible ? 'ELIGIBLE TO APPLY' : 'ELIGIBILITY GATE BLOCKED' }}
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Current CGPA</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ number_format((float) $student->cgpa, 2) }}</div>
            <div class="mt-1 text-xs text-slate-500">Min required: {{ number_format((float) ($student->programme->min_cgpa_override ?? $student->semester->min_cgpa), 2) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Briefing Session</div>
            <div class="mt-1 text-2xl font-bold {{ $student->briefing_attended ? 'text-emerald-700' : 'text-amber-600' }}">
                {{ $student->briefing_attended ? 'ATTEND' : 'PENDING' }}
            </div>
            <a href="{{ route('student.briefings') }}" class="mt-1 inline-block text-xs text-emerald-700 hover:underline">Manage briefing →</a>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Active Applications</div>
            <div class="mt-1 text-2xl font-bold text-slate-900">{{ $activeApps }} / {{ $student->semester->max_active_applications }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $offeredApps }} offer(s) awaiting response</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <div class="text-xs font-medium text-slate-500">Placement Status</div>
            <div class="mt-1 text-lg font-bold text-slate-900">{{ $placement?->status->value ?? 'NOT PLACED' }}</div>
            <div class="mt-1 text-xs text-slate-500 truncate">{{ $placement?->company->name ?? 'Apply to verified companies' }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900">Profile Summary</h2>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">NRIC</dt><dd class="font-mono">{{ $student->nric }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Institute</dt><dd>{{ $student->programme->institute->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Duration</dt><dd>{{ $student->programme->default_duration_weeks }} weeks</dd></div>
                <div class="flex justify-between"><dt class="text-slate-500">Manual Override</dt><dd>{{ $student->eligibility_override ? 'YES' : 'No' }}</dd></div>
            </dl>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900">Quick Actions</h2>
            <div class="mt-3 grid grid-cols-2 gap-2.5 text-sm">
                <a href="{{ route('student.companies') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Browse / Request Company</a>
                <a href="{{ route('student.applications') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Applications &amp; Cover Letter</a>
                <a href="{{ route('student.report-duty') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Report Duty Form</a>
                <a href="{{ route('student.logbook') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">E-Logbook (4-Week Cycles)</a>
                <a href="{{ route('student.monthly-summary') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Monthly Summary (AI)</a>
                <a href="{{ route('student.industrial-report') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Industrial Report (PDF)</a>
                <a href="{{ route('student.presentation') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Presentation &amp; Results</a>
                <a href="{{ route('student.appeals') }}" class="rounded-lg border border-slate-200 p-3 hover:bg-slate-50 font-medium text-slate-700">Appeals &amp; Requests</a>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-3">
        <div>
            <h2 class="font-bold text-slate-900">Career Interests</h2>
            <p class="text-xs text-slate-500">Describe the roles, domains, or technologies you are interested in. Used by the Smart Internship Recommender.</p>
        </div>

        @if($profileFlash)
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">{{ $profileFlash }}</div>
        @endif
        @error('careerInterests')
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">{{ $message }}</div>
        @enderror

        <textarea wire:model="careerInterests" rows="3" maxlength="1000"
                  placeholder="e.g., Backend web development with Laravel, cloud infrastructure, cybersecurity auditing..."
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"></textarea>

        <div class="flex justify-end">
            <button wire:click="saveCareerInterests" type="button"
                    class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                Save Career Interests
            </button>
        </div>
    </div>
</div>
