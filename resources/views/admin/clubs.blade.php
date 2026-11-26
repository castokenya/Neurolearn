<x-portal-layout title="Clubs & Broadcasts — Admin" header="Special-Interest Clubs & Live Campus Broadcast">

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
        <!-- Left Card: Create Special-Interest Club -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="bi bi-trophy-fill"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Create Special-Interest Club</h2>
                    <p class="text-[11px] text-slate-500">Structured interest communities where students collaborate and earn XP</p>
                </div>
            </div>

            <form action="{{ route('admin.clubs.store') }}" method="POST" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Club Name *</label>
                        <input type="text" name="name" required placeholder="e.g., Robotics & Logic"
                            class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                        <select name="category" class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                            <option value="STEM & Coding">STEM & Coding</option>
                            <option value="Campus Journalism">Campus Journalism</option>
                            <option value="Digital Art & Design">Digital Art & Design</option>
                            <option value="Chess & Strategy">Chess & Strategy</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Meeting Schedule</label>
                    <input type="text" name="meeting_schedule" placeholder="e.g., Wednesdays • 2:00 PM"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Club Description *</label>
                    <textarea name="description" rows="2" required placeholder="Clear, literal description of what students do in this club..."
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none"></textarea>
                </div>
                <button type="submit" class="px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl transition">
                    Launch Club
                </button>
            </form>

            <!-- Active Clubs List -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Clubs ({{ $clubs->count() }})</span>
                <div class="divide-y divide-slate-100 text-xs">
                    @forelse($clubs as $club)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $club->name }} <span class="text-slate-500 font-normal">({{ $club->category }})</span></p>
                            <p class="text-[11px] text-slate-400">{{ $club->meeting_schedule }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-semibold">
                            {{ $club->students_count }} members
                        </span>
                    </div>
                    @empty
                    <p class="py-3 text-slate-400">No clubs launched yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Right Card: Live Campus Broadcast -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-xs space-y-4">
            <div class="flex items-center gap-2.5">
                <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="bi bi-broadcast"></i>
                </span>
                <div>
                    <h2 class="text-sm font-bold text-slate-900">Live Campus Broadcast</h2>
                    <p class="text-[11px] text-slate-500">Publish a live embed stream to the Student Newsroom</p>
                </div>
            </div>

            <form action="{{ route('admin.streams.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hosting Club *</label>
                    <select name="club_id" required class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                        <option value="">-- Select Hosting Club --</option>
                        @foreach($clubs as $club)
                        <option value="{{ $club->id }}">{{ $club->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Broadcast Title *</label>
                    <input type="text" name="title" required placeholder="e.g., Friday Science & Coding Showcase"
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Stream Embed URL *</label>
                    <input type="url" name="stream_url" required placeholder="https://www.youtube.com/embed/..."
                        class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-200 focus:border-indigo-500 focus:outline-none">
                </div>
                <button type="submit" class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-xl transition">
                    Go Live Now
                </button>
            </form>

            <!-- Active Live Streams -->
            <div class="pt-4 border-t border-slate-100 space-y-2">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Currently Live</span>
                @forelse($liveStreams as $stream)
                <div class="p-3 rounded-xl bg-rose-50/70 border border-rose-200 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-bold text-rose-900">{{ $stream->title }}</p>
                        <p class="text-[11px] text-rose-700">{{ $stream->club->name ?? 'Campus Club' }}</p>
                    </div>
                    <form action="{{ route('admin.streams.end', $stream->id) }}" method="POST">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="px-3 py-1 bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold rounded-lg">
                            End Stream
                        </button>
                    </form>
                </div>
                @empty
                <p class="text-xs text-slate-400 py-2">No live broadcasts active right now.</p>
                @endforelse
            </div>
        </div>
    </div>

</x-portal-layout>