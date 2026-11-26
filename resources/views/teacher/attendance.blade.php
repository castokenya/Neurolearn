<x-portal-layout title="Class Roll-Call — Teacher" header="Bulk Attendance & Sensory Roll-Call">
    @if($errors->any())
    <div class="p-4 rounded-xl border border-rose-200 bg-rose-50 text-xs text-rose-800">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif
    <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
        <form method="GET" action="{{ route('teacher.attendance.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end text-xs">
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Class stream</span>
                <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                    <option value="">Select assigned class</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected($selectedClass?->id === $class->id)>{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Roll-call date</span>
                <input type="date" name="date" value="{{ $date }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
            </label>
            <button type="submit" class="px-4 py-2.5 rounded-xl bg-slate-800 text-white font-semibold">Load roster</button>
        </form>
    </div>

    @if($selectedClass)
    <form method="POST" action="{{ route('teacher.attendance.store') }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        @csrf
        <input type="hidden" name="class_id" value="{{ $selectedClass->id }}">
        <input type="hidden" name="date" value="{{ $date }}">
        <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">{{ $selectedClass->name }}</h2>
                <p class="text-xs text-slate-500">{{ $selectedClass->students->count() }} learners · {{ \Illuminate\Support\Carbon::parse($date)->format('M j, Y') }}</p>
            </div>
            <span class="text-xs text-slate-500">Each learner starts at Present and full battery unless previously recorded.</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Learner</th>
                        <th class="px-5 py-3">Attendance status</th>
                        <th class="px-5 py-3">Energy battery</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($selectedClass->students as $index => $student)
                    @php $saved = $existing->get($student->id); @endphp
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-semibold text-slate-900">{{ $student->user->name }}</p>
                            <p class="text-[11px] text-slate-500">{{ $student->admission_number }}</p>
                            <input type="hidden" name="attendance[{{ $index }}][student_id]" value="{{ $student->id }}">
                        </td>
                        <td class="px-5 py-4">
                            <select name="attendance[{{ $index }}][status]" required class="w-full min-w-40 px-3 py-2 rounded-lg border border-slate-200">
                                <option value="present" @selected(($saved->status ?? 'present') === 'present')>Present</option>
                                <option value="sensory_rest" @selected(($saved->status ?? '') === 'sensory_rest')>Sensory rest</option>
                                <option value="absent" @selected(($saved->status ?? '') === 'absent')>Absent</option>
                            </select>
                        </td>
                        <td class="px-5 py-4">
                            <select name="attendance[{{ $index }}][energy_battery]" required class="w-full min-w-40 px-3 py-2 rounded-lg border border-slate-200">
                                <option value="100%" @selected(($saved->energy_battery ?? '100%') === '100%')>100% — ready</option>
                                <option value="60%" @selected(($saved->energy_battery ?? '') === '60%')>60% — steady</option>
                                <option value="low_battery" @selected(($saved->energy_battery ?? '') === 'low_battery')>Low battery</option>
                            </select>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="3" class="px-5 py-10 text-center text-slate-500">No enrolled learners in this class.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($selectedClass->students->isNotEmpty())
        <div class="px-5 py-4 border-t border-slate-100 flex justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Save Class Roll-Call</button>
        </div>
        @endif
    </form>
    @elseif($classes->isEmpty())
    <div class="p-8 rounded-2xl bg-white border border-slate-200 text-center text-sm text-slate-500">No classes are assigned to your account.</div>
    @endif
</x-portal-layout>
