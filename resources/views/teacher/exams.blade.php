<x-portal-layout title="Exams — Teacher" header="Exam Creator & Results">
    @if($errors->any())
    <div class="p-4 rounded-xl border border-rose-200 bg-rose-50 text-xs text-rose-800">
        <p class="font-bold">Please review the following:</p>
        <ul class="mt-1 list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
    @endif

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
                        <span class="font-semibold text-slate-600">Correct answer (optional)</span>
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
        <div class="flex flex-wrap gap-2">
            <button type="button" id="add-question" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 font-semibold text-xs">Add question</button>
            <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 text-white font-semibold text-xs">Publish exam</button>
        </div>
    </form>
    @else
    <form method="POST" action="{{ route('teacher.exams.preview') }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200/80 shadow-xs p-5 space-y-4">
        @csrf
        <div>
            <h2 class="text-sm font-bold text-slate-900">Create exam from a document</h2>
            <p class="mt-1 text-xs text-slate-500">Upload a PDF, Word document, or PowerPoint. Extracted instructions and questions can be edited before publication. Maximum file size: 20 MB.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
            <label class="space-y-1">
                <span class="font-semibold text-slate-600">Exam title</span>
                <input name="title" value="{{ old('title') }}" required maxlength="255" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200">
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
            <p class="text-xs text-slate-500">Results and learner lists are limited to your assigned classes.</p>
        </div>
        @forelse($exams as $exam)
        <article class="bg-white rounded-2xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="text-sm font-bold text-slate-900">{{ $exam->title }}</h3>
                <p class="text-xs text-slate-500">{{ $exam->schoolClass->name }} · {{ $exam->questions->count() }} questions</p>
                <p class="mt-2 text-xs text-slate-600 whitespace-pre-line">{{ $exam->literal_instructions }}</p>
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
    <script>
        document.getElementById('add-question')?.addEventListener('click', function () {
            const list = document.getElementById('question-list');
            const index = list.querySelectorAll('.question-card').length;
            const fieldset = document.createElement('fieldset');
            fieldset.className = 'question-card p-4 rounded-xl border border-slate-200 space-y-3';
            fieldset.innerHTML = `<legend class="px-1 text-xs font-bold text-slate-700">Question ${index + 1}</legend>
                <label class="block space-y-1 text-xs"><span class="font-semibold text-slate-600">Question text</span><textarea name="questions[${index}][question_text]" required rows="2" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea></label>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Options (one per line)</span><textarea name="questions[${index}][options_text]" rows="3" class="w-full px-3 py-2 rounded-lg border border-slate-200"></textarea></label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Correct answer (optional)</span><input name="questions[${index}][correct_answer]" class="w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                    <label class="space-y-1"><span class="font-semibold text-slate-600">Points</span><input type="number" name="questions[${index}][points]" min="1" max="10000" value="10" required class="w-full px-3 py-2 rounded-lg border border-slate-200"></label>
                </div>`;
            list.appendChild(fieldset);
        });
    </script>
</x-portal-layout>
