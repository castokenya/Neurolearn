<x-portal-layout title="Admit Learner — Admin Portal" header="Admit Autistic Learner & Link Guardian">

    @if($errors->any())
    <div role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        <p class="font-bold">Admission could not be completed. Please review these details:</p>
        <ul class="mt-1 list-disc pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    @if(session('error'))
    <div role="alert" class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        {{ session('error') }}
    </div>
    @endif

    @if(session('success'))
    <div role="status" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">
        {{ session('success') }}
    </div>
    @endif

    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">Configure cognitive track, accessibility login mode, and parent portal link</p>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
            ← Back to Overview
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <form id="admission-form" action="{{ route('admin.students.store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="student_name">Student Full Name *</label>
                    <input id="student_name" type="text" name="student_name" value="{{ old('student_name') }}" required maxlength="255"
                        placeholder="e.g., Amani Kamau"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="student_email">Student Email *</label>
                    <input id="student_email" type="email" name="student_email" value="{{ old('student_email') }}" required maxlength="255"
                        placeholder="amani@neurolearn.ac.ke"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="admission_number">Admission No. *</label>
                    <input id="admission_number" type="text" name="admission_number"
                        value="{{ old('admission_number', $nextStudentId) }}" required maxlength="255"
                        placeholder="ADM-2026-001"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="school_class_id">Assigned Class</label>
                    <select id="school_class_id" name="school_class_id"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="">-- Select class --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('school_class_id') == $class->id)>
                            {{ $class->name }} ({{ $class->support_tier }})
                        </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="learning_track">Learning Track *</label>
                    <select id="learning_track" name="learning_track" required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="balanced" @selected(old('learning_track', 'balanced') === 'balanced')>Balanced Adaptive</option>
                        <option value="high_challenge_2e" @selected(old('learning_track') === 'high_challenge_2e')>High-Challenge Deep Dive (2e)</option>
                        <option value="visual_step_by_step" @selected(old('learning_track') === 'visual_step_by_step')>Visual Step-by-Step</option>
                        <option value="audio_guided" @selected(old('learning_track') === 'audio_guided')>Audio-Guided Support</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="login_mode">Accessibility Login Mode *</label>
                    <select id="login_mode" name="login_mode" required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="calm" @selected(old('login_mode', 'calm') === 'calm')>Calm Mode (Standard Login)</option>
                        <option value="visual_pin" @selected(old('login_mode') === 'visual_pin')>Visual 3-Picture PIN</option>
                        <option value="screen_reader" @selected(old('login_mode') === 'screen_reader')>Screen Reader Optimized</option>
                        <option value="high_contrast" @selected(old('login_mode') === 'high_contrast')>High Contrast UI</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="picture_pin">Visual Picture PIN</label>
                    <select id="picture_pin" name="picture_pin"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="star-rocket-cat" @selected(old('picture_pin', 'star-rocket-cat') === 'star-rocket-cat')>Star → Rocket → Cat</option>
                        <option value="sun-tree-fish" @selected(old('picture_pin') === 'sun-tree-fish')>Sun → Tree → Fish</option>
                        <option value="heart-book-bird" @selected(old('picture_pin') === 'heart-book-bird')>Heart → Book → Bird</option>
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="auto_read_aloud" value="1" @checked(old('auto_read_aloud'))
                            class="rounded text-indigo-600">
                        <span>Enable Auto Audio Read-Aloud</span>
                    </label>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="guardian_name">Guardian / Parent Name</label>
                    <input id="guardian_name" type="text" name="guardian_name" value="{{ old('guardian_name') }}" maxlength="255"
                        placeholder="e.g., Grace Kamau"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="guardian_email">Guardian Email (Creates Parent Login)</label>
                    <input id="guardian_email" type="email" name="guardian_email" value="{{ old('guardian_email') }}" maxlength="255"
                        placeholder="grace.parent@gmail.com"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="guardian_phone">Guardian Phone (M-Pesa / SMS)</label>
                    <input id="guardian_phone" type="tel" name="guardian_phone" value="{{ old('guardian_phone') }}" maxlength="30"
                        placeholder="+254 712 345 678"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1" for="guardian_password">Initial Guardian Password (optional)</label>
                    <input id="guardian_password" type="password" name="guardian_password" minlength="8" maxlength="255"
                        autocomplete="new-password" placeholder="Auto-generated if blank"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                    <p class="mt-1 text-[10px] text-slate-500">Ignored when this email already has a guardian account.</p>
                </div>
            </div>

            <div class="flex justify-end">
                <button id="admission-submit" type="submit"
                    class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition flex items-center gap-2">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>
                    <span>Complete Admission & Generate Accounts</span>
                </button>
            </div>
        </form>
    </div>

    <script>
        const admissionForm = document.getElementById('admission-form');
        const admissionSubmit = document.getElementById('admission-submit');
        const admissionSubmitLabel = admissionSubmit.querySelector('span');

        admissionForm.addEventListener('submit', function () {
            if (!admissionForm.checkValidity()) {
                return;
            }

            admissionSubmit.disabled = true;
            admissionSubmitLabel.textContent = 'Creating accounts...';
        });
    </script>

</x-portal-layout>
