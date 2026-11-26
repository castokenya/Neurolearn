<x-portal-layout title="Guardian Overview — Parent Portal" header="Guardian Overview">

    <!-- Top KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Linked Learners</span>
            <p class="text-2xl font-bold text-slate-900 mt-1">{{ $children->count() }}</p>
            <span class="text-[11px] text-indigo-600 font-medium">Enrolled in NeuroLearn</span>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Pulses Awaiting Reply</span>
            <p class="text-2xl font-bold text-amber-600 mt-1">{{ $unreadCount }}</p>
            <a href="{{ route('parent.checkins.index') }}" class="text-[11px] text-slate-500 hover:text-indigo-600">View check-ins &rarr;</a>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Active IEP Goals</span>
            <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $activeIepCount }}</p>
            <a href="{{ route('parent.iep.index') }}" class="text-[11px] text-slate-500 hover:text-indigo-600">Track milestones &rarr;</a>
        </div>
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
            <span class="text-xs font-medium text-slate-500">Fee Balance</span>
            <p class="text-2xl font-bold {{ $feeBalance > 0 ? 'text-rose-600' : 'text-emerald-600' }} mt-1">
                KES {{ number_format($feeBalance) }}
            </p>
            <a href="{{ route('parent.fees.index') }}" class="text-[11px] text-slate-500 hover:text-indigo-600">View invoices &rarr;</a>
        </div>
    </div>

    <!-- Linked Learner Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse($children as $child)
        @php $today = $todayAttendances->get($child->id); @endphp
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-start justify-between">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-indigo-600">{{ $child->admission_number }}</span>
                    <h2 class="text-base font-bold text-slate-900">{{ $child->user->name }}</h2>
                    <p class="text-xs text-slate-500">
                        Class: <span class="font-medium text-slate-700">{{ $child->schoolClass->name ?? 'Unassigned' }}</span>
                        &bull; Lead Teacher: <span class="font-medium text-slate-700">{{ $child->schoolClass->teacher->name ?? 'Pending' }}</span>
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-semibold">
                    {{ str_replace('_', ' ', ucfirst($child->learning_track)) }}
                </span>
            </div>

            <div class="grid grid-cols-3 gap-3 pt-2 border-t border-slate-100 text-xs">
                <div class="p-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 block text-[11px]">Today's Status</span>
                    <span class="font-semibold text-slate-800">
                        {{ $today ? ucfirst(str_replace('_', ' ', $today->status)) : 'Not logged yet' }}
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 block text-[11px]">Sensory Battery</span>
                    <span class="font-semibold text-emerald-700">
                        {{ $today ? str_replace('_', ' ', $today->energy_battery) : '—' }}
                    </span>
                </div>
                <div class="p-3 rounded-xl bg-slate-50">
                    <span class="text-slate-400 block text-[11px]">XP & Streak</span>
                    <span class="font-semibold text-indigo-700">{{ $child->points }} XP &bull; {{ $child->streak_days }}d</span>
                </div>
            </div>
        </div>
        @empty
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 text-xs text-slate-500">
            No learners are linked to this guardian account yet. Please contact School Administration.
        </div>
        @endforelse
    </div>

    <!-- Recent Teacher Pulses -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-slate-900">Recent Classroom Updates</h2>
            <a href="{{ route('parent.checkins.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Open Two-Way Check-Ins</a>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($recentPulses as $pulse)
            <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <p class="font-semibold text-slate-900">
                        {{ $pulse->student->user->name }}
                        <span class="text-slate-400 font-normal">&bull; {{ $pulse->created_at->diffForHumans() }}</span>
                    </p>
                    <p class="text-slate-600 mt-0.5">{{ $pulse->teacher_note ?: 'Home check-in sent by guardian' }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-medium self-start">
                    Mood: {{ $pulse->mood_status }}
                </span>
            </div>
            @empty
            <p class="py-4 text-slate-400">No classroom pulses logged yet.</p>
            @endforelse
        </div>
    </div>

</x-portal-layout>