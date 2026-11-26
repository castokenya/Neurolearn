<x-portal-layout title="Classroom Activities — Teacher" header="Classroom Activities">
    @if($errors->any())
    <div class="p-4 rounded-xl border border-rose-200 bg-rose-50 text-xs text-rose-800">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif
    <form method="POST" action="{{ route('teacher.activities.store') }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
        @csrf
        <div>
            <h2 class="text-sm font-bold text-slate-900">Create an activity</h2>
            <p class="text-xs text-slate-500">The activity is assigned to every learner currently enrolled in the selected class.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Assigned class</span>
                <select name="class_id" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }} ({{ $class->students->count() }} learners)</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Activity title</span>
                <input name="title" value="{{ old('title') }}" required maxlength="255" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Activity type</span>
                <select name="activity_type" required class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
                    <option value="sensory_task">Sensory task</option>
                    <option value="2e_deep_dive">2e deep dive</option>
                    <option value="visual_worksheet">Visual worksheet</option>
                    <option value="group_activity">Group activity</option>
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">XP reward</span>
                <input type="number" name="xp_reward" value="{{ old('xp_reward', 10) }}" required min="0" max="10000" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Due date (optional)</span>
                <input type="date" name="due_date" value="{{ old('due_date') }}" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">
            </label>
        </div>
        <label class="block space-y-1 text-xs">
            <span class="font-semibold text-slate-600">Literal instructions</span>
            <textarea name="literal_instructions" rows="3" required maxlength="10000" class="w-full px-3 py-2.5 rounded-xl border border-slate-200">{{ old('literal_instructions') }}</textarea>
        </label>
        <button type="submit" @disabled($classes->isEmpty()) class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold text-xs disabled:opacity-50">Create and assign activity</button>
    </form>

    <section class="space-y-3">
        <h2 class="text-sm font-bold text-slate-900">Activity completion</h2>
        @forelse($activities as $activity)
        <article class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap justify-between gap-2">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $activity->title }}</h3>
                    <p class="text-xs text-slate-500">{{ $activity->schoolClass->name }} · {{ str_replace('_', ' ', $activity->activity_type) }} · {{ $activity->xp_reward }} XP
                        @if($activity->due_date) · Due {{ $activity->due_date->format('M j, Y') }} @endif
                    </p>
                    <p class="mt-2 text-xs text-slate-600 whitespace-pre-line">{{ $activity->literal_instructions }}</p>
                </div>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($activity->students as $student)
                <div class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 text-xs">
                    <span class="font-semibold text-slate-800">{{ $student->user->name }} <span class="font-normal text-slate-500">({{ $student->admission_number }})</span></span>
                    @if($student->pivot->status === 'completed')
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Completed{{ $student->pivot->completed_at ? ' · ' . \Illuminate\Support\Carbon::parse($student->pivot->completed_at)->format('M j') : '' }}</span>
                    @else
                    <form method="POST" action="{{ route('teacher.activities.complete', [$activity, $student]) }}">
                        @csrf
                        <button class="px-3 py-1.5 rounded-lg bg-slate-800 text-white font-semibold">Mark completed · award {{ $activity->xp_reward }} XP</button>
                    </form>
                    @endif
                </div>
                @empty
                <p class="px-5 py-4 text-xs text-slate-500">This class currently has no enrolled learners.</p>
                @endforelse
            </div>
        </article>
        @empty
        <div class="p-7 rounded-2xl bg-white border border-slate-200 text-center text-xs text-slate-500">No activities created yet.</div>
        @endforelse
    </section>
</x-portal-layout>
