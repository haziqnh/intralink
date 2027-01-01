<x-layouts.guest title="Industrial Training Management System">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-12 w-full">
        <div class="text-center mb-10">
            <span class="inline-flex items-center rounded-full bg-indigo-100 text-indigo-800 px-3 py-1 text-xs font-semibold tracking-wide uppercase mb-3">
                {{ $unitName }} · {{ $shortCode }}
            </span>
            <h1 class="text-3xl sm:text-4xl font-bold text-slate-900 tracking-tight">
                INTRALink — Industrial Training Portal
            </h1>
            <p class="mt-2 text-slate-600 max-w-2xl mx-auto">
                {{ $universityName }} Industrial Training Management System with AI Logbook Copilot,
                Smart Fit-Score Recommender, and Zero-Trust External Supervisor Access.
            </p>
        </div>

        {{-- ECITIE2-style 3-Card Landing Page --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Card 1: VISITOR (External [CHR] / [CSV]) --}}
            <div class="bg-white rounded-2xl border border-amber-200 shadow-sm hover:shadow-md transition p-7 flex flex-col">
                <div class="h-12 w-12 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center font-bold text-sm mb-4">
                    EXT
                </div>
                <h2 class="text-xl font-bold text-slate-900">VISITOR</h2>
                <p class="text-xs font-semibold text-amber-700 uppercase tracking-wide mt-0.5">Company HR [CHR] · Supervisor [CSV]</p>
                <p class="mt-3 text-sm text-slate-600 flex-1">
                    Passwordless Zero-Trust portal. Access applications, Report Duty, monthly E-Logbooks,
                    and evaluations via expiring signed magic links and Email OTP.
                </p>
                <a href="{{ route('visitor') }}" class="mt-6 inline-flex justify-center items-center rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold py-2.5 px-4 transition">
                    External Access Info →
                </a>
            </div>

            {{-- Card 2: STAFF ([INTRA] / [USV]) --}}
            <div class="bg-white rounded-2xl border border-indigo-200 shadow-sm hover:shadow-md transition p-7 flex flex-col">
                <div class="h-12 w-12 rounded-xl bg-indigo-100 text-indigo-800 flex items-center justify-center font-bold text-sm mb-4">
                    STF
                </div>
                <h2 class="text-xl font-bold text-slate-900">STAFF</h2>
                <p class="text-xs font-semibold text-indigo-700 uppercase tracking-wide mt-0.5">Unit INTRA [INTRA] · Univ. Supervisor [USV]</p>
                <p class="mt-3 text-sm text-slate-600 flex-1">
                    Manage semesters, briefing sessions, company & contact verifications, placements,
                    appeals, presentations, and final grading.
                </p>
                <a href="{{ route('staff.login') }}" class="mt-6 inline-flex justify-center items-center rounded-lg bg-indigo-700 hover:bg-indigo-800 text-white text-sm font-semibold py-2.5 px-4 transition">
                    Staff Sign In →
                </a>
            </div>

            {{-- Card 3: STUDENT ([S]) --}}
            <div class="bg-white rounded-2xl border border-emerald-200 shadow-sm hover:shadow-md transition p-7 flex flex-col">
                <div class="h-12 w-12 rounded-xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-sm mb-4">
                    STU
                </div>
                <h2 class="text-xl font-bold text-slate-900">STUDENT</h2>
                <p class="text-xs font-semibold text-emerald-700 uppercase tracking-wide mt-0.5">Undergraduate INTRA Portal [S]</p>
                <p class="mt-3 text-sm text-slate-600 flex-1">
                    Attend briefings, explore recommended companies, submit applications with Cover Letter PDFs,
                    log daily activities, and chat with the INTRA Policy Assistant.
                </p>
                <a href="{{ route('student.login') }}" class="mt-6 inline-flex justify-center items-center rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold py-2.5 px-4 transition">
                    Student Sign In →
                </a>
            </div>
        </div>

        {{-- Local-Only Quick Demo Switcher (Blocked in production / when disabled) --}}
        @if($showDemoSwitcher)
            <div class="mt-10 bg-white rounded-2xl border border-dashed border-slate-300 p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Quick Demo Switcher (Local Environment Only)</h3>
                        <p class="text-xs text-slate-500">
                            Internal demo accounts log in directly. External [CHR]/[CSV] personas never bypass OTP — they route to Visitor Zero-Trust instructions.
                        </p>
                    </div>
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600">
                        DEMO_SWITCHER_ENABLED=true
                    </span>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                    @foreach([
                        ['intra_admin', 'Dr. Farhana', '[INTRA] Admin', 'bg-indigo-50 text-indigo-800 border-indigo-200'],
                        ['usv_razak', 'Prof. Razak', '[USV] Supervisor', 'bg-indigo-50 text-indigo-800 border-indigo-200'],
                        ['student_aiman', 'Aiman Hakim', '[S] BSE Active', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                        ['student_nurul', 'Nurul Izzah', '[S] BCT Offer', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                        ['student_chong', 'Chong Wei Ming', '[S] BEE Appeal', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                        ['student_kavitha', 'Kavitha S.', '[S] BAIT Briefing', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                    ] as [$key, $name, $role, $classes])
                        <form method="POST" action="{{ route('demo.switch', $key) }}">
                            @csrf
                            <button type="submit" class="w-full text-left rounded-lg border px-3 py-2 text-xs hover:opacity-85 transition {{ $classes }}">
                                <div class="font-bold truncate">{{ $name }}</div>
                                <div class="text-[10px] opacity-80">{{ $role }}</div>
                            </button>
                        </form>
                    @endforeach
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 mt-2.5">
                    @foreach([
                        ['chr_nadia', 'Puan Nadia Salleh', '[CHR] Nusantara Cloud (Zero-Trust)'],
                        ['chr_hafiz', 'Encik Hafizuddin Omar', '[CHR] Sinar CyberDefense (Zero-Trust)'],
                        ['csv_daniel', 'Daniel Tan Wei Jian', '[CSV] Nusantara Cloud (Zero-Trust)'],
                    ] as [$key, $name, $role])
                        <form method="POST" action="{{ route('demo.switch', $key) }}">
                            @csrf
                            <button type="submit" class="w-full text-left rounded-lg border border-amber-200 bg-amber-50 text-amber-900 px-3 py-2 text-xs hover:opacity-85 transition">
                                <div class="font-bold truncate">{{ $name }}</div>
                                <div class="text-[10px] opacity-80">{{ $role }}</div>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.guest>
