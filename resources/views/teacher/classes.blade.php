<x-portal-layout title="Classes & Learners — Teacher" header="My Support Classes & Learner Roster">

    <div class="space-y-6">
        @forelse($classes as $class)
        <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-bold text-slate-900">{{ $class->name }}</h2>
                    <p class="text-xs text-slate-500">Support Tier: {{ $class->support_tier }}</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-semibold">
                    {{ $class->students->count() }} Learners
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-6">Learner</th>
                            <th class="py-3 px-4">Adm No.</th>
                            <th class="py-3 px-4">Learning Track</th>
                            <th class="py-3 px-4">Accessibility</th>
                            <th class="py-3 px-4">Guardian</th>
                            <th class="py-3 px-6 text-right">XP / Streak</th>
                            <th class="py-3 px-6 text-right">Support</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($class->students as $student)
                        <tr class="hover:bg-slate-50/60">
                            <td class="py-3.5 px-6 font-semibold text-slate-900">{{ $student->user->name }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">{{ $student->admission_number }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 font-semibold text-[11px]">
                                    {{ str_replace('_', ' ', ucfirst($student->learning_track)) }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 capitalize text-slate-600">{{ str_replace('_', ' ', $student->accessibility_mode) }}</td>
                            <td class="py-3.5 px-4 text-slate-700">{{ $student->parent->name ?? 'Unlinked' }}</td>
                            <td class="py-3.5 px-6 text-right font-bold text-amber-600">
                                {{ $student->points }} XP • {{ $student->streak_days }}d
                            </td>
                            <td class="py-3.5 px-6 text-right">
                                <a href="{{ route('teacher.learners.insights', $student) }}" class="inline-flex px-3 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 font-semibold hover:bg-indigo-100">
                                    Learner insights
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="py-6 text-center text-slate-400">No learners assigned to this class yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @empty
        <div class="bg-white p-8 rounded-2xl border border-slate-200/80 text-center text-xs text-slate-500">
            No support classes assigned to your account yet. Ask Admin to assign you as a Lead Teacher on a class stream.
        </div>
        @endforelse
    </div>

</x-portal-layout>