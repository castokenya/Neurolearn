<x-portal-layout title="Enrolled Students — Admin Portal" header="Enrolled Students Directory">

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        <ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">Cognitive tracks, accessibility modes, and linked guardians</p>
        <a href="{{ route('admin.students.create') }}" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition">
            + Admit New Learner
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-6">Student</th>
                        <th class="py-3.5 px-4">Adm No.</th>
                        <th class="py-3.5 px-4">Learning Track</th>
                        <th class="py-3.5 px-4">Accessibility</th>
                        <th class="py-3.5 px-4">Guardian</th>
                        <th class="py-3.5 px-6 text-right">XP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    @forelse($students as $student)
                    <tr class="hover:bg-slate-50/70">
                        <td class="py-3.5 px-6">
                            <p class="font-semibold text-slate-900">{{ $student->user->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $student->user->email }}</p>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-slate-700">{{ $student->admission_number }}</td>
                        <td class="py-3.5 px-4">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-indigo-50 text-indigo-700">
                                {{ str_replace('_', ' ', ucfirst($student->learning_track)) }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 capitalize text-slate-600">
                            {{ str_replace('_', ' ', $student->accessibility_mode) }}
                            @if($student->accessibility_mode === 'visual_pin')
                            <span class="block text-[10px] text-amber-600 font-mono">PIN: {{ $student->visual_pin }}</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            @if($student->parent)
                            <p class="font-medium text-slate-800">{{ $student->parent->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $student->parent->email }}</p>
                            <p class="text-[11px] text-slate-400">{{ $student->parent->phone }}</p>
                            @else
                            <span class="text-slate-400">Unlinked</span>
                            @endif
                            <form action="{{ route('admin.students.guardian', $student) }}" method="POST" class="mt-2 space-y-1.5 min-w-48">
                                @csrf
                                @method('PATCH')
                                <input type="email" name="parent_email" value="{{ $student->parent->email ?? '' }}" required
                                    placeholder="Guardian email" aria-label="Guardian email"
                                    class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                                <input type="text" name="parent_name" value="{{ $student->parent->name ?? '' }}"
                                    placeholder="Guardian name" aria-label="Guardian name"
                                    class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                                <input type="text" name="parent_phone" value="{{ $student->parent->phone ?? '' }}"
                                    placeholder="Guardian phone" aria-label="Guardian phone"
                                    class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                                <input type="password" name="parent_password" minlength="8" autocomplete="new-password"
                                    placeholder="Optional password reset" aria-label="Optional guardian password reset"
                                    class="w-full px-2 py-1.5 rounded-lg border border-slate-200 text-[11px]">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-slate-800 text-white text-[11px] font-semibold">
                                    Link / Update Guardian
                                </button>
                            </form>
                        </td>
                        <td class="py-3.5 px-6 text-right font-bold text-amber-600">
                            {{ $student->points }} XP
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-400">
                            No students admitted yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</x-portal-layout>