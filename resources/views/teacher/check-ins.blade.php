<x-portal-layout title="Check-Ins & Parent Pulses — Teacher" header="Attendance, Sensory Bandwidth & Parent Pulses">
    @include('teacher.partials.feedback')

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Attendance & Sensory Battery Form -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Log Attendance & Sensory Battery</h2>
            <form action="{{ route('teacher.checkins.attendance.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <select name="student_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                    <option value="">-- Select Learner --</option>
                    @foreach($students as $student)
                    <option value="{{ $student->id }}">{{ $student->admission_number }} — {{ $student->user->name }}</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="px-3.5 py-2 rounded-xl border border-slate-200">
                    <select name="status" class="px-3.5 py-2 rounded-xl border border-slate-200">
                        <option value="present">Present</option>
                        <option value="sensory_rest">Sensory Rest</option>
                        <option value="absent">Absent</option>
                    </select>
                    <select name="energy_battery" class="px-3.5 py-2 rounded-xl border border-slate-200">
                        <option value="100%">Battery: 100%</option>
                        <option value="60%">Battery: 60%</option>
                        <option value="low_battery">Battery: Low</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-indigo-600 text-white font-semibold rounded-xl transition">
                    Save Check-In
                </button>
            </form>

            <div class="pt-4 border-t border-slate-100 divide-y divide-slate-100 text-xs">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 pb-2">Today's Logged Check-Ins</p>
                @forelse($todayAttendance as $row)
                <div class="py-2 flex justify-between">
                    <span class="font-semibold text-slate-800">{{ $row->student->user->name }}</span>
                    <span class="text-slate-600 capitalize">{{ str_replace('_', ' ', $row->status) }} • {{ $row->energy_battery }}</span>
                </div>
                @empty
                <p class="py-2 text-slate-400">No check-ins logged for today yet.</p>
                @endforelse
            </div>
        </div>

        <!-- Daily Parent Response Pulse Form -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Send Daily Pulse to Guardian</h2>
            <form action="{{ route('teacher.progress-logs.store') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <select name="student_id" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200">
                    <option value="">-- Select Learner --</option>
                    @foreach($students as $student)
                    <option value="{{ $student->id }}">{{ $student->user->name }} (Guardian: {{ $student->parent->name ?? 'None' }})</option>
                    @endforeach
                </select>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <select name="mood_status" class="px-3.5 py-2 rounded-xl border border-slate-200">
                        <option value="Calm & Focused">Calm & Focused</option>
                        <option value="Energetic">Energetic</option>
                        <option value="Needed Sensory Break">Needed Sensory Break</option>
                        <option value="Overwhelmed">Overwhelmed</option>
                    </select>
                    <select name="learning_response" class="px-3.5 py-2 rounded-xl border border-slate-200">
                        <option value="Thriving with Visuals">Thriving with Visuals</option>
                        <option value="Solo Deep-Focus">Solo Deep-Focus</option>
                        <option value="Audio Guided">Audio Guided</option>
                        <option value="1-on-1 Support">1-on-1 Support</option>
                    </select>
                </div>
                <textarea name="teacher_note" rows="3" required placeholder="Clear, literal update on today's session..." class="w-full px-3.5 py-2 rounded-xl border border-slate-200"></textarea>
                <button type="submit" class="px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl transition">
                    Send Pulse to Parent
                </button>
            </form>
        </div>
    </div>

    <!-- Sent Pulses & Parent Replies -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h3 class="text-sm font-bold text-slate-900">Recent Pulses & Guardian Replies</h3>
        </div>
        <div class="divide-y divide-slate-100 text-xs">
            @forelse($progressLogs as $log)
            <div class="p-4 px-6 space-y-1">
                <div class="flex justify-between">
                    <p class="font-bold text-slate-900">{{ $log->student->user->name }} <span class="font-normal text-indigo-600">• {{ $log->mood_status }} • {{ $log->learning_response }}</span></p>
                    <span class="text-[11px] text-slate-400">{{ $log->created_at->diffForHumans() }}</span>
                </div>
                <p class="text-slate-600">{{ $log->teacher_note }}</p>
                @if($log->parent_reply)
                <p class="text-emerald-700 font-semibold pt-1">Guardian Reply: "{{ $log->parent_reply }}"</p>
                @endif
            </div>
            @empty
            <p class="p-6 text-center text-slate-400">No pulses logged yet.</p>
            @endforelse
        </div>
    </div>

</x-portal-layout>