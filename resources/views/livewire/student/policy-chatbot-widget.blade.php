<div>
    @if($isFullPage)
        <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col h-[70vh]">
            <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h1 class="font-bold text-slate-900">24/7 INTRA Policy Assistant (RAG)</h1>
                    <p class="text-xs text-slate-500">Grounded solely in official {{ config('intralink.university_short_code') }} INTRA policy documents (MySQL FULLTEXT + Cosine + RRF).</p>
                </div>
                <span class="rounded-full bg-indigo-100 text-indigo-800 px-2.5 py-0.5 text-[10px] font-semibold">Read-Only</span>
            </div>
            <div class="flex-1 overflow-y-auto p-6 space-y-4">
                @forelse($messages as $msg)
                    <div class="{{ $msg['role'] === 'user' ? 'text-right' : 'text-left' }}">
                        <div class="inline-block max-w-[85%] rounded-2xl px-4 py-2.5 text-sm whitespace-pre-wrap {{ $msg['role'] === 'user' ? 'bg-emerald-600 text-white' : (($msg['refused'] ?? false) ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-slate-100 text-slate-800') }}">{{ $msg['text'] }}</div>
                        @if(!empty($msg['citations']))
                            <div class="mt-1.5 flex flex-wrap gap-1.5">
                                @foreach($msg['citations'] as $cit)
                                    <span class="inline-flex rounded-full bg-indigo-50 border border-indigo-200 text-indigo-800 px-2.5 py-0.5 text-[10px] font-semibold">
                                        [{{ $cit['doc_title'] }} — {{ $cit['section'] }}]
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-sm text-slate-500">
                        Try asking: <em>"Within how many days must I submit Report Duty and what PDF is required?"</em>
                        or <em>"What happens when my Company Supervisor acknowledges Month-1?"</em>
                    </div>
                @endforelse
            </div>
            <form wire:submit="ask" class="p-4 border-t border-slate-200 flex gap-2">
                <input wire:model="question" maxlength="500" placeholder="Ask about Report Duty, MC/leave, logbooks, appeals…"
                       class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                <button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white text-sm font-semibold px-4 py-2">
                    <span wire:loading.remove wire:target="ask">Ask</span>
                    <span wire:loading wire:target="ask">…</span>
                </button>
            </form>
        </div>
    @else
        {{-- Persistent Floating 24/7 Chat Drawer --}}
        <div class="fixed bottom-5 right-5 z-40">
            @if($isOpen)
                <div class="w-80 sm:w-96 bg-white rounded-2xl border border-indigo-200 shadow-2xl flex flex-col max-h-[500px] mb-3 overflow-hidden">
                    <div class="bg-indigo-800 text-white px-4 py-3 flex items-center justify-between">
                        <div class="text-xs font-bold">24/7 INTRA Policy Assistant</div>
                        <button wire:click="$set('isOpen', false)" class="text-indigo-200 hover:text-white text-xs">Close</button>
                    </div>
                    <div class="flex-1 overflow-y-auto p-3 space-y-3 text-xs min-h-[200px]">
                        @forelse($messages as $msg)
                            <div class="{{ $msg['role'] === 'user' ? 'text-right' : 'text-left' }}">
                                <div class="inline-block max-w-[90%] rounded-xl px-3 py-2 whitespace-pre-wrap {{ $msg['role'] === 'user' ? 'bg-emerald-600 text-white' : (($msg['refused'] ?? false) ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-slate-100 text-slate-800') }}">{{ $msg['text'] }}</div>
                                @if(!empty($msg['citations']))
                                    <div class="mt-1 flex flex-wrap gap-1">
                                        @foreach($msg['citations'] as $cit)
                                            <span class="rounded bg-indigo-50 border border-indigo-200 text-indigo-800 px-1.5 py-0.5 text-[9px] font-semibold">{{ $cit['section'] }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-slate-500">Ask any question about UTN INTRA deadlines, MC/leave, logbooks, or appeals.</p>
                        @endforelse
                    </div>
                    <form wire:submit="ask" class="p-2.5 border-t border-slate-200 flex gap-1.5">
                        <input wire:model="question" maxlength="500" placeholder="Ask INTRA policy…" class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5">Send</button>
                    </form>
                </div>
            @endif
            <button wire:click="$toggle('isOpen')" class="ml-auto flex items-center gap-2 rounded-full bg-indigo-700 hover:bg-indigo-800 text-white shadow-lg px-4 py-2.5 text-xs font-semibold">
                <span>Policy AI</span>
            </button>
        </div>
    @endif
</div>
