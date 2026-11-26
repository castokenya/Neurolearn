<x-portal-layout title="Clubs & Broadcasts — Teacher" header="Learner Clubs & Live Campus Broadcasts">
    <div class="space-y-6">
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Club activity summary">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Participating Learners</span>
                <p class="text-2xl font-bold text-indigo-600 mt-1">{{ $stats['participating_learners'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Club Memberships</span>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $stats['club_memberships'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Published Posts</span>
                <p class="text-2xl font-bold text-emerald-600 mt-1">{{ $stats['published_posts'] }}</p>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-xs">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Active Live Broadcasts</span>
                <p class="text-2xl font-bold text-rose-600 mt-1">{{ $stats['active_broadcasts'] }}</p>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-rose-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-rose-100 bg-rose-50/50">
                <h2 class="text-sm font-bold text-rose-900 flex items-center gap-2">
                    <span class="inline-flex rounded-full h-2.5 w-2.5 bg-rose-600" aria-hidden="true"></span>
                    Live Campus Broadcasts
                </h2>
                <p class="text-xs text-rose-800/75 mt-1">Current broadcasts available across campus</p>
            </div>
            <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-3">
                @forelse($liveStreams as $stream)
                <article class="p-4 rounded-xl border border-rose-100 bg-rose-50/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-slate-900 truncate">{{ $stream->title }}</p>
                        <p class="text-xs text-slate-600 mt-1">{{ $stream->club->name ?? 'Campus Club' }}</p>
                    </div>
                    <a href="{{ $stream->stream_url }}" target="_blank" rel="noopener noreferrer"
                        class="shrink-0 inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition">
                        Open broadcast <i class="bi bi-box-arrow-up-right"></i>
                    </a>
                </article>
                @empty
                <p class="lg:col-span-2 py-4 text-center text-sm text-slate-500">No live campus broadcasts right now.</p>
                @endforelse
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Learner Club Memberships</h2>
                <p class="text-xs text-slate-500 mt-1">Clubs joined by learners in your assigned classes</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-200/70 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-6">Learner</th>
                            <th class="py-3 px-4">Class</th>
                            <th class="py-3 px-6">Club memberships</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $student)
                        <tr class="align-top hover:bg-slate-50/50">
                            <td class="py-4 px-6">
                                <p class="font-semibold text-slate-900">{{ $student->user->name ?? 'Learner' }}</p>
                                <p class="text-[11px] font-mono text-slate-400 mt-1">{{ $student->admission_number }}</p>
                            </td>
                            <td class="py-4 px-4 text-slate-600">{{ $student->schoolClass->name ?? 'Unassigned' }}</td>
                            <td class="py-3 px-6">
                                @forelse($student->clubs as $club)
                                <div class="py-2 {{ $loop->first ? '' : 'border-t border-slate-100' }}">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-semibold text-slate-900">{{ $club->name }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-semibold">{{ $club->pivot->role }}</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        {{ $club->meeting_schedule ?: 'Schedule not set' }}
                                        <span class="mx-1 text-slate-300">•</span>
                                        {{ $club->xp_bonus }} XP bonus
                                    </p>
                                </div>
                                @empty
                                <span class="text-slate-400">No club memberships</span>
                                @endforelse
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="py-8 text-center text-slate-500">No learners are assigned to your classes yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Recent Club & Journalism Posts</h2>
                <p class="text-xs text-slate-500 mt-1">Published posts written by learners in your assigned classes</p>
            </div>
            <div class="p-5 grid grid-cols-1 lg:grid-cols-2 gap-4">
                @forelse($recentPosts as $post)
                <article class="p-4 rounded-xl border border-slate-100 bg-slate-50/50">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 text-[10px] font-bold">{{ $post->category }}</span>
                        <time class="text-[11px] text-slate-400" datetime="{{ $post->created_at?->toIso8601String() }}">
                            {{ $post->created_at?->diffForHumans() }}
                        </time>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mt-3">{{ $post->title }}</h3>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ $post->student->user->name ?? 'Learner' }}
                        <span class="mx-1 text-slate-300">•</span>
                        {{ $post->club->name ?? 'Club' }}
                    </p>
                    <p class="text-xs leading-relaxed text-slate-700 mt-3">{{ \Illuminate\Support\Str::limit(strip_tags($post->content), 180) }}</p>
                </article>
                @empty
                <p class="lg:col-span-2 py-4 text-center text-sm text-slate-500">No published club posts from your learners yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</x-portal-layout>
