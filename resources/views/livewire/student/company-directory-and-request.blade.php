<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Companies &amp; Request Wizard</h1>
            <p class="text-sm text-slate-600">Browse verified partners or submit a 2-step request for a new company (stays <code>PENDING</code> until Unit INTRA approves).</p>
        </div>
        <button wire:click="$toggle('showWizard')" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
            {{ $showWizard ? 'Close Wizard' : '+ Request New Company' }}
        </button>
    </div>

    @if($flash)
        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div>
    @endif

    @if($showWizard)
        <div class="bg-white rounded-2xl border border-emerald-200 p-6 shadow-sm space-y-4">
            <div class="flex items-center gap-3 text-xs font-semibold">
                <span class="px-2.5 py-1 rounded-full {{ $step === 1 ? 'bg-emerald-600 text-white' : 'bg-emerald-100 text-emerald-800' }}">Step 1: Company Info</span>
                <span class="px-2.5 py-1 rounded-full {{ $step === 2 ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">Step 2: Contact Info</span>
            </div>

            @if($step === 1)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <input wire:model="name" placeholder="Company Name *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="ssm_number" placeholder="SSM Number *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="nature_of_business" placeholder="Nature of Business *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="email" type="email" placeholder="Company Email *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="address_line_1" placeholder="Address Line 1 *" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2">
                    <input wire:model="city" placeholder="City *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="state" placeholder="State *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="postcode" placeholder="Postcode *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="office_tel" placeholder="Office Tel *" class="rounded-lg border border-slate-300 px-3 py-2">
                </div>
                @if($errors->any()) <div class="text-xs text-red-600">{{ $errors->first() }}</div> @endif
                <button wire:click="nextStep" class="rounded-lg bg-emerald-600 text-white text-sm font-semibold px-4 py-2">Next: Contact Info →</button>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <select wire:model="contact_category" class="rounded-lg border border-slate-300 px-3 py-2">
                        <option value="HR">HR</option>
                        <option value="TRAINING">TRAINING</option>
                        <option value="GENERAL">GENERAL</option>
                        <option value="OTHERS">OTHERS</option>
                    </select>
                    <input wire:model="contact_name" placeholder="Contact Person Name *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="contact_job_title" placeholder="Job Title *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="contact_phone" placeholder="Phone *" class="rounded-lg border border-slate-300 px-3 py-2">
                    <input wire:model="contact_email" type="email" placeholder="Contact Email *" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2">
                </div>
                @if($errors->any()) <div class="text-xs text-red-600">{{ $errors->first() }}</div> @endif
                <div class="flex gap-2">
                    <button wire:click="$set('step', 1)" class="rounded-lg border border-slate-300 px-4 py-2 text-sm">← Back</button>
                    <button wire:click="submitRequest" class="rounded-lg bg-emerald-600 text-white text-sm font-semibold px-4 py-2">Submit Request</button>
                </div>
            @endif
        </div>
    @endif

    @if($myRequests->isNotEmpty())
        <div class="bg-white rounded-xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900 mb-3">My Company Requests</h2>
            <div class="space-y-2 text-sm">
                @foreach($myRequests as $req)
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2 last:border-0">
                        <span><strong>{{ $req->name }}</strong> ({{ $req->ssm_number }})</span>
                        <span class="rounded-full bg-amber-100 text-amber-800 px-2.5 py-0.5 text-xs font-semibold">{{ $req->verification_status->value }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div>
        <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search verified companies..." class="w-full max-w-md rounded-lg border border-slate-300 px-3 py-2 text-sm mb-4">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($verifiedCompanies as $company)
                <div class="bg-white rounded-xl border border-slate-200 p-5">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="font-bold text-slate-900">{{ $company->name }}</h3>
                        <span class="rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 text-[10px] font-semibold">VERIFIED</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">{{ $company->nature_of_business }}</p>
                    <p class="text-xs text-slate-600 mt-2">{{ $company->city }}, {{ $company->state }} · {{ $company->default_work_mode->value }}</p>
                    <div class="mt-3 text-xs text-slate-500">{{ $company->openings_count }} opening(s) · {{ $company->contacts_count }} verified contact(s)</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
