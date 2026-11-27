<x-student-layout title="Support Activities – NeuroLearn" pageTitle="Support Activities ⭐">

    <section class="nl-card mb-4" aria-labelledby="chess-practice-title">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div>
                <h2 id="chess-practice-title" class="fw-bold mb-1" style="font-size:1.05rem">
                    <i class="bi bi-grid-3x3-gap-fill me-1" style="color:#4a7c59"></i>
                    Chess Practice
                </h2>
                <p class="mb-2" style="font-size:.86rem;color:#6b7a6c">
                    Practice one move at a time. There is no timer, score, or penalty for trying a different move.
                </p>
                <button type="button" class="btn-read-aloud"
                    onclick="speakText(document.getElementById('chess-instructions').innerText, this)">
                    <i class="bi bi-volume-up-fill"></i> Read steps aloud
                </button>
            </div>
            <div class="d-flex gap-2">
                <button type="button" id="chess-undo" class="btn btn-sm"
                    style="background:#e8eff7;color:#2d4a6a;border-radius:10px;font-weight:600">
                    Undo last move
                </button>
                <button type="button" id="chess-reset" class="btn btn-sm"
                    style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;font-weight:600">
                    Start a new game
                </button>
            </div>
        </div>

        <div id="chess-instructions" class="rounded-3 p-3 mb-3"
            style="background:#f5f6f2;color:#374151;font-size:.86rem;line-height:1.7">
            <strong>Three steps:</strong>
            <ol class="mb-0 mt-1 ps-4">
                <li>Choose a piece that matches the turn shown below the board, then choose a highlighted square.</li>
                <li>With a keyboard, use the arrow keys to move and Enter or Space to select a square.</li>
                <li>Read the next step. You can undo a move or start again at any time.</li>
            </ol>
        </div>

        <div class="chess-practice-wrap">
            <div id="chess-board" class="chess-practice-board" role="grid"
                aria-label="Chess board. Use the arrow keys to move between squares."
                aria-describedby="chess-instructions">
            </div>
        </div>
        <p id="chess-status" class="mb-0 mt-3 rounded-3 p-3" role="status" aria-live="polite"
            style="background:#e8eff7;color:#2d4a6a;font-size:.88rem">
            Step 1: White to move. Choose a white piece.
        </p>
        <p class="mb-0 mt-2" style="font-size:.75rem;color:#6b7a6c">
            Pawns promote to a queen automatically. You can play both sides or stop whenever you want.
        </p>
    </section>

    <p class="mb-4" style="font-size:.88rem;color:#6b7a6c">
        These activities are made just for you. Work through each one at your own pace.
        Mark it done when you finish to earn XP!
    </p>

    @if($grouped->isEmpty())
    <div class="nl-card text-center py-5">
        <i class="bi bi-stars fs-1 d-block mb-3" style="color:#c97d2e;opacity:.5"></i>
        <h4 class="fw-bold">No activities yet</h4>
        <p style="color:#6b7a6c;font-size:.88rem">Your teacher has not added any activities yet. Check back soon!</p>
    </div>
    @endif

    @foreach($grouped as $pillar => $acts)
    <div class="mb-5">
        {{-- Pillar header --}}
        <div class="d-flex align-items-center gap-2 mb-3">
            @php
                $icon = $acts->first()?->pillar_icon ?? 'bi-bookmark-fill';
            @endphp
            <i class="bi {{ $icon }} fs-5" style="color:#4a7c59"></i>
            <h3 class="fw-bold mb-0" style="font-size:1rem">{{ $pillar }}</h3>
            <span class="badge ms-auto rounded-pill" style="background:#e8f2eb;color:#2d6a4f;font-size:.74rem">
                {{ $acts->where('is_completed', true)->count() }} / {{ $acts->count() }} done
            </span>
        </div>

        @foreach($acts as $act)
        <div class="nl-card mb-3 {{ $act->is_completed ? '' : '' }}" style="{{ $act->is_completed ? 'opacity:.7' : '' }}">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        @if($act->is_completed)
                        <i class="bi bi-check-circle-fill text-success"></i>
                        @else
                        <i class="bi bi-circle" style="color:#c97d2e"></i>
                        @endif
                        <h4 class="fw-bold mb-0" style="font-size:.92rem">{{ $act->title }}</h4>
                    </div>

                    @if($act->literal_instructions)
                    <div class="mb-2">
                        <div class="d-flex align-items-center gap-2 mb-1">
                            <span class="fw-semibold" style="font-size:.8rem;color:#6b7a6c">
                                <i class="bi bi-lightbulb me-1"></i>How to Do This
                            </span>
                            <button class="btn-read-aloud"
                                onclick="speakText(document.getElementById('act-inst-{{ $act->id }}').innerText, this)">
                                <i class="bi bi-volume-up-fill"></i> Read Aloud
                            </button>
                        </div>
                        <div id="act-inst-{{ $act->id }}"
                            style="font-size:.83rem;color:#374151;line-height:1.75;background:#f5f6f2;padding:.75rem 1rem;border-radius:10px">
                            {!! nl2br(e($act->literal_instructions)) !!}
                        </div>
                    </div>
                    @endif

                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge" style="background:#e8eff7;color:#2d4a6a;font-size:.73rem">
                            ⚡ +{{ $act->xp_reward }} XP
                        </span>
                        @if($act->due_date)
                        <span class="badge" style="background:#fdf2e3;color:#c97d2e;font-size:.73rem">
                            <i class="bi bi-calendar me-1"></i>Due {{ $act->due_date->format('d M') }}
                        </span>
                        @endif
                    </div>
                </div>

                <div class="text-end">
                    @if($act->is_completed)
                    <span class="badge" style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;padding:.4rem .9rem;font-size:.8rem">
                        <i class="bi bi-patch-check-fill me-1"></i> Done!
                    </span>
                    @else
                    <form method="POST" action="{{ route('student.activities.complete', $act) }}">
                        @csrf
                        <button type="submit"
                            class="btn btn-sm"
                            style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;font-size:.82rem">
                            <i class="bi bi-check2 me-1"></i> Mark Complete
                        </button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endforeach

    <style>
        .chess-practice-wrap {
            width: min(100%, 520px);
            margin-inline: auto;
        }

        .chess-practice-board {
            display: flex;
            flex-direction: column;
            aspect-ratio: 1;
            overflow: hidden;
            border: 2px solid #53675a;
            border-radius: 10px;
        }

        .chess-practice-row {
            display: grid;
            grid-template-columns: repeat(8, minmax(0, 1fr));
            flex: 1;
            min-height: 0;
        }

        .chess-square {
            display: grid;
            place-items: center;
            position: relative;
            min-width: 0;
            border: 0;
            padding: 0;
            font-size: clamp(1.45rem, 8vw, 3.2rem);
            line-height: 1;
            cursor: pointer;
        }

        .chess-square:focus-visible {
            z-index: 1;
            outline: 4px solid #155e75;
            outline-offset: -4px;
        }

        .chess-square.is-selected {
            box-shadow: inset 0 0 0 4px #155e75;
        }

        .chess-square.is-legal::after {
            content: '';
            position: absolute;
            width: 22%;
            height: 22%;
            border-radius: 50%;
            background: #34745a;
            opacity: .8;
        }

        .chess-square.has-piece.is-legal::after {
            width: 86%;
            height: 86%;
            border: 4px solid #34745a;
            background: transparent;
        }

        @media (prefers-reduced-motion: reduce) {
            .chess-square { transition: none !important; }
        }
    </style>

    @push('scripts')
    @vite('resources/js/chess-practice.js')
    @endpush

</x-student-layout>
