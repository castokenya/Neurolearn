<x-portal-layout title="IEP Milestones — Teacher" header="Individualized Education Plan (IEP) Milestones">
    @include('teacher.partials.feedback')

    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
        <h2 class="text-sm font-bold text-slate-900">Add New IEP Milestone</h2>
        <form action="{{ route('teacher.iep.store') }}" method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            @csrf
            <select name="student_id" required class="px-3.5 py-2 rounded-xl border border-slate-200">
                <option value="">-- Select Learner --</option>
                @foreach($students as $student)
                <option value="{{ $student->id }}">{{ $student->admission_number }} — {{ $student->user->name }}</option>
                @endforeach
            </select>
            <select name="domain" class="px-3.5 py-2 rounded-xl border border-slate-200">
                <option value="Communication">Communication</option>
                <option value="Executive Function">Executive Function</option>
                <option value="Sensory Regulation">Sensory Regulation</option>
                <option value="Academics">Academics</option>
            </select>
            <input type="text" name="goal_title" required placeholder="e.g., Complete 3-step task without prompt" class="px-3.5 py-2 rounded-xl border border-slate-200">
            <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition">
                Add Milestone
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900">Learner Milestones ({{ $milestones->count() }})</h3>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($milestones as $milestone)
            <div class="p-4 px-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <p class="font-bold text-slate-900">{{ $milestone->goal_title }}</p>
                    <p class="text-[11px] text-slate-500">{{ $milestone->student->user->name }} • <span class="text-indigo-600 font-semibold">{{ $milestone->domain }}</span></p>
                </div>
                <form action="{{ route('teacher.iep.update', $milestone->id) }}" method="POST" class="flex items-center gap-2">
                    @csrf
                    @method('PATCH')
                    <input type="number" name="progress_percent" value="{{ $milestone->progress_percent }}" min="0" max="100" class="w-20 px-2.5 py-1.5 rounded-lg border border-slate-200">
                    <span class="text-slate-400">%</span>
                    <select name="status" class="px-2.5 py-1.5 rounded-lg border border-slate-200">
                        <option value="in_progress" @selected($milestone->status === 'in_progress')>In Progress</option>
                        <option value="achieved" @selected($milestone->status === 'achieved')>Achieved</option>
                    </select>
                    <button type="submit" class="px-3 py-1.5 bg-slate-900 text-white font-semibold rounded-lg">Update</button>
                </form>
            </div>
            @empty
            <p class="p-8 text-center text-slate-400">No IEP milestones created yet.</p>
            @endforelse
        </div>
    </div>

</x-portal-layout>