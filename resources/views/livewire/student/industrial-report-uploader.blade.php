<div class="space-y-6 max-w-2xl">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">Industrial Report Upload</h1>
        <p class="text-sm text-slate-600">
            Due Date: <strong>{{ $student->semester->industrial_report_due_at?->format('d M Y, H:i') ?? 'TBA' }}</strong> ·
            Versioned AES-256-GCM encrypted PDF (viewable strictly by your assigned [USV] and Unit INTRA).
        </p>
    </div>

    @if($flash) <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flash }}</div> @endif
    @if($error) <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</div> @endif

    @if(!$placement)
        <div class="bg-white rounded-xl border border-slate-200 p-6 text-sm text-slate-500">No active placement found.</div>
    @else
        <div class="bg-white rounded-xl border border-slate-200 p-6 space-y-4">
            <input wire:model="reportPdf" type="file" accept="application/pdf" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-emerald-800 file:font-semibold">
            <button wire:click="upload" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold px-4 py-2">
                Upload New Version (max 15 MB PDF)
            </button>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-5 space-y-2">
            <h2 class="font-bold text-slate-900 text-sm">Version History</h2>
            @forelse($versions as $doc)
                <div class="flex items-center justify-between text-xs border-b border-slate-100 pb-2 last:border-0">
                    <div>
                        <span class="font-bold">v{{ $doc->version }}</span> — {{ $doc->original_filename }}
                        @if($doc->is_current) <span class="ml-1 rounded bg-emerald-100 text-emerald-800 px-1.5 py-0.5 text-[10px] font-semibold">CURRENT</span> @endif
                    </div>
                    <a href="{{ route('documents.download', $doc) }}" class="text-indigo-700 font-semibold hover:underline">Download</a>
                </div>
            @empty
                <div class="text-xs text-slate-500">No Industrial Report uploaded yet.</div>
            @endforelse
        </div>
    @endif
</div>
