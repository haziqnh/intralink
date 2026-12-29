<div class="space-y-6 max-w-2xl">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Report Duty</h1>
        <p class="text-sm text-slate-600">Dual-party confirmation activates your 4-week rolling E-Logbook cycles once both Student and Company HR submit.</p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif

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
            <div class="text-sm">
                <label class="block text-xs font-medium text-slate-700 mb-1">Proof of Report Duty PDF (AES-256-GCM encrypted, max 5 MB)</label>
                <input wire:model="proofPdf" type="file" accept="application/pdf" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-emerald-800 file:font-semibold">
                @if($placement->reportDuty?->proofDocument)
                    <a href="{{ route('documents.download', $placement->reportDuty->proofDocument) }}" class="mt-2 inline-block text-xs text-emerald-700 font-semibold hover:underline">
                        Download Uploaded Proof ({{ $placement->reportDuty->proofDocument->original_filename }}) →
                    </a>
                @endif
            </div>
            <button wire:click="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                Submit Student Report Duty
            </button>
        </div>
    @endif
</div>
