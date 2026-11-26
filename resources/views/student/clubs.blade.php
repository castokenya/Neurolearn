<x-student-layout title="Game Clubs – NeuroLearn" pageTitle="Interest Clubs 🏆">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <p class="mb-0" style="font-size:.88rem;color:#6b7a6c">
            Find a club you like and join to earn XP, solve puzzles, and meet friends!
        </p>
        <a href="{{ route('student.gazette.index') }}" class="btn btn-sm"
            style="background:#e8eff7;color:#2d4a6a;border-radius:10px;font-weight:600">
            <i class="bi bi-newspaper me-1"></i> School Gazette
        </a>
    </div>

        <div class="row g-4">
            @forelse($clubs as $club)
            <div class="col-12 col-md-6 col-lg-4">
                <div class="nl-card h-100 d-flex flex-column">
                    <div class="d-flex align-items-center gap-3 mb-2">
                        <div style="width:46px;height:46px;border-radius:12px;background:#e8f2eb;
                            display:grid;place-items:center;font-size:1.5rem;color:#4a7c59">
                            <i class="bi {{ $club->icon ?? 'bi-people-fill' }}"></i>
                        </div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-bold text-truncate" style="font-size:.92rem">{{ $club->name }}</div>
                            <div style="font-size:.74rem;color:#6b7a6c">{{ $club->category }}</div>
                        </div>
                        @if($club->is_member)
                        <span class="badge" style="background:#e8f2eb;color:#2d6a4f;font-size:.7rem">Member ✓</span>
                        @endif
                    </div>

                    <p class="flex-grow-1" style="font-size:.82rem;color:#374151;line-height:1.6">
                        {{ Str::limit($club->description, 110) }}
                    </p>

                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <span class="badge" style="background:#fdf2e3;color:#c97d2e;font-size:.72rem">
                            ⚡ +{{ $club->xp_bonus }} XP bonus
                        </span>
                        <span class="badge" style="background:#e8eff7;color:#2d4a6a;font-size:.72rem">
                            <i class="bi bi-people me-1"></i>{{ $club->member_count }} member{{ $club->member_count !== 1 ? 's' : '' }}
                        </span>
                        @if($club->streams->count())
                        <span class="badge" style="background:#fde8e8;color:#991b1b;font-size:.72rem">
                            <i class="bi bi-broadcast me-1"></i> Live Now!
                        </span>
                        @endif
                    </div>

                    <div class="d-flex gap-2 mt-3">
                        <a href="{{ route('student.clubs.show', $club) }}"
                            class="btn btn-sm flex-grow-1"
                            style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;font-weight:600;font-size:.8rem">
                            <i class="bi bi-arrow-right-circle me-1"></i> Enter Club
                        </a>
                        @if(!$club->is_member)
                        <form method="POST" action="{{ route('student.clubs.join', $club) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm"
                                style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;font-size:.8rem">
                                Join
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12">
                <div class="nl-card text-center py-5">
                    <i class="bi bi-people fs-1 d-block mb-3" style="opacity:.4;color:#4a7c59"></i>
                    <h4 class="fw-bold">No clubs yet</h4>
                    <p style="color:#6b7a6c;font-size:.88rem">Ask your teacher to set up interest clubs!</p>
                </div>
            </div>
            @endforelse
        </div>
</x-student-layout>
