<x-portal-layout title="Teacher Portal — NeuroLearn" header="Educator Overview">

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Assigned Classes</span>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['assigned_classes'] }}</p>
            <a href="{{ route('teacher.classes.index') }}" class="text-[11px] text-indigo-600 font-semibold mt-2 inline-block hover:underline">View Roster →</a>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">My Learners</span>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['total_learners'] }}</p>
            <span class="text-[11px] text-slate-500 mt-2 block">Enrolled in your streams</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">2e Deep-Dive Learners</span>
            <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $stats['two_e_learners'] }}</p>
            <span class="text-[11px] text-slate-500 mt-2 block">High-challenge track</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active IEP Goals</span>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $stats['active_ieps'] }}</p>
            <a href="{{ route('teacher.iep.index') }}" class="text-[11px] text-amber-700 font-semibold mt-2 inline-block hover:underline">Update Milestones →</a>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <a href="{{ route('teacher.classes.index') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <h2 class="text-sm font-bold text-slate-900">Classes & Learner Roster</h2>
            <p class="text-xs text-slate-500">Inspect support tiers, learning tracks, accessibility modes, and guardians.</p>
        </a>
        <a href="{{ route('teacher.checkins.index') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <h2 class="text-sm font-bold text-slate-900">Attendance, Sensory & Parent Pulses</h2>
            <p class="text-xs text-slate-500">Log sensory energy battery, attendance, and daily guardian updates.</p>
        </a>
        <a href="{{ route('teacher.iep.index') }}" class="bg-white p-6 rounded-2xl border border-slate-200/80 hover:border-indigo-300 transition space-y-2">
            <h2 class="text-sm font-bold text-slate-900">IEP Milestones</h2>
            <p class="text-xs text-slate-500">Set communication, regulation, and academic goals and track progress.</p>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900">Recent Parent Response Pulses</h3>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($recentLogs as $log)
            <div class="p-4 px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <p class="font-semibold text-slate-900">{{ $log->student->user->name }} <span class="text-indigo-600 font-normal">• {{ $log->mood_status }}</span></p>
                    <p class="text-slate-600 mt-0.5">{{ $log->teacher_note }}</p>
                    @if($log->parent_reply)
                    <p class="text-emerald-700 font-medium mt-1">Guardian Reply: "{{ $log->parent_reply }}"</p>
                    @endif
                </div>
                <span class="text-[11px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
            </div>
            @empty
            <p class="p-6 text-center text-slate-400">No daily pulses sent yet.</p>
            @endforelse
        </div>
    </div>

</x-portal-layout>