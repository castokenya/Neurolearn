<x-portal-layout title="Check-Ins & Notes — Parent Portal" header="Two-Way Daily Check-Ins & Home Notes">

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <section class="space-y-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Progress and home support</h2>
            <p class="mt-1 text-xs text-slate-500">Recent records can help connect home and classroom support. These are observations, not conclusions.</p>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @foreach($children as $child)
            @include('parent.partials.insight-card', ['child' => $child, 'insight' => $insights->get($child->id)])
            @endforeach
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left Column: Send Morning / Home Context to Teacher -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4 self-start">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="bi bi-send-fill"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Share Home Context</h2>
                    <p class="text-[11px] text-slate-500">Alert the teacher about sleep, sensory triggers, or routine changes</p>
                </div>
            </div>

            <form action="{{ route('parent.checkins.note') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Learner *</label>
                    <select name="student_id" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        @foreach($children as $child)
                        <option value="{{ $child->id }}">{{ $child->user->name }} ({{ $child->admission_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Morning State / Readiness *</label>
                    <select name="mood_status" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="Calm & Well-Rested">Calm & Well-Rested</option>
                        <option value="Low Sleep / Tired">Low Sleep / Tired</option>
                        <option value="Sensory Sensitive Today">Sensory Sensitive Today</option>
                        <option value="Routine Change at Home">Routine Change at Home</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Note for Teacher *</label>
                    <textarea name="parent_note" rows="3" required placeholder="e.g., Woke up early today; may need a 5-minute quiet break before math..."
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none"></textarea>
                </div>
                <button type="submit" class="w-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition">
                    Send Note to Teacher
                </button>
            </form>
        </div>

        <!-- Right 2 Columns: Teacher Pulses & Reply Thread -->
        <div class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Daily Pulses & Guardian Replies</h2>

            <div class="space-y-4">
                @forelse($logs as $log)
                <div class="p-4 rounded-xl border border-slate-200/80 bg-slate-50/50 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-slate-900">{{ $log->student->user->name }}</span>
                            <span class="text-slate-400 ml-1">&bull; {{ $log->created_at->format('d M Y, H:i') }}</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 font-semibold">
                            {{ $log->mood_status }}
                        </span>
                    </div>

                    @if($log->teacher_note)
                    <div class="p-3 rounded-lg bg-white border border-slate-200/70">
                        <span class="text-[11px] font-bold text-slate-500 block mb-0.5">
                            Teacher Update ({{ $log->teacher->name ?? 'Educator' }}):
                        </span>
                        <p class="text-slate-800">{{ $log->teacher_note }}</p>
                    </div>
                    @endif

                    @if($log->parent_reply)
                    <div class="p-3 rounded-lg bg-emerald-50/70 border border-emerald-200">
                        <span class="text-[11px] font-bold text-emerald-800 block mb-0.5">
                            Your Note / Reply {{ $log->parent_replied_at ? '(' . $log->parent_replied_at->diffForHumans() . ')' : '' }}:
                        </span>
                        <p class="text-emerald-950">{{ $log->parent_reply }}</p>
                    </div>
                    @else
                    <form action="{{ route('parent.checkins.reply', $log->id) }}" method="POST" class="flex flex-col sm:flex-row gap-2">
                        @csrf
                        <input type="text" name="parent_reply" required placeholder="Write a quick reply to the teacher..."
                            class="flex-1 px-3 py-2 text-xs rounded-xl border border-slate-200 bg-white focus:border-indigo-500 focus:outline-none">
                        <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-indigo-600 text-white text-xs font-semibold rounded-xl transition">
                            Reply
                        </button>
                    </form>
                    @endif
                </div>
                @empty
                <p class="text-xs text-slate-400 py-4">No check-in updates yet.</p>
                @endforelse
            </div>
        </div>
    </div>

</x-portal-layout>