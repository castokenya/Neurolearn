<x-portal-layout title="IEP & Learning Progress — Parent Portal" header="IEP Milestones & Learning Progress">

    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Progress and home support</h2>
            <p class="mt-1 text-xs text-slate-500">A calm summary of recent school records and practical ways to support learning at home.</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($children as $child)
            @include('parent.partials.insight-card', ['child' => $child, 'insight' => $insights->get($child->id)])
            @endforeach
        </div>
    </section>

    <!-- IEP Milestones -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Individualized Education Plan (IEP) Goals</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($milestones as $goal)
            <div class="p-4 rounded-xl border border-slate-200/80 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold">{{ $goal->domain }}</span>
                    <span class="font-semibold {{ $goal->status === 'achieved' ? 'text-emerald-600' : 'text-amber-600' }}">
                        {{ $goal->status === 'achieved' ? 'Achieved' : 'In Progress' }}
                    </span>
                </div>
                <p class="font-bold text-slate-900 text-sm">{{ $goal->goal_title }}</p>
                <p class="text-[11px] text-slate-500">Learner: {{ $goal->student->user->name }}</p>
                <div class="w-full bg-slate-100 h-2 rounded-full overflow-hidden">
                    <div class="bg-indigo-600 h-2 rounded-full" style="width: {{ $goal->progress_percent }}%"></div>
                </div>
                <p class="text-[11px] font-semibold text-slate-600 text-right">{{ $goal->progress_percent }}% Complete</p>
            </div>
            @empty
            <p class="text-xs text-slate-400">No IEP milestones assigned yet.</p>
            @endforelse
        </div>
    </div>

    <!-- Attendance & Exam Scores -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Recent Attendance & Sensory Energy</h2>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($recentAttendances as $att)
                <div class="py-2.5 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $att->student->user->name }}</p>
                        <p class="text-[11px] text-slate-400">{{ \Carbon\Carbon::parse($att->date)->format('d M Y') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">
                            {{ ucfirst(str_replace('_', ' ', $att->status)) }}
                        </span>
                        <p class="text-[11px] text-emerald-700 mt-0.5">Battery: {{ str_replace('_', ' ', $att->energy_battery) }}</p>
                    </div>
                </div>
                @empty
                <p class="py-3 text-slate-400">No attendance records logged yet.</p>
                @endforelse
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-slate-900">Assessment & Exam Results</h2>
            <div class="divide-y divide-slate-100 text-xs">
                @forelse($results as $res)
                <div class="py-2.5 flex items-center justify-between">
                    <div>
                        <p class="font-semibold text-slate-900">{{ $res->exam->title ?? 'Assessment' }}</p>
                        <p class="text-[11px] text-slate-400">{{ $res->student->user->name }}</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold">
                        {{ $res->score }}%
                    </span>
                </div>
                @empty
                <p class="py-3 text-slate-400">No assessment scores recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

</x-portal-layout>