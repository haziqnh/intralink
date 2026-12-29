<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Applications &amp; Offers</h1>
        <p class="text-sm text-slate-600">
            Active limit: <strong>{{ $student->semester->max_active_applications }}</strong> · Accepting 1 offer automatically locks out all other active applications.
        </p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6">
        <h2 class="font-bold text-slate-900 mb-3">Submit New Application</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
            <select wire:model.live="selectedCompanyId" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Select Verified Company...</option>
                @foreach($companies as $company)
                    <option value="{{ $company->id }}">{{ $company->name }}</option>
                @endforeach
            </select>
            <select wire:model="selectedOpeningId" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">General Application (No specific opening)</option>
                @foreach($openings as $opening)
                    <option value="{{ $opening->id }}">{{ $opening->title }}</option>
                @endforeach
            </select>
            <select wire:model="selectedContactId" class="rounded-lg border border-slate-300 px-3 py-2">
                <option value="">Select Verified Contact...</option>
                @foreach($contacts as $contact)
                    <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->category->value }})</option>
                @endforeach
            </select>
        </div>
        <button wire:click="apply" class="mt-4 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
            Submit Application &amp; Generate Cover Letter PDF
        </button>
    </div>

    <div class="space-y-3">
        @forelse($applications as $app)
            <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="font-bold text-slate-900">{{ $app->company->name }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Ref: <code>{{ $app->reference_no }}</code> · {{ $app->opening?->title ?? 'General Company Application' }} · Contact: {{ $app->contact->name }}
                    </div>
                    @if($app->status->value === 'OFFERED')
                        <div class="text-xs text-emerald-700 mt-1">
                            Allowance: RM {{ number_format((float) $app->hr_allowance_amount, 2) }} / {{ $app->hr_allowance_frequency?->value }} ·
                            Deadline: {{ $app->student_response_deadline?->format('d M Y, H:i') }}
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $app->status->value === 'OFFERED' || $app->status->value === 'ACCEPTED_BY_STUDENT' ? 'bg-emerald-100 text-emerald-800' : ($app->status->value === 'LOCKED_OUT' ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-700') }}">
                        {{ $app->status->value }}
                    </span>
                    <a href="{{ route('applications.cover-letter', $app) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Cover Letter PDF
                    </a>
                    @if($app->status->value === 'OFFERED')
                        <button wire:click="acceptOffer({{ $app->id }})" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5">
                            Accept Offer
                        </button>
                        <button wire:click="declineOffer({{ $app->id }})" class="rounded-lg border border-red-300 text-red-700 text-xs font-semibold px-3 py-1.5">
                            Decline
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No applications submitted yet.</div>
        @endforelse
    </div>
</div>
