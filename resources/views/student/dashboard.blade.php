<x-student-layout title="My Home – NeuroLearn" :pageTitle="'Hi, ' . $student->first_name . '! 👋'">

    {{-- ── Hero Welcome Row ──────────────────────────────────────────────── --}}
    <div class="nl-card mb-4" style="background:linear-gradient(135deg,#4a7c59 0%,#6b8cae 100%);color:#fff;border:none">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h2 class="fw-bold mb-1" style="font-size:1.35rem">
                    Hi, {{ $student->first_name }}! Ready to learn today? 🌟
                </h2>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <span class="badge rounded-pill" style="background:rgba(255,255,255,.25);font-size:.78rem;padding:.4rem .85rem">
                        <i class="bi bi-mortarboard-fill me-1"></i>
                        {{ $student->schoolClass->name ?? 'Class Not Set' }}
                    </span>
                    <span class="badge rounded-pill" style="background:rgba(255,255,255,.25);font-size:.78rem;padding:.4rem .85rem">
                        <i class="bi bi-map-fill me-1"></i>
                        {{ $student->kid_track_label }}
                    </span>
                    <span class="badge rounded-pill" style="background:rgba(255,255,255,.25);font-size:.78rem;padding:.4rem .85rem">
                        <i class="bi bi-people me-1"></i>
                        {{ $student->age_group }}
                    </span>
                </div>
            </div>
            <div class="text-end">
                <div style="font-size:2rem;font-weight:800;line-height:1">{{ number_format($student->points ?? 0) }}</div>
                <div style="font-size:.78rem;opacity:.85">XP Points ⚡</div>
                <div class="mt-1" style="font-size:.8rem;opacity:.85">🔥 {{ $student->streak_days ?? 0 }} day streak</div>
            </div>
        </div>
    </div>

    {{-- ── Daily Energy Check-In ──────────────────────────────────────────── --}}
    <div class="nl-card mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h3 class="fw-bold mb-0" style="font-size:1rem">
                    <i class="bi bi-battery-charging me-2" style="color:#4a7c59"></i>
                    How is your energy today?
                </h3>
                <p class="mb-0 mt-1" style="font-size:.82rem;color:#6b7a6c">
                    Tap one of the buttons below so your teacher knows how you are feeling.
                </p>
            </div>
            @if($todayCheckIn)
            <span class="badge rounded-pill" style="background:#e8f2eb;color:#2d6a4f;font-size:.75rem">
                ✓ Done today
            </span>
            @endif
        </div>

        @if($todayCheckIn)
        <div class="nl-alert-info mb-3">
            <i class="bi bi-info-circle me-1"></i>
            You checked in as <strong>{{ match($todayCheckIn->energy_battery) {
                '100%'        => '100% Full Energy 🌟',
                '60%'         => '60% Steady 💚',
                'low_battery' => 'Low Battery — Need a Quiet Break 🌙',
                default       => $todayCheckIn->energy_battery,
            } }}</strong> today.
            You can update it if things have changed.
        </div>
        @endif

        <form method="POST" action="{{ route('student.check-in') }}" id="checkin-form">
            @csrf
            <input type="hidden" name="energy" id="energy-value" value="{{ $todayCheckIn?->energy_battery ?? '' }}">
            <div class="d-flex flex-column gap-2">
                <button type="button"
                    class="energy-btn {{ ($todayCheckIn?->energy_battery === '100%') ? 'selected' : '' }}"
                    onclick="pickEnergy('100%', this)">
                    <span style="font-size:1.5rem">🌟</span>
                    <span>
                        <strong>100% Full Energy</strong>
                        <small class="d-block" style="color:#6b7a6c;font-weight:400">I feel great and ready to go!</small>
                    </span>
                </button>
                <button type="button"
                    class="energy-btn {{ ($todayCheckIn?->energy_battery === '60%') ? 'selected' : '' }}"
                    onclick="pickEnergy('60%', this)">
                    <span style="font-size:1.5rem">💚</span>
                    <span>
                        <strong>60% Steady</strong>
                        <small class="d-block" style="color:#6b7a6c;font-weight:400">I am okay, taking it one step at a time.</small>
                    </span>
                </button>
                <button type="button"
                    class="energy-btn {{ ($todayCheckIn?->energy_battery === 'low_battery') ? 'selected' : '' }}"
                    onclick="pickEnergy('low_battery', this)">
                    <span style="font-size:1.5rem">🌙</span>
                    <span>
                        <strong>Low Battery — Need a Quiet Break</strong>
                        <small class="d-block" style="color:#6b7a6c;font-weight:400">I need some calm time today.</small>
                    </span>
                </button>
            </div>
            <button type="submit" id="checkin-submit" class="btn mt-3 d-none"
                style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;padding:.65rem 1.4rem">
                <i class="bi bi-check-circle me-1"></i> Save my energy check-in
            </button>
        </form>
    </div>

    {{-- ── Quick Cards Row ────────────────────────────────────────────────── --}}
    <div class="row g-4">

        {{-- Pending Exams --}}
        <div class="col-12 col-md-4">
            <div class="nl-card h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-pencil-square fs-5" style="color:#6b8cae"></i>
                    <strong style="font-size:.9rem">My Exams</strong>
                    @if($pendingExams->count())
                    <span class="badge rounded-pill ms-auto" style="background:#e8eff7;color:#2d4a6a">
                        {{ $pendingExams->count() }} waiting
                    </span>
                    @endif
                </div>

                <div class="flex-grow-1">
                    @forelse($pendingExams as $exam)
                    <a href="{{ route('student.exam.take', $exam) }}"
                        class="d-flex align-items-center gap-3 p-2 rounded-3 text-decoration-none mb-2"
                        style="background:#f5f6f2;color:inherit">
                        <i class="bi bi-file-earmark-text fs-5" style="color:#6b8cae"></i>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate" style="font-size:.84rem">{{ $exam->title }}</div>
                            <div style="font-size:.74rem;color:#6b7a6c">{{ $exam->schoolClass?->name ?? 'Your Class' }}</div>
                        </div>
                        <i class="bi bi-arrow-right-circle" style="color:#6b8cae"></i>
                    </a>
                    @empty
                    <div class="text-center py-3" style="color:#9ca3af;font-size:.85rem">
                        <i class="bi bi-check2-all fs-4 d-block mb-1 text-success"></i>
                        No exams waiting right now. Great job! 🎉
                    </div>
                    @endforelse
                </div>

                <a href="{{ route('student.exams') }}" class="d-block mt-2 text-center"
                    style="font-size:.78rem;color:#4a7c59;text-decoration:none;font-weight:600">
                    See all exams →
                </a>
            </div>
        </div>

        {{-- Today's Activities --}}
        <div class="col-12 col-md-4">
            <div class="nl-card h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-stars fs-5" style="color:#c97d2e"></i>
                    <strong style="font-size:.9rem">Support Activities</strong>
                    @if($pendingActivities->count())
                    <span class="badge rounded-pill ms-auto" style="background:#fdf2e3;color:#c97d2e">
                        {{ $pendingActivities->count() }} to do
                    </span>
                    @endif
                </div>

                <div class="flex-grow-1">
                    @forelse($pendingActivities as $act)
                    <a href="{{ route('student.activities') }}"
                        class="d-flex align-items-center gap-3 p-2 rounded-3 text-decoration-none mb-2"
                        style="background:#f5f6f2;color:inherit">
                        <i class="bi bi-bookmark-fill" style="color:#c97d2e"></i>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate" style="font-size:.84rem">{{ $act->title }}</div>
                            <div style="font-size:.74rem;color:#6b7a6c">+{{ $act->xp_reward }} XP</div>
                        </div>
                        <i class="bi bi-arrow-right-circle" style="color:#c97d2e"></i>
                    </a>
                    @empty
                    <div class="text-center py-3" style="color:#9ca3af;font-size:.85rem">
                        <i class="bi bi-emoji-smile-fill fs-4 d-block mb-1" style="color:#c97d2e"></i>
                        All activities done for now! Well done!
                    </div>
                    @endforelse
                </div>

                <a href="{{ route('student.activities') }}" class="d-block mt-2 text-center"
                    style="font-size:.78rem;color:#4a7c59;text-decoration:none;font-weight:600">
                    See all activities →
                </a>
            </div>
        </div>

        {{-- Active Club Challenges --}}
        <div class="col-12 col-md-4">
            <div class="nl-card h-100 d-flex flex-column">
                <div class="d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-controller fs-5" style="color:#4a7c59"></i>
                    <strong style="font-size:.9rem">Game &amp; Puzzle Clubs</strong>
                </div>

                <div class="flex-grow-1">
                    @forelse($activeClubChallenges as $challenge)
                    <a href="{{ route('student.clubs.show', $challenge->club_id) }}"
                        class="d-flex align-items-center gap-3 p-2 rounded-3 text-decoration-none mb-2"
                        style="background:#f5f6f2;color:inherit">
                        <i class="bi bi-puzzle-fill" style="color:#4a7c59"></i>
                        <div class="flex-grow-1 min-w-0">
                            <div class="fw-semibold text-truncate" style="font-size:.84rem">{{ $challenge->title }}</div>
                            <div style="font-size:.74rem;color:#6b7a6c">+{{ $challenge->xp_reward }} XP</div>
                        </div>
                        <i class="bi bi-arrow-right-circle" style="color:#4a7c59"></i>
                    </a>
                    @empty
                    <div class="text-center py-3" style="color:#9ca3af;font-size:.85rem">
                        <i class="bi bi-controller fs-4 d-block mb-1" style="color:#4a7c59"></i>
                        Join a game club to play brain puzzles here!
                    </div>
                    @endforelse
                </div>

                <div class="d-flex justify-content-between align-items-center mt-2 pt-1">
                    <a href="{{ route('student.clubs') }}"
                        style="font-size:.78rem;color:#4a7c59;text-decoration:none;font-weight:600">
                        All game clubs →
                    </a>
                    @if(Route::has('student.gazette.index'))
                    <a href="{{ route('student.gazette.index') }}"
                        style="font-size:.78rem;color:#2d4a6a;text-decoration:none;font-weight:600">
                        <i class="bi bi-newspaper me-1"></i>Gazette →
                    </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
    <script>
        const INITIAL_ENERGY = @json($todayCheckIn?->energy_battery ?? '');

        function pickEnergy(val, btn) {
            document.getElementById('energy-value').value = val;
            document.querySelectorAll('.energy-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');

            const submitBtn = document.getElementById('checkin-submit');
            if (val !== INITIAL_ENERGY) {
                submitBtn.classList.remove('d-none');
            } else {
                submitBtn.classList.add('d-none');
            }
        }
    </script>
    @endpush

</x-student-layout>