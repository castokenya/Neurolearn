<x-student-layout :title="$club->name . ' – NeuroLearn'" :pageTitle="$club->name">

    {{-- Top navigation back to Clubs & separate Gazette link --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <a href="{{ route('student.clubs') }}" class="btn btn-sm"
            style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;font-weight:600;font-size:.8rem">
            <i class="bi bi-arrow-left me-1"></i> All Game Clubs
        </a>
        <a href="{{ route('student.gazette.index') }}" class="btn btn-sm"
            style="background:#e8eff7;color:#2d4a6a;border-radius:10px;font-weight:600;font-size:.8rem">
            <i class="bi bi-newspaper me-1"></i> Open School Gazette
        </a>
    </div>

    {{-- Club header --}}
    <div class="nl-card mb-4" style="background:linear-gradient(135deg,#4a7c59 0%,#6b8cae 100%);color:#fff;border:none">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div style="width:56px;height:56px;border-radius:14px;background:rgba(255,255,255,.2);
                    display:grid;place-items:center;font-size:1.8rem;flex-shrink:0">
                    <i class="bi {{ $club->icon ?? 'bi-controller' }}"></i>
                </div>
                <div>
                    <h2 class="fw-bold mb-0" style="font-size:1.2rem">{{ $club->name }}</h2>
                    <div style="font-size:.82rem;opacity:.9">
                        {{ $club->category }} · {{ $club->students->count() }} player{{ $club->students->count() === 1 ? '' : 's' }}
                    </div>
                    @if($club->meeting_schedule)
                    <div style="font-size:.78rem;opacity:.85">
                        <i class="bi bi-calendar me-1"></i>{{ $club->meeting_schedule }}
                    </div>
                    @endif
                </div>
            </div>
            <div class="text-end">
                <div style="font-size:1.5rem;font-weight:800">+{{ $club->xp_bonus ?? 10 }}</div>
                <div style="font-size:.75rem;opacity:.85">XP Reward</div>
                @if(!$isMember)
                <form method="POST" action="{{ route('student.clubs.join', $club) }}" class="mt-2">
                    @csrf
                    <button type="submit"
                        class="btn btn-sm"
                        style="background:#fff;color:#4a7c59;border-radius:10px;font-weight:700;font-size:.82rem">
                        <i class="bi bi-plus-circle me-1"></i> Join Club
                    </button>
                </form>
                @else
                <span class="badge mt-2" style="background:rgba(255,255,255,.25);font-size:.75rem;padding:.4rem .9rem">
                    ✓ Club Member
                </span>
                @endif
            </div>
        </div>
        <p class="mt-3 mb-0" style="font-size:.88rem;opacity:.95;line-height:1.6">{{ $club->description }}</p>
    </div>

    {{-- Live Streams (only when active) --}}
    @if($club->relationLoaded('streams') && $club->streams->count())
    <div class="nl-card mb-4" style="border:2px solid #dc3545">
        <div class="d-flex align-items-center gap-2 mb-2">
            <span class="badge bg-danger">LIVE</span>
            <strong style="font-size:.9rem">Club Match / Session Stream</strong>
        </div>
        @foreach($club->streams as $stream)
        <div class="p-3 rounded-3 mb-2" style="background:#fde8e8">
            <div class="fw-semibold mb-1" style="font-size:.88rem">{{ $stream->title }}</div>
            <a href="{{ $stream->stream_url }}" target="_blank" rel="noopener noreferrer"
                class="btn btn-sm btn-danger" style="border-radius:10px;font-weight:600;font-size:.8rem">
                <i class="bi bi-camera-video-fill me-1"></i> Open Stream
            </a>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Playable Game & Puzzle Challenges --}}
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h3 class="fw-bold mb-0" style="font-size:1rem">
            <i class="bi bi-joystick me-2" style="color:#4a7c59"></i>
            Playable Games &amp; Brain Puzzles
        </h3>
        <span style="font-size:.78rem;color:#6b7a6c">Ages 5–14 · Calm Pace</span>
    </div>

    @forelse($club->challenges as $challenge)
    @php
    $hintLevel = $hintProgress[$challenge->id] ?? 0;
    $hints = is_array($challenge->hint_steps) ? $challenge->hint_steps : [];
    $maxHints = count($hints);
    $type = strtolower((string) $challenge->challenge_type);
    @endphp
    <div class="nl-card mb-4" data-challenge-id="{{ $challenge->id }}" data-challenge-type="{{ $type }}">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-2">
            <div>
                <h4 class="fw-bold mb-1" style="font-size:.98rem">{{ $challenge->title }}</h4>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge" style="background:#e8eff7;color:#2d4a6a;font-size:.72rem">
                        {{ ucfirst($type ?: 'puzzle') }}
                    </span>
                    <span class="badge" style="background:#e8f2eb;color:#2d6a4f;font-size:.72rem">
                        Ages {{ $challenge->age_group ?? '5-14' }}
                    </span>
                    <span class="badge" style="background:#fdf2e3;color:#c97d2e;font-size:.72rem">
                        ⚡ +{{ $challenge->xp_reward ?? 15 }} XP
                    </span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                @if($hintLevel > 0)
                <span class="badge" style="background:#e8eff7;color:#2d4a6a;font-size:.72rem">
                    Hint {{ $hintLevel }} of {{ $maxHints }} used
                </span>
                @endif
                <button type="button" class="btn-read-aloud"
                    onclick="speakText(document.getElementById('challenge-desc-{{ $challenge->id }}').innerText, this)">
                    <i class="bi bi-volume-up-fill"></i> Read Aloud
                </button>
            </div>
        </div>

        <div id="challenge-desc-{{ $challenge->id }}" class="mb-3" style="font-size:.86rem;color:#374151;line-height:1.7">
            {{ $challenge->description }}
        </div>

        {{-- Interactive Playable Game Area --}}
        <div class="p-3 rounded-3 mb-3" style="background:#f8faf8;border:1.5px solid #dce6df">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <strong style="font-size:.84rem;color:#2d6a4f">
                    <i class="bi bi-controller me-1"></i> {{ in_array($type, ['chess', 'strategy', 'board']) ? 'Local two-player chess' : 'Game Board' }}
                </strong>
                <button type="button" class="btn btn-sm"
                    style="background:#fff;color:#374151;border:1px solid #d1d5db;border-radius:8px;font-size:.76rem"
                    onclick="resetBoard({{ $challenge->id }}, '{{ $type }}')">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset Board
                </button>
            </div>

            {{-- Chess / Board Grid --}}
            @if(in_array($type, ['chess', 'strategy', 'board']))
            <div id="chess-instructions-{{ $challenge->id }}" class="mb-2" style="font-size:.82rem;color:#374151;line-height:1.6">
                White moves first. Take turns on this device: choose your own piece, then choose a highlighted legal square.
                You can use the keyboard too: focus the board, move with the arrow keys, press Enter or Space to select, and Escape to cancel.
                Pawns promote to a queen. There is no timer.
            </div>
            <div class="d-flex justify-content-end mb-2">
                <button type="button" class="btn-read-aloud"
                    onclick="speakText(document.getElementById('chess-instructions-{{ $challenge->id }}').innerText, this)">
                    <i class="bi bi-volume-up-fill"></i> Read instructions aloud
                </button>
            </div>
            <div id="chess-status-{{ $challenge->id }}" class="mb-2 p-2 rounded-2" role="status" aria-live="polite"
                style="font-size:.82rem;color:#2d4a6a;font-weight:600;background:#e8eff7">
                Step 1: White to move. Choose a white piece.
            </div>
            <div id="board-grid-{{ $challenge->id }}" class="club-chess-board"
                data-chessboard-id="{{ $challenge->id }}"
                role="group" aria-label="Local two-player chess board for {{ $challenge->title }}"
                style="width:min(100%, 520px);margin-inline:auto;touch-action:manipulation">
            </div>

            {{-- Logic / Pattern Number Grid --}}
            @elseif(in_array($type, ['logic', 'pattern', 'number', 'sudoku']))
            <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                <div class="d-inline-grid" id="puzzle-grid-{{ $challenge->id }}"
                    style="grid-template-columns:repeat(3,46px);gap:6px">
                    @for($i = 0; $i < 9; $i++)
                        <input type="number" min="1" max="9"
                        class="form-control text-center fw-bold p-1"
                        style="width:46px;height:46px;border-radius:8px;font-size:.95rem"
                        aria-label="Cell {{ $i + 1 }}">
                        @endfor
                </div>
            </div>
            <button type="button" class="btn btn-sm"
                style="background:#4a7c59;color:#fff;border-radius:8px;font-size:.78rem;font-weight:600"
                onclick="checkGridSum({{ $challenge->id }})">
                Check Grid Rows &amp; Columns
            </button>
            <div id="grid-feedback-{{ $challenge->id }}" class="mt-2" style="font-size:.82rem;font-weight:600"></div>

            {{-- Spatial / Tangram & Maze Playground --}}
            @else
            <canvas id="spatial-canvas-{{ $challenge->id }}" width="320" height="180"
                style="max-width:100%;border-radius:10px;background:#ffffff;border:1px solid #cbd5e1;cursor:pointer;display:block"></canvas>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <button type="button" class="btn btn-sm"
                    style="background:#e8f2eb;color:#2d6a4f;border-radius:8px;font-size:.78rem;font-weight:600"
                    onclick="moveShape({{ $challenge->id }}, -20, 0)">← Left</button>
                <button type="button" class="btn btn-sm"
                    style="background:#e8f2eb;color:#2d6a4f;border-radius:8px;font-size:.78rem;font-weight:600"
                    onclick="moveShape({{ $challenge->id }}, 20, 0)">Right →</button>
                <button type="button" class="btn btn-sm"
                    style="background:#e8f2eb;color:#2d6a4f;border-radius:8px;font-size:.78rem;font-weight:600"
                    onclick="rotateShape({{ $challenge->id }})">↻ Rotate</button>
            </div>
            @endif
        </div>

        {{-- Progressive Hints (No Spoilers) --}}
        @if($maxHints > 0)
        <div class="mb-3">
            <div id="hint-display-{{ $challenge->id }}"
                class="{{ $hintLevel === 0 ? 'd-none' : '' }} p-3 rounded-3 mb-2"
                role="status" aria-live="polite"
                style="background:#e8eff7;border:1.5px solid #a8c4e0;font-size:.84rem;color:#2d4a6a">
                @if($hintLevel > 0)
                <strong>Hint {{ $hintLevel }}:</strong> {{ $hints[$hintLevel - 1] ?? '' }}
                @endif
            </div>
            @if($isMember)
            <button type="button" class="btn btn-sm"
                style="background:#e8eff7;color:#2d4a6a;border-radius:10px;font-weight:600;font-size:.8rem"
                onclick="getHint({{ $challenge->id }}, {{ $maxHints }})">
                <i class="bi bi-lightbulb me-1"></i>
                <span id="hint-btn-text-{{ $challenge->id }}">
                    @if($hintLevel >= $maxHints)
                    All hints used
                    @else
                    Get Hint {{ $hintLevel + 1 }} of {{ $maxHints }}
                    @endif
                </span>
            </button>
            @else
            <p class="mb-0" style="font-size:.78rem;color:#6b7280">
                <i class="bi bi-lock me-1"></i> Join the club to unlock step-by-step hints.
            </p>
            @endif
        </div>
        @endif

        {{-- Literal Instructions ("How to Do This") --}}
        @if($challenge->rules_text)
        <details>
            <summary style="font-size:.82rem;font-weight:600;color:#4a7c59;cursor:pointer">
                <i class="bi bi-info-circle me-1"></i> How to Do This (Step-by-Step Rules)
            </summary>
            <div class="mt-2 p-3 rounded-3" style="background:#f5f6f2;font-size:.83rem;color:#374151;line-height:1.75">
                <div class="d-flex justify-content-end mb-1">
                    <button type="button" class="btn-read-aloud"
                        onclick="speakText(this.closest('details').querySelector('[data-rules]').innerText, this)">
                        <i class="bi bi-volume-up-fill"></i> Read Aloud
                    </button>
                </div>
                <div data-rules>{!! nl2br(e($challenge->rules_text)) !!}</div>
            </div>
        </details>
        @endif
    </div>
    @empty
    <div class="nl-card text-center py-5">
        <i class="bi bi-joystick fs-1 d-block mb-2" style="opacity:.35;color:#4a7c59"></i>
        <p style="color:#6b7a6c;font-size:.88rem">No game challenges added yet. Your teacher will add them soon.</p>
    </div>
    @endforelse

    @push('scripts')
    @vite('resources/js/club-chess.js')
    <script>
        const HINT_ROUTE_BASE = "{{ url('/student/clubs/challenges') }}";
        const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content || '';

        // ── Playable Logic Grid Check ────────────────────────────────────────────
        function checkGridSum(id) {
            const inputs = Array.from(document.querySelectorAll(`#puzzle-grid-${id} input`));
            const feedback = document.getElementById(`grid-feedback-${id}`);
            if (!inputs.length || !feedback) return;

            const vals = inputs.map(inp => parseInt(inp.value, 10));
            if (vals.some(v => Number.isNaN(v) || v < 1 || v > 9)) {
                feedback.style.color = '#92400e';
                feedback.textContent = 'Fill all 9 squares with numbers from 1 to 9 first.';
                return;
            }

            const target = vals[0] + vals[1] + vals[2];
            let allEqual = true;

            for (let r = 0; r < 3; r++) {
                const rowSum = vals[r * 3] + vals[r * 3 + 1] + vals[r * 3 + 2];
                if (rowSum !== target) allEqual = false;
            }
            for (let c = 0; c < 3; c++) {
                const colSum = vals[c] + vals[c + 3] + vals[c + 6];
                if (colSum !== target) allEqual = false;
            }

            if (allEqual) {
                feedback.style.color = '#2d6a4f';
                feedback.textContent = `Every row and column adds up to ${target}. Nice pattern work.`;
            } else {
                feedback.style.color = '#2d4a6a';
                feedback.textContent = 'Rows and columns have different totals right now. Adjust numbers and check again.';
            }
        }

        // ── Playable Spatial Shape Canvas ────────────────────────────────────────
        const spatialState = {};

        function initSpatialCanvas(id) {
            const canvas = document.getElementById(`spatial-canvas-${id}`);
            if (!canvas) return;
            spatialState[id] = {
                x: 160,
                y: 90,
                angle: 0,
                targetX: 230,
                targetY: 90
            };
            drawSpatialCanvas(id);
        }

        function drawSpatialCanvas(id) {
            const canvas = document.getElementById(`spatial-canvas-${id}`);
            const st = spatialState[id];
            if (!canvas || !st) return;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);

            // Target outline
            ctx.save();
            ctx.strokeStyle = '#94a3b8';
            ctx.setLineDash([5, 5]);
            ctx.strokeRect(st.targetX - 22, st.targetY - 22, 44, 44);
            ctx.restore();

            // Movable block
            ctx.save();
            ctx.translate(st.x, st.y);
            ctx.rotate((st.angle * Math.PI) / 180);
            ctx.fillStyle = '#4a7c59';
            ctx.fillRect(-22, -22, 44, 44);
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(-22, -22, 12, 12);
            ctx.restore();
        }

        function moveShape(id, dx, dy) {
            const st = spatialState[id];
            const canvas = document.getElementById(`spatial-canvas-${id}`);
            if (!st || !canvas) return;
            st.x = Math.max(28, Math.min(canvas.width - 28, st.x + dx));
            st.y = Math.max(28, Math.min(canvas.height - 28, st.y + dy));
            drawSpatialCanvas(id);
        }

        function rotateShape(id) {
            const st = spatialState[id];
            if (!st) return;
            st.angle = (st.angle + 45) % 360;
            drawSpatialCanvas(id);
        }

        function resetBoard(id, type) {
            if (['chess', 'strategy', 'board'].includes(type)) {
                window.resetClubChessBoard?.(id);
            } else if (['logic', 'pattern', 'number', 'sudoku'].includes(type)) {
                document.querySelectorAll(`#puzzle-grid-${id} input`).forEach(inp => inp.value = '');
                const fb = document.getElementById(`grid-feedback-${id}`);
                if (fb) fb.textContent = '';
            } else {
                initSpatialCanvas(id);
            }
        }

        // ── Progressive Hint Fetch ───────────────────────────────────────────────
        async function getHint(challengeId, maxHints) {
            const btn = document.querySelector(`[data-challenge-id="${challengeId}"] button[onclick^="getHint"]`);
            const display = document.getElementById(`hint-display-${challengeId}`);
            const btnText = document.getElementById(`hint-btn-text-${challengeId}`);
            if (!btn || !display || !btnText) return;

            const prevLabel = btnText.textContent;
            btn.disabled = true;
            btnText.textContent = 'Getting hint…';

            try {
                const res = await fetch(`${HINT_ROUTE_BASE}/${challengeId}/hint`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF_TOKEN,
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                });
                const data = await res.json();

                if (!res.ok || data.error) {
                    display.classList.remove('d-none');
                    display.textContent = data.error || 'Could not load a hint right now.';
                    btn.disabled = false;
                    btnText.textContent = prevLabel;
                    return;
                }

                display.classList.remove('d-none');
                const heading = document.createElement('strong');
                heading.textContent = `Hint ${data.hint_level}: `;
                display.replaceChildren(heading, document.createTextNode(data.hint));

                if (data.at_max) {
                    btn.disabled = true;
                    btnText.textContent = 'All hints used';
                } else {
                    btn.disabled = false;
                    btnText.textContent = `Get Hint ${data.hint_level + 1} of ${data.max_hints}`;
                }
            } catch {
                display.classList.remove('d-none');
                display.textContent = 'Could not load a hint right now. Please try again.';
                btn.disabled = false;
                btnText.textContent = prevLabel;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-challenge-id]').forEach(card => {
                const id = card.getAttribute('data-challenge-id');
                const type = card.getAttribute('data-challenge-type');
                if (!['chess', 'strategy', 'board'].includes(type)) resetBoard(id, type);
            });
        });
    </script>
    @endpush

</x-student-layout>