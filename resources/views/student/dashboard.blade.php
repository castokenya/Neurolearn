<x-student-layout title="My Home – NeuroLearn" :pageTitle="'Hi, ' . $student->first_name . '! 👋'">
    @push('head')
    <style>
        .home-dashboard { display: grid; gap: 1rem; }
        .home-hero {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 1.5rem;
            overflow: hidden;
            padding: clamp(1.3rem, 3vw, 2rem);
            border: 0;
            background: linear-gradient(125deg, #315c43, #4a7c59 53%, #587f9b);
            color: #fff;
        }
        .home-hero::after {
            position: absolute;
            top: -5rem;
            right: 15%;
            width: 18rem;
            height: 18rem;
            border: 1px solid rgb(255 255 255 / 15%);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }
        .home-hero-copy,.home-hero-score { position: relative; z-index: 1; }
        .home-hero-copy h2 { margin: 0; font-size: clamp(1.4rem, 3vw, 2rem); font-weight: 800; letter-spacing: -.035em; }
        .home-hero-copy p { margin: .4rem 0 0; color: rgb(255 255 255 / 84%); font-size: .92rem; }
        .home-hero-tags { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: 1rem; }
        .home-hero-tag { padding: .3rem .65rem; border: 1px solid rgb(255 255 255 / 24%); border-radius: 999px; background: rgb(255 255 255 / 12%); color: #fff; font-size: .74rem; font-weight: 650; }
        .home-hero-score { min-width: 7rem; text-align: center; }
        .home-hero-score strong { display: block; font-size: 2rem; line-height: 1.1; }
        .home-hero-score span { display: block; margin-top: .3rem; color: rgb(255 255 255 / 82%); font-size: .75rem; }
        .home-stat-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; }
        .home-stat { display: flex; min-width: 0; align-items: center; gap: .8rem; padding: 1rem; }
        .home-stat-icon { display: grid; width: 2.65rem; height: 2.65rem; flex: 0 0 2.65rem; place-items: center; border-radius: .85rem; background: var(--nl-primary-lt); color: var(--nl-primary); font-size: 1.1rem; }
        .home-stat-icon.blue { background: var(--nl-accent-lt); color: #365f77; }
        .home-stat-icon.amber { background: var(--nl-amber-lt); color: var(--nl-amber); }
        .home-stat-value { color: var(--nl-text); font-size: 1.2rem; font-weight: 800; line-height: 1.2; }
        .home-stat-label { margin-top: .18rem; color: var(--nl-muted); font-size: .74rem; }
        .home-main-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(16rem, .85fr); gap: 1rem; }
        .home-section-title { display: flex; align-items: flex-start; gap: .7rem; margin-bottom: 1rem; }
        .home-section-title h3 { margin: 0; font-size: 1rem; font-weight: 750; }
        .home-section-title p { margin: .2rem 0 0; color: var(--nl-muted); font-size: .78rem; }
        .home-progress-list { display: grid; gap: 1rem; }
        .home-progress-head { display: flex; justify-content: space-between; gap: .75rem; margin-bottom: .4rem; color: var(--nl-text); font-size: .8rem; font-weight: 650; }
        .home-progress-head span:last-child { color: var(--nl-muted); font-variant-numeric: tabular-nums; }
        .home-progress-track { height: .6rem; overflow: hidden; border-radius: 99px; background: #e8ece8; }
        .home-progress-fill { height: 100%; border-radius: inherit; background: linear-gradient(90deg, #4a7c59, #6b8cae); }
        .home-progress-fill.amber { background: linear-gradient(90deg, #c97d2e, #e6b56c); }
        .home-win-list { display: grid; gap: .6rem; margin: 0; padding: 0; list-style: none; }
        .home-win-list li { display: flex; align-items: flex-start; gap: .65rem; padding: .65rem; border-radius: .7rem; background: #f5f7f4; color: var(--nl-text); font-size: .8rem; }
        .home-win-list i { margin-top: .1rem; color: var(--nl-primary); }
        .home-checkin-actions { display: grid; gap: .55rem; }
        .home-checkin-button { display: flex; width: 100%; align-items: center; gap: .7rem; padding: .75rem .85rem; border: 1.5px solid var(--nl-border); border-radius: .8rem; background: var(--nl-surface); color: var(--nl-text); cursor: pointer; text-align: left; }
        .home-checkin-button:hover,.home-checkin-button.selected { border-color: var(--nl-primary); background: var(--nl-primary-lt); }
        .home-checkin-button:focus-visible { outline: 3px solid #6b8cae; outline-offset: 2px; }
        .home-checkin-emoji { font-size: 1.4rem; }
        .home-checkin-button strong { display: block; font-size: .83rem; }
        .home-checkin-button small { display: block; margin-top: .12rem; color: var(--nl-muted); font-size: .74rem; }
        .home-card-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .85rem; }
        .home-card { display: flex; min-width: 0; flex-direction: column; padding: 1rem; }
        .home-card-heading { display: flex; align-items: center; gap: .55rem; margin-bottom: .75rem; color: var(--nl-text); font-size: .9rem; font-weight: 750; }
        .home-card-heading > i { color: var(--nl-primary); font-size: 1.1rem; }
        .home-card-list { display: grid; align-content: start; gap: .45rem; flex: 1; }
        .home-card-link { display: flex; min-width: 0; align-items: center; gap: .6rem; padding: .65rem; border-radius: .7rem; background: #f5f7f4; color: var(--nl-text); text-decoration: none; }
        .home-card-link:hover { background: var(--nl-primary-lt); color: var(--nl-primary); }
        .home-card-link > i:first-child { color: var(--nl-primary); }
        .home-card-link-copy { min-width: 0; flex: 1; }
        .home-card-link-copy strong { display: block; overflow: hidden; font-size: .8rem; text-overflow: ellipsis; white-space: nowrap; }
        .home-card-link-copy small { display: block; color: var(--nl-muted); font-size: .72rem; }
        .home-empty { display: grid; min-height: 6rem; place-items: center; padding: .8rem; color: var(--nl-muted); font-size: .79rem; text-align: center; }
        .home-card-footer { display: inline-flex; align-items: center; justify-content: center; gap: .35rem; margin-top: .8rem; padding-top: .65rem; border-top: 1px solid var(--nl-border); color: var(--nl-primary); font-size: .78rem; font-weight: 700; text-decoration: none; }
        .home-card-footer:hover { color: #2d5a3d; }
        @media (max-width: 767.98px) {
            .home-hero { grid-template-columns: minmax(0, 1fr); }
            .home-hero-score { display: flex; align-items: baseline; gap: .45rem; text-align: left; }
            .home-hero-score strong { font-size: 1.5rem; }
            .home-hero-score span { margin-top: 0; }
            .home-main-grid { grid-template-columns: minmax(0, 1fr); }
            .home-card-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 520px) {
            .home-stat-grid,.home-card-grid { grid-template-columns: minmax(0, 1fr); }
            .home-stat { padding: .8rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .home-dashboard *, .home-dashboard *::before, .home-dashboard *::after { transition-duration: .01ms !important; }
        }
    </style>
    @endpush

    <div class="home-dashboard">
        <section class="nl-card home-hero" aria-labelledby="student-welcome-title">
            <div class="home-hero-copy">
                <h2 id="student-welcome-title">Hi, {{ $student->first_name }}. Ready for today?</h2>
                <p>Your learning space is here for you. Choose a next step that feels right.</p>
                <div class="home-hero-tags">
                    <span class="home-hero-tag"><i class="bi bi-mortarboard-fill me-1" aria-hidden="true"></i>{{ $student->schoolClass->name ?? 'Your learning group' }}</span>
                    <span class="home-hero-tag"><i class="bi bi-signpost-split-fill me-1" aria-hidden="true"></i>{{ $student->kid_track_label }}</span>
                    @if($student->age)
                        <span class="home-hero-tag">{{ $student->age_group }}</span>
                    @endif
                </div>
            </div>
            <div class="home-hero-score" aria-label="{{ number_format($student->points ?? 0) }} experience points earned">
                <strong>{{ number_format($student->points ?? 0) }}</strong>
                <span><i class="bi bi-lightning-fill" aria-hidden="true"></i> experience points</span>
            </div>
        </section>

        <section class="home-stat-grid" aria-label="Your learning at a glance">
            <article class="nl-card home-stat">
                <span class="home-stat-icon"><i class="bi bi-check2-square" aria-hidden="true"></i></span>
                <div>
                    <div class="home-stat-value">{{ $completedActivityCount }} / {{ $activityCount }}</div>
                    <div class="home-stat-label">Class activities completed</div>
                </div>
            </article>
            <article class="nl-card home-stat">
                <span class="home-stat-icon blue"><i class="bi bi-flag-fill" aria-hidden="true"></i></span>
                <div>
                    <div class="home-stat-value">{{ $completedGoalCount }} / {{ $goalCount }}</div>
                    <div class="home-stat-label">Learning goals reached</div>
                </div>
            </article>
            <article class="nl-card home-stat">
                <span class="home-stat-icon amber"><i class="bi bi-fire" aria-hidden="true"></i></span>
                <div>
                    <div class="home-stat-value">{{ $student->streak_days ?? 0 }} {{ ($student->streak_days ?? 0) === 1 ? 'day' : 'days' }}</div>
                    <div class="home-stat-label">Your learning streak</div>
                </div>
            </article>
        </section>

        <div class="home-main-grid">
            <section class="nl-card" aria-labelledby="checkin-title">
                <div class="home-section-title">
                    <span class="home-stat-icon amber"><i class="bi bi-heart-pulse-fill" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="checkin-title">How is your energy today?</h3>
                        <p>There is no wrong answer. Let your teacher know what would help.</p>
                    </div>
                </div>

                @if($todayCheckIn)
                    <div class="nl-alert-info mb-3" role="status">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        Check-in saved: <strong>{{ match($todayCheckIn->energy_battery) {
                            '100%' => 'Full energy',
                            '60%' => 'Steady',
                            'low_battery' => 'Need a quiet break',
                            default => $todayCheckIn->energy_battery,
                        } }}</strong>. You can update it if things have changed.
                    </div>
                @endif

                <form method="POST" action="{{ route('student.check-in') }}" id="checkin-form">
                    @csrf
                    <input type="hidden" name="energy" id="energy-value" value="{{ $todayCheckIn?->energy_battery ?? '' }}">
                    <div class="home-checkin-actions">
                        <button type="button" class="home-checkin-button {{ $todayCheckIn?->energy_battery === '100%' ? 'selected' : '' }}"
                            aria-pressed="{{ $todayCheckIn?->energy_battery === '100%' ? 'true' : 'false' }}" onclick="pickEnergy('100%', this)">
                            <span class="home-checkin-emoji" aria-hidden="true">🌟</span>
                            <span><strong>Full energy</strong><small>I feel ready to learn.</small></span>
                        </button>
                        <button type="button" class="home-checkin-button {{ $todayCheckIn?->energy_battery === '60%' ? 'selected' : '' }}"
                            aria-pressed="{{ $todayCheckIn?->energy_battery === '60%' ? 'true' : 'false' }}" onclick="pickEnergy('60%', this)">
                            <span class="home-checkin-emoji" aria-hidden="true">💚</span>
                            <span><strong>Steady</strong><small>I am taking it one step at a time.</small></span>
                        </button>
                        <button type="button" class="home-checkin-button {{ $todayCheckIn?->energy_battery === 'low_battery' ? 'selected' : '' }}"
                            aria-pressed="{{ $todayCheckIn?->energy_battery === 'low_battery' ? 'true' : 'false' }}" onclick="pickEnergy('low_battery', this)">
                            <span class="home-checkin-emoji" aria-hidden="true">🌙</span>
                            <span><strong>Quiet break</strong><small>I could use some calm time.</small></span>
                        </button>
                    </div>
                    <button type="submit" id="checkin-submit" class="btn mt-3 d-none"
                        style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;padding:.65rem 1.1rem">
                        <i class="bi bi-check-circle me-1" aria-hidden="true"></i>Save my check-in
                    </button>
                </form>
            </section>

            <section class="nl-card" aria-labelledby="progress-title">
                <div class="home-section-title">
                    <span class="home-stat-icon blue"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i></span>
                    <div>
                        <h3 id="progress-title">Your progress</h3>
                        <p>Small steps add up. Here is what you have been working on.</p>
                    </div>
                </div>
                <div class="home-progress-list">
                    <div>
                        <div class="home-progress-head">
                            <span>Class activities</span>
                            <span>{{ $completedActivityCount }} of {{ $activityCount }}</span>
                        </div>
                        <div class="home-progress-track" role="progressbar"
                            aria-label="Class activities completed"
                            aria-valuenow="{{ $activityCompletionRate }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="home-progress-fill" style="width:{{ $activityCompletionRate }}%"></div>
                        </div>
                    </div>
                    <div>
                        <div class="home-progress-head">
                            <span>Learning goals</span>
                            <span>{{ $completedGoalCount }} of {{ $goalCount }} reached</span>
                        </div>
                        @php($goalCompletionRate = $goalCount > 0 ? (int) round(($completedGoalCount / $goalCount) * 100) : 0)
                        <div class="home-progress-track" role="progressbar"
                            aria-label="Learning goals reached"
                            aria-valuenow="{{ $goalCompletionRate }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="home-progress-fill amber" style="width:{{ $goalCompletionRate }}%"></div>
                        </div>
                    </div>
                </div>
                <h3 class="mt-4 mb-2" style="font-size:.88rem;font-weight:750">Your recent wins</h3>
                <ul class="home-win-list">
                    @if($completedActivityCount > 0)
                        <li><i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>You have completed {{ $completedActivityCount }} {{ $completedActivityCount === 1 ? 'activity' : 'activities' }}. Nice work!</span></li>
                    @else
                        <li><i class="bi bi-stars" aria-hidden="true"></i><span>Your first completed activity will show up here when you are ready.</span></li>
                    @endif
                    @if($completedGoalCount > 0)
                        <li><i class="bi bi-award-fill" aria-hidden="true"></i><span>You have reached {{ $completedGoalCount }} {{ $completedGoalCount === 1 ? 'learning goal' : 'learning goals' }}.</span></li>
                    @else
                        <li><i class="bi bi-flag-fill" aria-hidden="true"></i><span>Your learning goals are here to guide you, one step at a time.</span></li>
                    @endif
                </ul>
            </section>
        </div>

        <section aria-labelledby="next-steps-title">
            <div class="home-section-title">
                <span class="home-stat-icon"><i class="bi bi-compass-fill" aria-hidden="true"></i></span>
                <div>
                    <h3 id="next-steps-title">Your next steps</h3>
                    <p>Pick something to learn, practice, or explore.</p>
                </div>
            </div>

            <div class="home-card-grid">
                <article class="nl-card home-card">
                    <h4 class="home-card-heading"><i class="bi bi-pencil-square" aria-hidden="true"></i>My exams</h4>
                    <div class="home-card-list">
                        @forelse($pendingExams as $exam)
                            <a class="home-card-link" href="{{ route('student.exam.take', $exam) }}">
                                <i class="bi bi-file-earmark-text" aria-hidden="true"></i>
                                <span class="home-card-link-copy"><strong>{{ $exam->title }}</strong><small>{{ $exam->schoolClass?->name ?? 'Your class' }}</small></span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @empty
                            <p class="home-empty"><span><i class="bi bi-check2-all d-block fs-4 text-success" aria-hidden="true"></i>No exams waiting right now.</span></p>
                        @endforelse
                    </div>
                    <a class="home-card-footer" href="{{ route('student.exams') }}">See all exams <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </article>

                <article class="nl-card home-card">
                    <h4 class="home-card-heading"><i class="bi bi-stars" aria-hidden="true"></i>Support activities</h4>
                    <div class="home-card-list">
                        @forelse($pendingActivities as $activity)
                            <a class="home-card-link" href="{{ route('student.activities') }}">
                                <i class="bi bi-bookmark-star-fill" aria-hidden="true"></i>
                                <span class="home-card-link-copy"><strong>{{ $activity->title }}</strong><small>Earn {{ $activity->xp_reward }} XP</small></span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @empty
                            <p class="home-empty"><span><i class="bi bi-emoji-smile-fill d-block fs-4" style="color:#c97d2e" aria-hidden="true"></i>No activities waiting right now.</span></p>
                        @endforelse
                    </div>
                    <a class="home-card-footer" href="{{ route('student.activities') }}">Explore activities <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </article>

                <article class="nl-card home-card">
                    <h4 class="home-card-heading"><i class="bi bi-controller" aria-hidden="true"></i>Game &amp; puzzle clubs</h4>
                    <div class="home-card-list">
                        @forelse($activeClubChallenges as $challenge)
                            <a class="home-card-link" href="{{ route('student.clubs.show', $challenge->club_id) }}">
                                <i class="bi bi-puzzle-fill" aria-hidden="true"></i>
                                <span class="home-card-link-copy"><strong>{{ $challenge->title }}</strong><small>Earn {{ $challenge->xp_reward }} XP</small></span>
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @empty
                            <p class="home-empty"><span><i class="bi bi-controller d-block fs-4" style="color:#4a7c59" aria-hidden="true"></i>Join a club to find a puzzle.</span></p>
                        @endforelse
                    </div>
                    <a class="home-card-footer" href="{{ route('student.clubs') }}">Explore clubs <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </article>
            </div>
        </section>
    </div>

    @push('scripts')
    <script>
        const INITIAL_ENERGY = @json($todayCheckIn?->energy_battery ?? '');

        function pickEnergy(value, button) {
            document.getElementById('energy-value').value = value;
            document.querySelectorAll('.home-checkin-button').forEach((choice) => {
                choice.classList.remove('selected');
                choice.setAttribute('aria-pressed', 'false');
            });
            button.classList.add('selected');
            button.setAttribute('aria-pressed', 'true');

            const submitButton = document.getElementById('checkin-submit');
            submitButton.classList.toggle('d-none', value === INITIAL_ENERGY);
        }
    </script>
    @endpush
</x-student-layout>
