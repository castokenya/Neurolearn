<x-portal-layout title="Learner Reports — Teacher" header="Termly Learner Progress Reports">
    <style>
        @media print {
            aside, header, .no-print { display: none !important; }
            main { max-width: none !important; padding: 0 !important; }
            body, body.calm-mode { background: #fff !important; color: #111827 !important; }
            .print-card { border: 1px solid #d1d5db !important; box-shadow: none !important; break-inside: avoid; }
            * { animation: none !important; transition: none !important; }
        }
    </style>
    @if($errors->any())
    <div class="no-print p-4 rounded-xl border border-rose-200 bg-rose-50 text-xs text-rose-800">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif
    <form method="GET" action="{{ route('teacher.reports.index') }}" class="no-print bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end text-xs">
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Assigned learner</span>
                <select name="student_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
                    <option value="">Select learner</option>
                    @foreach($students as $learner)
                    <option value="{{ $learner->id }}" @selected($student?->id === $learner->id)>{{ $learner->admission_number }} — {{ $learner->user->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">From (optional)</span>
                <input type="date" name="start_date" value="{{ $dateRange['start_date'] ?? '' }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">To (optional)</span>
                <input type="date" name="end_date" value="{{ $dateRange['end_date'] ?? '' }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
            </label>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold">Generate report</button>
        </div>
    </form>

    @if($report)
    <div class="no-print flex flex-wrap gap-2 justify-end">
        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-700"><i class="bi bi-printer mr-1"></i>Print / Save as PDF</button>
        <a href="{{ route('teacher.reports.csv', array_merge(['student' => $student->id], $dateRange)) }}" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold"><i class="bi bi-download mr-1"></i>Download CSV</a>
    </div>

    <article class="print-card bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <p class="text-[11px] uppercase tracking-wider font-bold text-indigo-600">NeuroLearn Hub · Learner progress report</p>
            <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $student->user->name }}</h2>
            <p class="text-xs text-slate-500">{{ $student->schoolClass->name ?? 'Class unassigned' }}
                @if(!empty($dateRange['start_date']) || !empty($dateRange['end_date']))
                · Period {{ $dateRange['start_date'] ?? 'Beginning' }} to {{ $dateRange['end_date'] ?? 'Today' }}
                @else
                · All recorded dates
                @endif
            </p>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
            <section class="print-card p-4 rounded-xl border border-slate-100">
                <h3 class="font-bold text-slate-800">Learner profile</h3>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Admission number</dt><dd class="font-semibold">{{ $student->admission_number }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Learning track</dt><dd class="font-semibold text-right">{{ str_replace('_', ' ', $student->learning_track) }}</dd></div>
                    <div class="flex justify-between gap-2"><dt class="text-slate-500">Accessibility</dt><dd class="font-semibold text-right">{{ str_replace('_', ' ', $student->accessibility_mode) }}</dd></div>
                </dl>
            </section>
            <section class="print-card p-4 rounded-xl border border-slate-100">
                <h3 class="font-bold text-slate-800">Attendance</h3>
                <dl class="mt-3 space-y-2">
                    @foreach($report['attendance'] as $status => $count)
                    <div class="flex justify-between"><dt class="capitalize text-slate-500">{{ str_replace('_', ' ', $status) }}</dt><dd class="font-semibold">{{ $count }} days</dd></div>
                    @endforeach
                </dl>
            </section>
            <section class="print-card p-4 rounded-xl border border-slate-100">
                <h3 class="font-bold text-slate-800">Energy battery</h3>
                <dl class="mt-3 space-y-2">
                    @foreach($report['energy'] as $battery => $count)
                    <div class="flex justify-between"><dt class="text-slate-500">{{ $battery }}</dt><dd class="font-semibold">{{ $count }} days</dd></div>
                    @endforeach
                </dl>
            </section>
        </div>
        <div class="px-6 pb-6 grid grid-cols-1 lg:grid-cols-2 gap-4 text-xs">
            <section class="print-card p-4 rounded-xl border border-slate-100">
                <h3 class="font-bold text-slate-800">IEP milestone progress</h3>
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse($report['milestones'] as $milestone)
                    <div class="py-2 flex justify-between gap-3">
                        <div><p class="font-semibold">{{ $milestone->goal_title }}</p><p class="text-[11px] text-slate-500">{{ $milestone->domain }} · {{ str_replace('_', ' ', $milestone->status) }}</p></div>
                        <span class="font-bold text-indigo-700">{{ $milestone->progress_percent }}%</span>
                    </div>
                    @empty
                    <p class="pt-3 text-slate-500">No IEP milestones in this period.</p>
                    @endforelse
                </div>
            </section>
            <section class="print-card p-4 rounded-xl border border-slate-100">
                <h3 class="font-bold text-slate-800">Exam results</h3>
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse($report['results'] as $result)
                    <div class="py-2 flex justify-between gap-3">
                        <div><p class="font-semibold">{{ $result->exam->title }}</p><p class="text-[11px] text-slate-500">{{ $result->created_at->format('M j, Y') }}</p></div>
                        <span class="font-bold">{{ $result->score }}</span>
                    </div>
                    @empty
                    <p class="pt-3 text-slate-500">No exam results in this period.</p>
                    @endforelse
                </div>
            </section>
        </div>
        <section class="px-6 pb-6">
            <div class="print-card p-4 rounded-xl border border-slate-100 text-xs">
                <h3 class="font-bold text-slate-800">Recent teacher and parent pulses</h3>
                <div class="mt-3 divide-y divide-slate-100">
                    @forelse($report['pulses'] as $pulse)
                    <div class="py-3 space-y-1">
                        <div class="flex flex-wrap justify-between gap-2">
                            <p class="font-semibold">{{ $pulse->mood_status }} · {{ $pulse->learning_response }}</p>
                            <span class="text-[11px] text-slate-500">{{ $pulse->created_at->format('M j, Y') }}</span>
                        </div>
                        <p class="text-slate-600">{{ $pulse->teacher_note }}</p>
                        <p class="text-slate-600"><span class="font-semibold">Parent reply:</span> {{ $pulse->parent_reply ?: 'No reply recorded' }}</p>
                    </div>
                    @empty
                    <p class="pt-3 text-slate-500">No teacher or parent pulses in this period.</p>
                    @endforelse
                </div>
            </div>
        </section>
    </article>
    @elseif($students->isEmpty())
    <div class="p-8 rounded-2xl bg-white border border-slate-200 text-center text-sm text-slate-500">No learners are enrolled in your assigned classes.</div>
    @endif
</x-portal-layout>
