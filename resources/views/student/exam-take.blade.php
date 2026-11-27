{{-- Distraction-free exam runner --}}
<x-student-layout :title="$exam->title . ' – NeuroLearn'" :pageTitle="$exam->title">

    @php
        $questions = $exam->questions;
        $total     = $questions->count();
    @endphp

    {{-- How to Do This (literal instructions) --}}
    @if($exam->literal_instructions)
    <div class="nl-card mb-4" style="border-left:4px solid #4a7c59">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h2 class="fw-bold mb-0" style="font-size:.95rem;color:#2d6a4f">
                <i class="bi bi-lightbulb-fill me-2"></i>How to Do This
            </h2>
            <button class="btn-read-aloud" data-read-aloud="instructions-text"
                onclick="speakText(document.getElementById('instructions-text').innerText, this)">
                <i class="bi bi-volume-up-fill"></i> Read Aloud
            </button>
        </div>
        <div id="instructions-text" style="font-size:.87rem;line-height:1.75;color:#374151">
            {!! nl2br(e($exam->literal_instructions)) !!}
        </div>
    </div>
    @endif

    {{-- One-at-a-time question form --}}
    <form method="POST" action="{{ route('student.exam.submit', $exam) }}" id="exam-form">
        @csrf

        {{-- All question containers --}}
        @foreach($questions as $index => $question)
        <div class="question-pane {{ $index === 0 ? '' : 'd-none' }}" data-index="{{ $index }}">

            {{-- Step indicator --}}
            <div class="d-flex align-items-center justify-content-between mb-3">
                <span class="fw-semibold" style="font-size:.8rem;color:#6b7a6c">
                    Question {{ $index + 1 }} of {{ $total }}
                </span>
                <div class="d-flex gap-1">
                    @foreach($questions as $i => $_q)
                    <div style="
                        width:28px;height:6px;border-radius:3px;
                        background:{{ $i < $index ? '#4a7c59' : ($i === $index ? '#6b8cae' : '#e2e5df') }}
                    "></div>
                    @endforeach
                </div>
            </div>

            {{-- Question card --}}
            <div class="nl-card mb-3">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                    <div id="q-text-{{ $index }}" style="font-size:1rem;font-weight:600;line-height:1.65;flex:1">
                        {{ $question->question_text }}
                    </div>
                    <button type="button" class="btn-read-aloud flex-shrink-0"
                        onclick="speakText(document.getElementById('q-text-{{ $index }}').innerText, this)">
                        <i class="bi bi-volume-up-fill"></i>
                    </button>
                </div>

                {{-- Options --}}
                @if($question->options && count($question->options))
                <div>
                    @foreach($question->options as $opt)
                    <label class="nl-option" onclick="markSelected(this)">
                        <input type="radio" name="answers[{{ $question->id }}]" value="{{ $opt }}" required>
                        <span>{{ $opt }}</span>
                    </label>
                    @endforeach
                </div>
                @else
                {{-- Open answer fallback --}}
                <textarea name="answers[{{ $question->id }}]" rows="3" required
                    class="form-control" style="border-radius:10px;font-size:.88rem"
                    placeholder="Write your answer here…"></textarea>
                @endif
            </div>

            {{-- Prev / Next / Submit controls --}}
            <div class="d-flex justify-content-between gap-2">
                @if($index > 0)
                <button type="button" onclick="goTo({{ $index - 1 }})"
                    class="btn btn-outline-secondary"
                    style="border-radius:10px;font-weight:600;font-size:.84rem">
                    <i class="bi bi-arrow-left me-1"></i> Previous
                </button>
                @else
                <div></div>
                @endif

                @if($index < $total - 1)
                <button type="button" onclick="if (validatePane({{ $index }})) goTo({{ $index + 1 }})"
                    class="btn"
                    style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;font-size:.84rem">
                    Next <i class="bi bi-arrow-right ms-1"></i>
                </button>
                @else
                <button type="submit"
                    class="btn"
                    style="background:#4a7c59;color:#fff;border-radius:10px;font-weight:600;font-size:.84rem">
                    <i class="bi bi-check2-circle me-1"></i> Finish & Submit
                </button>
                @endif
            </div>
        </div>
        @endforeach
    </form>

    <div class="text-center mt-4">
        <a href="{{ route('student.exams') }}" style="font-size:.8rem;color:#6b7a6c">
            <i class="bi bi-arrow-left me-1"></i> Back to My Exams
        </a>
    </div>

    @push('scripts')
    <script>
    let currentQ = 0;
    const panes = document.querySelectorAll('.question-pane');

    function validatePane(index) {
        const fields = panes[index].querySelectorAll('input, textarea, select');
        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }
        return true;
    }

    function goTo(index) {
        panes.forEach((p, i) => p.classList.toggle('d-none', i !== index));
        currentQ = index;
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function markSelected(label) {
        const parent = label.closest('.nl-card');
        parent.querySelectorAll('.nl-option').forEach(o => o.classList.remove('selected-pin'));
        label.classList.add('selected-pin');
    }

    // Auto-read aloud if audio mode
    @if($student->read_aloud_enabled)
    document.addEventListener('DOMContentLoaded', () => {
        const firstQ = document.getElementById('q-text-0');
        if (firstQ) setTimeout(() => speakText(firstQ.innerText), 800);
    });
    @endif
    </script>
    @endpush

</x-student-layout>
