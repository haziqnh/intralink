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
                <span class="rounded-full {{ $isLocked ? 'bg-emerald-100 text-emerald-800' : 'bg-indigo-100 text-indigo-800' }} px-2.5 py-0.5 text-xs font-semibold">{{ $placement->status->value }}</span>
            </div>

            @if($isLocked)
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
                    <strong>Read-only:</strong> This Report Duty record is locked because your placement status is <span class="font-semibold">{{ $placement->status->value }}</span>.
                    @if($placement->csvContact)
                        Assigned Company Supervisor: <strong>{{ $placement->csvContact->name }}</strong>.
                    @endif
                </div>
            @elseif(!$isEditable)
                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Report Duty will open once Unit INTRA assigns your University Supervisor [USV].
                </div>
            @elseif($placement->reportDuty?->student_submitted_at)
                <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
                    Your section was submitted on {{ $placement->reportDuty->student_submitted_at->format('d M Y, H:i') }}.
                    @if($placement->reportDuty->chr_submitted_at && $placement->reportDuty->assignedCsvContact?->verification_status?->value === 'PENDING')
                        Company HR submitted; waiting for Unit INTRA to verify the proposed [CSV].
                    @elseif($placement->reportDuty->chr_submitted_at)
                        Company HR has submitted their section.
                    @else
                        Waiting for Company HR to complete their Report Duty section.
                    @endif
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <input wire:model="student_practical_address" @disabled(!$isEditable) placeholder="Address during practical *" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
                <input wire:model="student_city" @disabled(!$isEditable) placeholder="City *" class="rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
                <input wire:model="student_state" @disabled(!$isEditable) placeholder="State *" class="rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
                <input wire:model="student_postcode" @disabled(!$isEditable) placeholder="Postcode *" class="rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
                <input wire:model="student_contact_no" @disabled(!$isEditable) placeholder="Contact No *" class="rounded-lg border border-slate-300 px-3 py-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
                <input wire:model="student_report_duty_date" @disabled(!$isEditable) type="date" class="rounded-lg border border-slate-300 px-3 py-2 md:col-span-2 disabled:bg-slate-50 disabled:text-slate-600 disabled:cursor-not-allowed">
            </div>
            <div class="text-sm">
                <label class="block text-xs font-medium text-slate-700 mb-1">Proof of Report Duty PDF (AES-256-GCM encrypted, max 5 MB)</label>
                @if($isEditable)
                    <input wire:model="proofPdf" type="file" accept="application/pdf" class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-1.5 file:text-emerald-800 file:font-semibold">
                @endif
                @if($placement->reportDuty?->proofDocument)
                    <a href="{{ route('documents.download', $placement->reportDuty->proofDocument) }}" class="mt-2 inline-block text-xs text-emerald-700 font-semibold hover:underline">
                        Download Uploaded Proof ({{ $placement->reportDuty->proofDocument->original_filename }}) →
                    </a>
                @elseif(!$isEditable)
                    <p class="text-xs text-slate-500">No proof PDF on file.</p>
                @endif
            </div>
            @if($isEditable)
                <button wire:click="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                    {{ $placement->reportDuty?->student_submitted_at ? 'Update Student Report Duty' : 'Submit Student Report Duty' }}
                </button>
            @endif
        </div>
    @endif
</div>
