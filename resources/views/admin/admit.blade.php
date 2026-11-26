<x-portal-layout title="Admit Learner — Admin Portal" header="Admit Autistic Learner & Link Guardian">

    <div class="flex items-center justify-between">
        <p class="text-xs text-slate-500">Configure cognitive track, accessibility login mode, and parent portal link</p>
        <a href="{{ route('admin.dashboard') }}" class="text-xs font-semibold text-indigo-600 hover:underline">
            ← Back to Overview
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <form action="{{ route('admin.students.store') }}" method="POST" class="p-6 space-y-5">
            @csrf

            <!-- Student Details -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Student Full Name *</label>
                    <input type="text" name="student_name" required placeholder="e.g., Amani Kamau"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Student Email *</label>
                    <input type="email" name="student_email" required placeholder="amani@neurolearn.ac.ke"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Admission No. *</label>
                    <input type="text" name="admission_number" required placeholder="ADM-2026-001"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Class</label>
                    <select name="class_id" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="">-- Select class --</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}">{{ $class->name }} ({{ $class->support_tier }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Cognitive Track & Accessibility Configuration -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Learning Track *</label>
                    <select name="learning_track" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="balanced">Balanced Adaptive</option>
                        <option value="high_challenge_2e">High-Challenge Deep Dive (2e)</option>
                        <option value="visual_step_by_step">Visual Step-by-Step</option>
                        <option value="audio_guided">Audio-Guided Support</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Accessibility Login Mode *</label>
                    <select name="accessibility_mode" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="calm">Calm Mode (Standard Login)</option>
                        <option value="visual_pin">Visual 3-Picture PIN</option>
                        <option value="screen_reader">Screen Reader Optimized</option>
                        <option value="high_contrast">High Contrast UI</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Visual Picture PIN</label>
                    <select name="visual_pin" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="star-rocket-cat">Star → Rocket → Cat</option>
                        <option value="sun-tree-fish">Sun → Tree → Fish</option>
                        <option value="heart-book-bird">Heart → Book → Bird</option>
                    </select>
                </div>
                <div class="flex items-end pb-2">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="audio_narration" value="1" class="rounded text-indigo-600">
                        <span>Enable Auto Audio Read-Aloud</span>
                    </label>
                </div>
            </div>

            <!-- Guardian / Parent Account Linking -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guardian / Parent Name</label>
                    <input type="text" name="parent_name" placeholder="e.g., Grace Kamau"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guardian Email (Creates Parent Login)</label>
                    <input type="email" name="parent_email" placeholder="grace.parent@gmail.com"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Guardian Phone (M-Pesa / SMS)</label>
                    <input type="text" name="parent_phone" placeholder="+254 712 345 678"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Guardian Password (optional)</label>
                    <input type="password" name="parent_password" minlength="8" autocomplete="new-password"
                        placeholder="Auto-generated if blank"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition flex items-center gap-2">
                    <i class="bi bi-check2-circle"></i>
                    <span>Complete Admission & Generate Accounts</span>
                </button>
            </div>
        </form>
    </div>

</x-portal-layout>