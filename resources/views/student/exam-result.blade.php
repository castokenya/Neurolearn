{{-- Calm encouraging exam result summary --}}
<x-student-layout :title="'Result: ' . $exam->title . ' – NeuroLearn'" pageTitle="Your Exam Result 🎉">

    @php
        $graded   = $result->answers ?? [];
        $score    = $result->score;
        $maxScore = $exam->questions->sum('points') ?: 1;
        $pct      = min(100, round($score / $maxScore * 100));
        $emoji    = $pct >= 80 ? '🌟' : ($pct >= 50 ? '💚' : '🌱');
        $msg      = $pct >= 80
            ? "Brilliant work! You are really shining today!"
            : ($pct >= 50
                ? "Good effort! Keep practising and you will get even better."
                : "Nice try! Every attempt helps you learn. You can do it!");
    @endphp

    {{-- Score Hero --}}
    <div class="nl-card mb-4 text-center" style="border:none;background:linear-gradient(135deg,#4a7c59 0%,#6b8cae 100%);color:#fff">
        <div style="font-size:3.5rem">{{ $emoji }}</div>
        <h2 class="fw-bold mt-2 mb-1" style="font-size:1.4rem">{{ $msg }}</h2>
        <p style="opacity:.88;font-size:.9rem">{{ $exam->title }}</p>
        <div class="d-flex justify-content-center gap-4 mt-3">
            <div>
                <div style="font-size:2.2rem;font-weight:800">{{ $score }}</div>
                <div style="font-size:.78rem;opacity:.8">Points Earned</div>
            </div>
            <div>
                <div style="font-size:2.2rem;font-weight:800">{{ $maxScore }}</div>
                <div style="font-size:.78rem;opacity:.8">Total Points</div>
            </div>
            <div>
                <div style="font-size:2.2rem;font-weight:800">{{ $pct }}%</div>
                <div style="font-size:.78rem;opacity:.8">Your Score</div>
            </div>
        </div>
        <div class="mt-3" style="background:rgba(255,255,255,.18);border-radius:8px;height:10px;overflow:hidden">
            <div style="height:100%;width:{{ $pct }}%;background:#fff;border-radius:8px;transition:width .6s"></div>
        </div>
        @if(session('xp_earned'))
        <div class="mt-3 badge" style="background:rgba(255,255,255,.25);font-size:.85rem;padding:.5rem 1.2rem">
            ⚡ +{{ session('xp_earned') }} XP earned!
        </div>
        @endif
    </div>

    {{-- Per-question review --}}
    @if($graded)
    <div class="nl-card mb-4">
        <h3 class="fw-bold mb-3" style="font-size:.95rem">Question Review</h3>
        @foreach($exam->questions as $i => $q)
        @php
            $entry     = $graded[$q->id] ?? null;
            $isCorrect = $entry['is_correct'] ?? false;
        @endphp
        <div class="mb-3 p-3 rounded-3" style="background:{{ $isCorrect ? '#e8f2eb' : '#fde8e8' }};border:1.5px solid {{ $isCorrect ? '#a8d5b5' : '#f5a0a0' }}">
            <div class="d-flex align-items-start gap-2 mb-1">
                <i class="bi {{ $isCorrect ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' }} mt-1"></i>
                <div>
                    <div class="fw-semibold" style="font-size:.88rem">Question {{ $i + 1 }}: {{ $q->question_text }}</div>
                    @if($entry)
                    <div class="mt-1" style="font-size:.8rem;color:#374151">
                        Your answer: <strong>{{ $entry['given'] ?? '(no answer)' }}</strong>
                    </div>
                    @if(!$isCorrect)
                    <div style="font-size:.8rem;color:#2d6a4f">
                        Correct answer: <strong>{{ $entry['correct_answer'] }}</strong>
                    </div>
                    @endif
                    @endif
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    <div class="d-flex flex-wrap gap-3 justify-content-center">
        <a href="{{ route('student.exams') }}"
            class="btn" style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;padding:.7rem 1.6rem">
            <i class="bi bi-arrow-left me-1"></i> Back to Exams
        </a>
        <a href="{{ route('student.dashboard') }}"
            class="btn btn-outline-secondary" style="border-radius:10px;font-weight:600">
            <i class="bi bi-house me-1"></i> Go Home
        </a>
    </div>

</x-student-layout>
