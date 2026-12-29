<div class="space-y-6 max-w-2xl">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Report Duty</h1>
        <p class="text-sm text-slate-600">Dual-party confirmation activates your 4-week rolling E-Logbook cycles once both Student and Company HR submit.</p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif

    @if(!$placement)
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-600">
            You do not have a confirmed placement yet. Accept an offer and wait for Unit INTRA confirmation.
        </div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <div class="flex justify-between text-sm">
                <span><strong>Company:</strong> {{ $placement->company->name }}</span>
                <span class="rounded-full bg-indigo-100 text-indigo-800 px-2.5 py-0.5 text-xs font-semibold">{{ $placement->status->value }}</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <input wire:model="student_practical_address" placeholder="Address during practical *" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2">
                <input wire:model="student_city" placeholder="City *" class="rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="student_state" placeholder="State *" class="rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="student_postcode" placeholder="Postcode *" class="rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="student_contact_no" placeholder="Contact No *" class="rounded-lg border border-slate-300 px-3 py-2">
                <input wire:model="student_report_duty_date" type="date" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2">
            </div>
            <button wire:click="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                Submit Student Report Duty
            </button>
            <p class="text-xs text-slate-500">Encrypted Proof of Report Duty PDF upload activates in Phase 2.</p>
        </div>
    @endif
</div>
