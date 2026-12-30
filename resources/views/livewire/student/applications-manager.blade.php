<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Applications &amp; Offers</h1>
        <p class="text-sm text-slate-600">
            Active limit: <strong>{{ $student->semester->max_active_applications }}</strong> · Accepting 1 offer automatically locks out all other active applications.
        </p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif
    @if($errors->any()) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first() }}</div> @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-bold text-slate-900">Submit New Application</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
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
        </div>

        <div class="flex flex-wrap items-center gap-4 text-sm pt-1">
            <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-slate-700">
                <input type="radio" wire:model.live="picMode" value="existing" class="text-emerald-600 focus:ring-emerald-500">
                Select Existing Company PIC
            </label>
            <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-slate-700">
                <input type="radio" wire:model.live="picMode" value="new" class="text-emerald-600 focus:ring-emerald-500">
                Enter New Company PIC
            </label>
        </div>

        @if($picMode === 'existing')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                <select wire:model="selectedContactId" class="rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Select Verified PIC...</option>
                    @foreach($contacts as $contact)
                        <option value="{{ $contact->id }}">{{ $contact->name }} ({{ $contact->pic_role ?? $contact->category->value }}) — {{ $contact->email }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                <p class="text-xs text-slate-600">
                    Enter the company Person-In-Charge (PIC) details. A passwordless external account will be provisioned immediately
                    so they can review and approve/reject your application (flagged for Unit INTRA oversight). Internal university emails are blocked.
                </p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <input wire:model="pic_name" type="text" placeholder="PIC Full Name *" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input wire:model="pic_email" type="email" placeholder="PIC Corporate Email *" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input wire:model="pic_job_title" type="text" placeholder="Job Title (e.g., HR Manager) *" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <input wire:model="pic_phone" type="text" placeholder="Phone Number *" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
                    <select wire:model="pic_role" class="rounded-lg border border-slate-300 bg-white px-3 py-2 md:col-span-2">
                        <option value="CHR">Company HR [CHR]</option>
                        <option value="CSV">Company Supervisor [CSV]</option>
                        <option value="BOTH">Both Company HR &amp; Supervisor [CHR + CSV]</option>
                    </select>
                </div>
            </div>
        @endif

        <button wire:click="apply" wire:loading.attr="disabled" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2">
            Submit Application &amp; Email PIC
        </button>
    </div>

    <div class="space-y-3">
        @forelse($applications as $app)
            @php $notify = $notifyStates[$app->id] ?? null; @endphp
            <div class="bg-white rounded-xl border border-slate-200 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="font-bold text-slate-900">{{ $app->company->name }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        Ref: <code>{{ $app->reference_no }}</code> · {{ $app->opening?->title ?? 'General Company Application' }} ·
                        PIC: {{ $app->contact->name }} ({{ $app->contact->pic_role ?? $app->contact->category->value }}) — {{ $app->contact->email }}
                    </div>
                    @if($app->status->value === 'OFFERED')
                        <div class="text-xs text-emerald-700 mt-1">
                            Allowance: RM {{ number_format((float) $app->hr_allowance_amount, 2) }} / {{ $app->hr_allowance_frequency?->value }} ·
                            Deadline: {{ $app->student_response_deadline?->format('d M Y, H:i') }}
                        </div>
                    @endif
                    @if($app->status->value === 'SUBMITTED' && $notify)
                        <div class="text-[11px] text-slate-500 mt-1">
                            @if($app->last_pic_notified_at)
                                Last emailed: {{ $app->last_pic_notified_at->timezone(config('intralink.display_timezone'))->format('d M Y, H:i') }} ·
                            @endif
                            Reminders left: {{ $notify['remaining_reminders'] }} / {{ $notify['max_reminders'] }}
                            @if(!$notify['can_notify'] && $notify['reason'])
                                · <span class="text-amber-700 font-medium">{{ $notify['reason'] }}</span>
                            @endif
                        </div>
                    @endif
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        {{ $app->status->value === 'OFFERED' || $app->status->value === 'ACCEPTED_BY_STUDENT' ? 'bg-emerald-100 text-emerald-800' : ($app->status->value === 'LOCKED_OUT' || $app->status->value === 'REJECTED_BY_COMPANY' ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-700') }}">
                        {{ $app->status->value }}
                    </span>
                    <a href="{{ route('applications.cover-letter', $app) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">
                        Cover Letter PDF
                    </a>
                    @if($app->status->value === 'SUBMITTED' && $notify)
                        <button
                            wire:click="notifyPic({{ $app->id }})"
                            @disabled(!$notify['can_notify'])
                            title="{{ $notify['reason'] ?? 'Resend application email and fresh login link to PIC' }}"
                            class="rounded-lg border px-3 py-1.5 text-xs font-semibold transition {{ $notify['can_notify'] ? 'border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed' }}">
                            Notify PIC
                        </button>
                    @endif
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
