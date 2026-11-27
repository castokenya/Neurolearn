<x-portal-layout title="Exams — Teacher" header="Exam Creator & Results">
    @include('teacher.partials.feedback')

    @if(isset($preview))
    <form method="POST" action="{{ route('teacher.exams.store') }}" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-5">
        @csrf
        <div class="flex flex-wrap justify-between gap-2">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Review extracted exam</h2>
                <p class="text-xs text-slate-500">Check the text carefully and correct any extraction errors before publishing.</p>
            </div>
            <span class="text-xs text-indigo-700 font-semibold">Not published yet</span>
        </div>
        <input type="hidden" name="title" value="{{ $preview['title'] }}">
        <input type="hidden" name="subject" value="{{ $preview['subject'] }}">
        <input type="hidden" name="class_id" value="{{ $preview['class_id'] }}">
        <label class="block space-y-1 text-xs">
            <span class="font-semibold text-slate-600">Literal exam instructions</span>
            <textarea name="literal_instructions" rows="5" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">{{ $preview['instructions'] }}</textarea>
        </label>
        <div id="question-list" class="space-y-3">
            @foreach($preview['questions'] as $index => $question)
            <fieldset class="question-card p-4 rounded-xl border border-slate-200 space-y-3">
                <legend class="px-1 text-xs font-bold text-slate-700">Question {{ $index + 1 }}</legend>
                <label class="block space-y-1 text-xs">
                    <span class="font-semibold text-slate-600">Question text</span>
                    <textarea name="questions[{{ $index }}][question_text]" required rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200">{{ $question['question_text'] }}</textarea>
                </label>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <label class="space-y-1">
                        <span class="font-semibold text-slate-600">Options (one per line)</span>
                        <textarea name="questions[{{ $index }}][options_text]" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-200">{{ $question['options_text'] }}</textarea>
                    </label>
                    <label class="space-y-1">
                        <span class="font-semibold text-slate-600">Correct answer</span>
                        <input name="questions[{{ $index }}][correct_answer]" value="{{ $question['correct_answer'] }}" class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </label>
                    <label class="space-y-1">
                        <span class="font-semibold text-slate-600">Points</span>
                        <input type="number" name="questions[{{ $index }}][points]" min="1" max="10000" value="{{ $question['points'] }}" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </label>
                </div>
            </fieldset>
            @endforeach
        </div>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold text-xs">Publish exam</button>
    </form>
    @else
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <form method="POST" action="{{ route('teacher.exams.grade-one-iq') }}" class="bg-indigo-50 rounded-2xl border border-indigo-100 p-5 space-y-3">
            @csrf
            <h2 class="text-sm font-bold text-indigo-950">Grade 1 IQ & reasoning</h2>
            <p class="text-xs text-indigo-800">Create a ready-to-print exam with 20 age-appropriate questions, mixed question types, and an answer key.</p>
            <label class="block space-y-1 text-xs">
                <span class="font-semibold text-indigo-900">Assigned class</span>
                <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-indigo-200 bg-white">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" @disabled($classes->isEmpty()) class="px-4 py-2 rounded-xl bg-indigo-700 text-white font-semibold text-xs disabled:opacity-50">Generate 20-question exam</button>
        </form>

        <form method="POST" action="{{ route('teacher.exams.store') }}" enctype="multipart/form-data" id="manual-exam-form" class="xl:col-span-2 bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-5">
            @csrf
            <div>
                <h2 class="text-sm font-bold text-slate-900">Create an exam</h2>
                <p class="mt-1 text-xs text-slate-500">Build a printable exam with multiple choice, true/false, matching, or fill-in-the-blank questions. Each image is automatically resized and compressed before upload.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                <label class="space-y-1">
                    <span class="font-semibold text-slate-600">Exam title</span>
                    <input name="title" value="{{ old('title') }}" required maxlength="255" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                </label>
                <label class="space-y-1">
                    <span class="font-semibold text-slate-600">Subject</span>
                    <input name="subject" value="{{ old('subject') }}" maxlength="255" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                </label>
                <label class="space-y-1">
                    <span class="font-semibold text-slate-600">Assigned class</span>
                    <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                        <option value="">Select class</option>
                        @foreach($classes as $class)
                        <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            <label class="block space-y-1 text-xs">
                <span class="font-semibold text-slate-600">Exam instructions</span>
                <textarea name="literal_instructions" rows="3" required maxlength="30000" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">{{ old('literal_instructions', 'Read each question carefully and choose or write your answer.') }}</textarea>
            </label>
            <div id="question-list" class="space-y-3"></div>
            <div class="flex flex-wrap gap-2">
                <button type="button" id="add-question" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold text-xs">Create Question</button>
                <button type="submit" @disabled($classes->isEmpty()) class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold text-xs disabled:opacity-50">Publish exam</button>
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('teacher.exams.preview') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
        @csrf
        <div>
            <h2 class="text-sm font-bold text-slate-900">Import exam from a document</h2>
            <p class="mt-1 text-xs text-slate-500">Upload a PDF, Word document, or PowerPoint. Extracted questions can be edited before publication. Maximum file size: 20 MB.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Exam title</span>
                <input name="title" required maxlength="255" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Subject</span>
                <input name="subject" maxlength="255" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Assigned class</span>
                <select name="class_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
                    <option value="">Select class</option>
                    @foreach($classes as $class)
                    <option value="{{ $class->id }}">{{ $class->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Source document</span>
                <input type="file" name="document" required accept=".pdf,.docx,.pptx" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-white">
            </label>
        </div>
        <button type="submit" @disabled($classes->isEmpty()) class="px-4 py-2.5 rounded-xl bg-indigo-600 text-white font-semibold text-xs disabled:opacity-50">Extract and review</button>
    </form>
    @endif

    <section class="space-y-3">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Published exams</h2>
            <p class="text-xs text-slate-500">Results and exam downloads are limited to your assigned classes.</p>
        </div>
        @forelse($exams as $exam)
        <article class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">{{ $exam->title }}</h3>
                    <p class="text-xs text-slate-500">{{ $exam->schoolClass->name }} · {{ $exam->questions->count() }} questions</p>
                    <p class="mt-2 text-xs text-slate-600 whitespace-pre-line">{{ $exam->literal_instructions }}</p>
                </div>
                <a href="{{ route('teacher.exams.pdf', $exam) }}" class="px-3 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold">Download printable PDF</a>
            </div>
            <div class="p-5 space-y-4">
                @if($exam->results->isNotEmpty())
                <div class="text-xs">
                    <p class="mb-2 font-semibold text-slate-700">Recorded scores</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach($exam->results as $result)
                        <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">{{ $result->student->user->name }}: {{ $result->score }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
                <form method="POST" action="{{ route('teacher.exams.results.store', $exam) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-2 items-end text-xs">
                    @csrf
                    <label class="space-y-1">
                        <span class="font-semibold text-slate-600">Learner</span>
                        <select name="student_id" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                            <option value="">Select learner</option>
                            @foreach($exam->schoolClass->students as $student)
                            <option value="{{ $student->id }}">{{ $student->admission_number }} — {{ $student->user->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="space-y-1">
                        <span class="font-semibold text-slate-600">Score</span>
                        <input type="number" name="score" min="0" max="100000" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </label>
                    <button class="px-4 py-2 rounded-lg bg-slate-800 text-white font-semibold">Save result</button>
                </form>
            </div>
        </article>
        @empty
        <div class="p-7 rounded-2xl bg-white border border-slate-200 text-center text-xs text-slate-500">No exams have been published for your classes.</div>
        @endforelse
    </section>

    @if(!isset($preview))
    <script>
        const questionList = document.getElementById('question-list');
        const questionTypes = {
            mcq: 'Multiple Choice',
            true_false: 'True / False',
            matching: 'Matching',
            fill_blank: 'Fill in the Blank'
        };

        function createQuestion(index) {
            const card = document.createElement('fieldset');
            card.className = 'question-card p-4 rounded-xl border border-slate-200 space-y-3';
            card.innerHTML = `
                <legend class="px-1 text-xs font-bold text-slate-700">Question ${index + 1}</legend>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Question type</span>
                        <select name="questions[${index}][question_type]" class="question-type w-full px-3 py-2 rounded-lg border border-slate-200">
                            ${Object.entries(questionTypes).map(([value, label]) => `<option value="${value}">${label}</option>`).join('')}
                        </select>
                    </label>
                    <label class="md:col-span-2 space-y-1"><span class="font-semibold text-slate-600">Question</span>
                        <textarea name="questions[${index}][question_text]" required maxlength="5000" rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea>
                    </label>
                </div>
                <label class="block space-y-1 text-xs"><span class="font-semibold text-slate-600">Question image (optional, JPEG/PNG)</span>
                    <input type="file" name="questions[${index}][question_image]" accept="image/jpeg,image/png" class="w-full rounded-lg border border-slate-200 px-3 py-2">
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Option A</span><input name="questions[${index}][option_a]" maxlength="1000" class="question-option w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Option B</span><input name="questions[${index}][option_b]" maxlength="1000" class="question-option w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Option C</span><input name="questions[${index}][option_c]" maxlength="1000" class="question-option w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Option D</span><input name="questions[${index}][option_d]" maxlength="1000" class="question-option w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                    <label class="answer-choice space-y-1"><span class="font-semibold text-slate-600">Correct answer</span>
                        <select name="questions[${index}][correct_answer]" class="correct-choice w-full px-3 py-2 rounded-lg border border-slate-200"><option value="">Choose an option</option></select>
                    </label>
                    <label class="answer-text hidden space-y-1"><span class="font-semibold text-slate-600">Correct answer</span>
                        <input name="questions[${index}][correct_answer]" maxlength="2000" disabled class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Points</span>
                        <input type="number" name="questions[${index}][points]" min="1" max="10000" value="1" required class="w-full px-3 py-2 rounded-lg border border-slate-200">
                    </label>
                </div>`;

            const refreshChoices = () => {
                const select = card.querySelector('.correct-choice');
                const selected = select.value;
                const options = [...card.querySelectorAll('.question-option')]
                    .map((input) => input.value.trim())
                    .filter(Boolean);
                select.innerHTML = '<option value="">Choose an option</option>';
                options.forEach((value, optionIndex) => {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = `${String.fromCharCode(65 + optionIndex)}. ${value}`;
                    select.appendChild(option);
                });
                if (options.includes(selected)) select.value = selected;
            };
            const updateType = () => {
                const isFillBlank = card.querySelector('.question-type').value === 'fill_blank';
                card.querySelector('.answer-choice').classList.toggle('hidden', isFillBlank);
                card.querySelector('.correct-choice').disabled = isFillBlank;
                card.querySelector('.answer-text').classList.toggle('hidden', !isFillBlank);
                card.querySelector('.answer-text input').disabled = !isFillBlank;
                if (card.querySelector('.question-type').value === 'true_false') {
                    const fields = card.querySelectorAll('.question-option');
                    if (!fields[0].value) fields[0].value = 'True';
                    if (!fields[1].value) fields[1].value = 'False';
                    refreshChoices();
                }
            };
            card.querySelectorAll('.question-option').forEach((input) => input.addEventListener('input', refreshChoices));
            card.querySelector('.question-type').addEventListener('change', updateType);
            questionList.appendChild(card);
            refreshChoices();
            updateType();
        }

        document.getElementById('add-question').addEventListener('click', () => {
            if (questionList.children.length >= 40) {
                alert('An exam can have up to 40 questions.');
                return;
            }
            createQuestion(questionList.children.length);
        });
        createQuestion(0);

        const manualExamForm = document.getElementById('manual-exam-form');
        let imagePreparationComplete = false;
        let imagePreparationInProgress = false;

        manualExamForm.addEventListener('submit', async (event) => {
            if (imagePreparationComplete) {
                imagePreparationComplete = false;
                return;
            }

            event.preventDefault();
            if (imagePreparationInProgress) return;
            imagePreparationInProgress = true;

            const submitter = event.submitter;
            const images = [...document.querySelectorAll('input[type="file"][name$="[question_image]"]')];
            try {
                for (const input of images) {
                    const file = input.files[0];
                    if (!file) continue;
                    const bitmap = await createImageBitmap(file);
                    const scale = Math.min(1, 1200 / bitmap.width, 1000 / bitmap.height);
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.round(bitmap.width * scale);
                    canvas.height = Math.round(bitmap.height * scale);
                    canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                    bitmap.close();
                    let quality = 0.82;
                    let blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
                    while (blob && blob.size > 300 * 1024 && quality > 0.35) {
                        quality -= 0.1;
                        blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
                    }
                    if (!blob || blob.size > 300 * 1024) throw new Error('An image could not be compressed below 300 KB.');
                    const compressed = new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: 'image/jpeg' });
                    const transfer = new DataTransfer();
                    transfer.items.add(compressed);
                    input.files = transfer.files;
                }

                imagePreparationComplete = true;
                imagePreparationInProgress = false;
                if (submitter) {
                    manualExamForm.requestSubmit(submitter);
                } else {
                    manualExamForm.requestSubmit();
                }
            } catch (error) {
                imagePreparationInProgress = false;
                alert(error.message || 'An image could not be compressed. Please choose another image.');
            }
        });
    </script>
    @endif
</x-portal-layout>
