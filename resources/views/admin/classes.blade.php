<x-portal-layout title="Teachers & Support Classes — Admin" header="Teachers & Support Class Streams">

    @if($errors->any())
    <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
        <ul class="list-disc pl-5">
            @foreach($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Left Card: Register Teacher / Specialist -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="bi bi-person-badge-fill"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Register Educator / Specialist</h2>
                    <p class="text-[11px] text-slate-500">Creates a Teacher Portal login. Set an initial password or leave it blank to generate one.</p>
                </div>
            </div>

            <form action="{{ route('admin.teachers.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Teacher Full Name *</label>
                    <input type="text" name="name" required placeholder="e.g., Sarah Mwangi"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                        <input type="email" name="email" required placeholder="sarah@neurolearn.ac.ke"
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                        <input type="text" name="phone" placeholder="+254 712 000 000"
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Password (leave blank to auto-generate)</label>
                    <input type="text" name="password" placeholder="e.g., Teach@2026!"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <button type="submit" class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-xl transition">
                    Create Teacher Account
                </button>
            </form>

            <!-- Active Educators List -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Educators ({{ $teachers->count() }})</span>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($teachers as $teacher)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $teacher->name }}</p>
                            <p class="text-[11px] text-slate-400">{{ $teacher->email }}</p>
                        </div>
                        <span class="text-slate-500">{{ $teacher->phone ?? 'No phone' }}</span>
                    </div>
                    @empty
                    <p class="py-3 text-slate-400">No teachers registered yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Card: Update Support Class Stream -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center">
                    <i class="bi bi-collection-fill"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Update Support Class Stream</h2>
                    <p class="text-[11px] text-slate-500">Choose a class stream to update its support tier and lead educator</p>
                </div>
            </div>

            <form action="{{ route('admin.classes.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Class Stream Name *</label>
                    <select id="class_stream_id" name="class_stream_id" required
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400"
                        @disabled($classes->isEmpty())>
                        @if($classes->isEmpty())
                        <option value="">No active class streams available</option>
                        @else
                        <option value="" disabled @selected(!old('class_stream_id'))>Select Class Stream</option>
                        @foreach($classes->sortBy('name') as $classStream)
                        <option value="{{ $classStream->id }}" @selected((string) old('class_stream_id') === (string) $classStream->id)>
                            {{ $classStream->name }}
                        </option>
                        @endforeach
                        @endif
                    </select>
                    @error('class_stream_id')
                    <p class="mt-1 text-[11px] text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="support_tier" class="block text-xs font-semibold text-slate-700 mb-1">Support Tier *</label>
                        <select id="support_tier" name="support_tier" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                            <option value="Twice-Exceptional (2e)">Twice-Exceptional (2e)</option>
                            <option value="Structured Visual Support">Structured Visual Support</option>
                            <option value="Sensory Foundation">Sensory Foundation</option>
                        </select>
                    </div>
                    <div>
                        <label for="teacher_id" class="block text-xs font-semibold text-slate-700 mb-1">Assign Lead Teacher</label>
                        <select id="teacher_id" name="teacher_id" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                            <option value="">-- Unassigned --</option>
                            @foreach($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((string) old('teacher_id') === (string) $teacher->id)>{{ $teacher->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" @disabled($classes->isEmpty()) class="px-4 py-2.5 bg-slate-900 hover:bg-indigo-600 text-white text-xs font-semibold rounded-xl transition disabled:cursor-not-allowed disabled:opacity-50">
                    Update Class Stream
                </button>
            </form>

            <!-- Active Support Classes List -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Classes ({{ $classes->count() }})</span>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($classes as $class)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $class->name }} <span class="text-indigo-600 font-normal">({{ $class->support_tier }})</span></p>
                            <p class="text-[11px] text-slate-400">Lead Teacher: {{ $class->teacher->name ?? 'Unassigned' }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700 font-semibold">
                            {{ $class->students_count }} learners
                        </span>
                    </div>
                    @empty
                    <p class="py-3 text-slate-400">No support classes created yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</x-portal-layout>