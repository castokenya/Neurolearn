<x-portal-layout title="Student Profile — Admin Portal" header="Student Profile">
    @if(session('success'))
    <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800">
        {{ session('success') }}
    </div>
    @endif

    @php
        $guardianName = $student->parent->name ?? $student->guardian_name;
        $guardianPhone = $student->parent->phone ?? $student->guardian_phone;
    @endphp

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('admin.students.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-indigo-700">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to enrollment cards
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.students.show', $student) }}" class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-xs font-semibold text-indigo-700">View Profile</a>
            <a href="{{ route('admin.students.edit', $student) }}" class="rounded-xl bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-indigo-700">Update Student</a>
            <form action="{{ route('admin.students.destroy', $student) }}" method="POST" onsubmit="return confirm('Delete this student and their enrollment records? This cannot be undone.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-xl border border-rose-200 bg-white px-4 py-2.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-50">Delete Student</button>
            </form>
        </div>
    </div>

    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center gap-3 bg-gradient-to-r from-slate-950 via-indigo-950 to-indigo-800 px-6 py-5 text-white">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-xl ring-1 ring-white/20">
                <i class="bi bi-mortarboard-fill" aria-hidden="true"></i>
            </span>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-100">NeuroLearn Hub</p>
                <p class="mt-1 text-[11px] text-indigo-200">Student identification & enrollment profile</p>
            </div>
            <span class="ml-auto rounded-full px-3 py-1 text-[11px] font-bold {{ $student->is_active ? 'bg-emerald-300/20 text-emerald-100' : 'bg-white/15 text-white' }}">
                {{ $student->is_active ? 'Active' : 'Inactive' }}
            </span>
        </div>

        <div class="grid grid-cols-1 gap-6 p-6 lg:grid-cols-[260px_1fr] lg:p-8">
            <div class="space-y-4">
                @if($student->profile_photo_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($student->profile_photo_path) }}"
                    alt="Photo of {{ $student->user->name }}" class="mx-auto aspect-square w-full max-w-[240px] rounded-3xl object-cover shadow-md ring-1 ring-slate-200">
                @else
                <div class="mx-auto flex aspect-square w-full max-w-[240px] items-center justify-center rounded-3xl bg-gradient-to-br from-indigo-100 to-sky-100 text-7xl text-indigo-400 ring-1 ring-indigo-100" aria-label="No student photo available">
                    <i class="bi bi-person-fill" aria-hidden="true"></i>
                </div>
                @endif
                <div class="rounded-2xl bg-slate-50 p-4">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Admission Number</p>
                    <p class="mt-1 font-mono text-lg font-bold text-indigo-800">{{ $student->admission_number }}</p>
                    <p class="mt-3 text-[10px] font-bold uppercase tracking-wider text-slate-400">Enrollment Date</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->created_at?->format('F j, Y') ?? '—' }}</p>
                </div>
            </div>

            <div class="space-y-6">
                <div>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">{{ $student->user->name }}</h2>
                    <p class="mt-1 text-sm text-slate-500">{{ $student->user->email }}</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Class</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->schoolClass->name ?? 'Unassigned' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Stream</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->stream ?: 'Not specified' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Gender</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->gender ?: 'Not specified' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Date of Birth</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->date_of_birth?->format('F j, Y') ?? 'Not provided' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Learning Track</p>
                        <p class="mt-1 text-sm font-semibold capitalize text-slate-800">{{ str_replace('_', ' ', $student->learning_track) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Accessibility Mode</p>
                        <p class="mt-1 text-sm font-semibold capitalize text-slate-800">{{ str_replace('_', ' ', $student->accessibility_mode) }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Guardian Name</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $guardianName ?: 'Not provided' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Guardian Phone</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $guardianPhone ?: 'Not provided' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Guardian Email</p>
                        <p class="mt-1 break-all text-sm font-semibold text-slate-800">{{ $student->parent->email ?? 'Not linked' }}</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Student Points</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->points }} XP</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Learning Streak</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->streak_days }} days</p>
                    </div>
                    <div class="rounded-2xl border border-slate-100 p-4">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Audio Read-Aloud</p>
                        <p class="mt-1 text-sm font-semibold text-slate-800">{{ $student->audio_narration ? 'Enabled' : 'Off' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-portal-layout>
