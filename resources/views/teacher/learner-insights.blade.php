<x-portal-layout title="Learner Insights — Teacher" header="Learner Pattern & Support Brief">
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div>
            <p class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $student->admission_number }}</p>
            <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $student->user->name }}</h2>
            <p class="text-xs text-slate-500">
                Track: {{ str_replace('_', ' ', $student->learning_track) }}
                &middot; Accessibility: {{ str_replace('_', ' ', $student->accessibility_mode) }}
            </p>
        </div>
        <p class="text-[11px] text-slate-500">
            {{ $insights['generated_by_ai'] ? 'AI-supported summary of recent records.' : 'AI is not available. This summary uses recent recorded information.' }}
            Use these notes as prompts for observation, not as conclusions about the learner.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <section class="bg-white p-5 rounded-2xl border border-emerald-100 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">What is working</h2>
            <ul class="space-y-2 text-xs leading-relaxed text-slate-700">
                @foreach($insights['strengths'] as $strength)
                <li class="rounded-lg bg-emerald-50/70 p-3">{{ $strength }}</li>
                @endforeach
            </ul>
        </section>

        <section class="bg-white p-5 rounded-2xl border border-sky-100 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Sensory and routine records</h2>
            <ul class="space-y-2 text-xs leading-relaxed text-slate-700">
                @foreach($insights['patterns'] as $pattern)
                <li class="rounded-lg bg-sky-50/70 p-3">{{ $pattern }}</li>
                @endforeach
            </ul>
        </section>

        <section class="bg-white p-5 rounded-2xl border border-indigo-100 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Possible classroom adjustments</h2>
            <ul class="space-y-2 text-xs leading-relaxed text-slate-700">
                @foreach($insights['adjustments'] as $adjustment)
                <li class="rounded-lg bg-indigo-50/70 p-3">{{ $adjustment }}</li>
                @endforeach
            </ul>
        </section>
    </div>

    <a href="{{ route('teacher.reports.index', ['student_id' => $student->id]) }}" class="inline-flex text-xs font-semibold text-indigo-700 hover:underline">
        View learner progress report
    </a>
</x-portal-layout>
