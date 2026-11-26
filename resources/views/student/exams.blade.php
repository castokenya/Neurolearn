<x-student-layout title="My Exams – NeuroLearn" pageTitle="My Exams 📝">

    <p class="mb-4" style="font-size:.88rem;color:#6b7a6c">
        Here are all your exams. Click <strong>Start Exam</strong> to begin one, or see your score if you have already finished.
    </p>

    @forelse($exams as $exam)
    @php
        $result = $exam->relations['results']->first();
        $taken  = $result !== null;
        $total  = $exam->questions->sum('points') ?: 1;
        $pct    = $taken ? min(100, round($result->score / $total * 100)) : 0;
    @endphp

    <div class="nl-card mb-3">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div class="flex-grow-1">
                <h4 class="fw-bold mb-1" style="font-size:1rem">{{ $exam->title }}</h4>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span class="badge" style="background:#e8f2eb;color:#2d6a4f;font-size:.74rem">
                        <i class="bi bi-mortarboard me-1"></i>{{ $exam->schoolClass?->name ?? 'Your Class' }}
                    </span>
                    <span class="badge" style="background:#e8eff7;color:#2d4a6a;font-size:.74rem">
                        <i class="bi bi-list-ol me-1"></i>{{ $exam->questions->count() }} question{{ $exam->questions->count() !== 1 ? 's' : '' }}
                    </span>
                    @if($taken)
                    <span class="badge" style="background:#fdf2e3;color:#c97d2e;font-size:.74rem">
                        <i class="bi bi-check-circle me-1"></i>Completed
                    </span>
                    @endif
                </div>

                @if($exam->literal_instructions)
                <p class="mb-2" style="font-size:.82rem;color:#6b7a6c">
                    <i class="bi bi-info-circle me-1"></i>
                    {{ Str::limit($exam->literal_instructions, 100) }}
                </p>
                @endif

                @if($taken)
                <div class="mt-2">
                    <div class="d-flex justify-content-between mb-1" style="font-size:.78rem;color:#6b7a6c">
                        <span>Your score</span>
                        <strong style="color:#2d6a4f">{{ $result->score }} / {{ $total }} pts ({{ $pct }}%)</strong>
                    </div>
                    <div class="nl-progress">
                        <div class="nl-progress-bar" style="width:{{ $pct }}%"></div>
                    </div>
                </div>
                @endif
            </div>

            <div class="text-end">
                @if($taken)
                <a href="{{ route('student.exam.result', $exam) }}"
                    class="btn btn-sm"
                    style="background:#e8f2eb;color:#2d6a4f;border-radius:10px;font-weight:600;font-size:.82rem">
                    <i class="bi bi-eye me-1"></i> See Result
                </a>
                @else
                <a href="{{ route('student.exam.take', $exam) }}"
                    class="btn btn-sm"
                    style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;font-size:.82rem">
                    <i class="bi bi-play-circle me-1"></i> Start Exam
                </a>
                @endif
            </div>
        </div>
    </div>
    @empty
    <div class="nl-card text-center py-5">
        <i class="bi bi-clipboard-check fs-1 d-block mb-3" style="color:#4a7c59;opacity:.5"></i>
        <h4 class="fw-bold">No exams right now</h4>
        <p style="color:#6b7a6c;font-size:.88rem">Your teacher has not published any exams for your class yet. Check back soon!</p>
    </div>
    @endforelse

</x-student-layout>
