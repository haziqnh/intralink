<div class="space-y-6 max-w-3xl">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Appeals &amp; Requests</h1>
        <p class="text-sm text-slate-600">Submit appeals for Unit INTRA review. Approving an <code>INELIGIBILITY_OVERRIDE</code> appeal automatically unlocks eligibility.</p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif

    <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
        <h2 class="font-bold text-slate-900">Submit New Appeal</h2>
        <select wire:model="appeal_type" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="INELIGIBILITY_OVERRIDE">Ineligibility Override</option>
            <option value="LATE_APPLICATION">Late Application</option>
            <option value="COMPANY_CHANGE">Company Change</option>
            <option value="PLACEMENT_ISSUE">Placement Issue</option>
            <option value="OTHER">Other</option>
        </select>
        <textarea wire:model="reason" rows="3" placeholder="Explain your appeal justification (minimum 15 characters)…"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
        <div>
            <label class="block text-xs font-medium text-slate-700 mb-1">Optional Supporting Document (PDF/JPG/PNG, max 5 MB, AES-256-GCM encrypted)</label>
            <input wire:model="supportingFile" type="file" accept=".pdf,.png,.jpg,.jpeg" class="text-xs text-slate-600">
        </div>
        <button wire:click="submit" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">Submit Appeal</button>
    </div>

    <div class="space-y-3">
        @forelse($appeals as $appeal)
            <div class="bg-white rounded-xl border border-slate-200 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-bold text-slate-900">{{ $appeal->appeal_type->value }}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $appeal->status->value === 'APPROVED' ? 'bg-emerald-100 text-emerald-800' : ($appeal->status->value === 'REJECTED' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800') }}">{{ $appeal->status->value }}</span>
                </div>
                <p class="mt-2 text-xs text-slate-600">{{ $appeal->reason }}</p>
                @if($appeal->review_remark)
                    <p class="mt-1.5 text-xs text-indigo-800"><strong>Unit INTRA Remark:</strong> {{ $appeal->review_remark }}</p>
                @endif
                @if($appeal->supportingDocument)
                    <a href="{{ route('documents.download', $appeal->supportingDocument) }}" class="mt-2 inline-block text-xs text-emerald-700 font-semibold hover:underline">Download Supporting Doc →</a>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl border border-slate-200 p-5 text-sm text-slate-500">No appeals submitted yet.</div>
        @endforelse
    </div>
</div>
