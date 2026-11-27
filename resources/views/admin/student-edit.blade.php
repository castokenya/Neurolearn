<x-portal-layout title="Update Student — Admin Portal" header="Update Student Enrollment">
    @if($errors->any())
    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">
        <p class="font-bold">Student details could not be saved.</p>
        <ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

    @php
        $guardianName = $student->parent->name ?? $student->guardian_name;
        $guardianPhone = $student->parent->phone ?? $student->guardian_phone;
    @endphp

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.students.show', $student) }}" class="inline-flex items-center gap-2 text-xs font-semibold text-slate-600 hover:text-indigo-700">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Back to student profile
        </a>
        <span class="font-mono text-xs font-semibold text-slate-500">{{ $student->admission_number }}</span>
    </div>

    <section class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-7">
        <form action="{{ route('admin.students.update', $student) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="student-name" class="mb-1 block text-xs font-semibold text-slate-700">Student Name *</label>
                    <input id="student-name" type="text" name="name" value="{{ old('name', $student->user->name) }}" required maxlength="255"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="admission-number" class="mb-1 block text-xs font-semibold text-slate-700">Admission Number *</label>
                    <input id="admission-number" type="text" name="admission_number" value="{{ old('admission_number', $student->admission_number) }}" required maxlength="255"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="class-id" class="mb-1 block text-xs font-semibold text-slate-700">Class</label>
                    <select id="class-id" name="class_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        <option value="">Unassigned</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected((string) old('class_id', $student->class_id) === (string) $class->id)>
                            {{ $class->name }} · {{ $class->support_tier }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="stream" class="mb-1 block text-xs font-semibold text-slate-700">Stream</label>
                    <input id="stream" type="text" name="stream" value="{{ old('stream', $student->stream) }}" maxlength="120" placeholder="e.g. Blue"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="gender" class="mb-1 block text-xs font-semibold text-slate-700">Gender</label>
                    <input id="gender" type="text" name="gender" value="{{ old('gender', $student->gender) }}" maxlength="30" placeholder="Optional"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="student-status" class="mb-1 block text-xs font-semibold text-slate-700">Student Status *</label>
                    <select id="student-status" name="is_active" required class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                        <option value="1" @selected((string) old('is_active', (int) $student->is_active) === '1')>Active</option>
                        <option value="0" @selected((string) old('is_active', (int) $student->is_active) === '0')>Inactive</option>
                    </select>
                </div>
                <div>
                    <label for="guardian-name" class="mb-1 block text-xs font-semibold text-slate-700">Parent / Guardian Name</label>
                    <input id="guardian-name" type="text" name="guardian_name" value="{{ old('guardian_name', $guardianName) }}" maxlength="255"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
                <div>
                    <label for="guardian-phone" class="mb-1 block text-xs font-semibold text-slate-700">Parent / Guardian Phone</label>
                    <input id="guardian-phone" type="tel" name="guardian_phone" value="{{ old('guardian_phone', $guardianPhone) }}" maxlength="30" placeholder="+254 712 345 678"
                        class="w-full rounded-xl border border-slate-200 px-3.5 py-3 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-100">
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5">
                <label for="profile-photo" class="mb-2 block text-xs font-semibold text-slate-700">Student Profile Photo</label>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    @if($student->profile_photo_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($student->profile_photo_path) }}"
                        alt="Current photo of {{ $student->user->name }}" class="h-20 w-20 rounded-2xl object-cover ring-1 ring-slate-200">
                    @else
                    <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-indigo-50 text-3xl text-indigo-400">
                        <i class="bi bi-person-fill" aria-hidden="true"></i>
                    </div>
                    @endif
                    <div class="flex-1">
                        <input id="profile-photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                        <p class="mt-1 text-[11px] text-slate-500">JPG, PNG, or WebP. Maximum file size: 2 MB. Leave blank to keep the current photo.</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('admin.students.show', $student) }}" class="rounded-xl border border-slate-200 px-5 py-3 text-center text-xs font-semibold text-slate-600 transition hover:bg-slate-50">Cancel</a>
                <button type="submit" class="rounded-xl bg-indigo-600 px-5 py-3 text-xs font-semibold text-white transition hover:bg-indigo-700">Save Student Details</button>
            </div>
        </form>
    </section>
</x-portal-layout>
