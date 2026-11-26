<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\IepMilestone;
use App\Models\Result;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentProgressLog;
use App\Services\DocumentExtractorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Illuminate\Validation\ValidationException;

class TeacherAcademicController extends Controller
{
    private function assignedClasses()
    {
        return SchoolClass::where('teacher_id', Auth::id());
    }

    private function assignedStudents()
    {
        return Student::whereIn('class_id', $this->assignedClasses()->select('id'));
    }

    public function attendance(Request $request)
    {
        $classes = $this->assignedClasses()->with('students.user')->orderBy('name')->get();
        $classId = $request->input('class_id');
        $selectedClass = $classId
            ? $classes->firstWhere('id', (int) $classId)
            : $classes->first();

        if ($classId && !$selectedClass) {
            abort(404);
        }

        $date = $request->input('date', today()->toDateString());
        validator(['date' => $date], ['date' => 'required|date'])->validate();
        $existing = $selectedClass
            ? Attendance::whereIn('student_id', $selectedClass->students->pluck('id'))
                ->whereDate('date', $date)->get()->keyBy('student_id')
            : collect();

        return view('teacher.attendance', compact('classes', 'selectedClass', 'date', 'existing'));
    }

    public function storeBulkAttendance(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|integer',
            'date' => 'required|date',
            'attendance' => 'required|array|min:1',
            'attendance.*.student_id' => 'required|integer|distinct',
            'attendance.*.status' => 'required|in:present,sensory_rest,absent',
            'attendance.*.energy_battery' => 'required|in:100%,60%,low_battery',
        ]);

        $class = $this->assignedClasses()->with('students')->findOrFail($validated['class_id']);
        $classStudentIds = $class->students->modelKeys();
        $submittedStudentIds = collect($validated['attendance'])
            ->pluck('student_id')
            ->map(fn ($studentId) => (int) $studentId)
            ->all();
        $expectedStudentIds = array_map('intval', $classStudentIds);
        sort($submittedStudentIds);
        sort($expectedStudentIds);

        if ($submittedStudentIds !== $expectedStudentIds) {
            throw ValidationException::withMessages([
                'attendance' => 'Submit exactly one roll-call entry for every learner in the selected class.',
            ]);
        }

        DB::transaction(function () use ($validated) {
            foreach ($validated['attendance'] as $entry) {
                Attendance::updateOrCreate(
                    ['student_id' => $entry['student_id'], 'date' => $validated['date']],
                    ['status' => $entry['status'], 'energy_battery' => $entry['energy_battery']]
                );
            }
        });

        return redirect()->route('teacher.attendance.index', [
            'class_id' => $class->id,
            'date' => $validated['date'],
        ])->with('success', 'Class roll-call saved.');
    }

    public function exams()
    {
        $classes = $this->assignedClasses()->with('students.user')->orderBy('name')->get();
        $classIds = $classes->modelKeys();
        $exams = Exam::with(['schoolClass.students.user', 'questions', 'results.student.user'])
            ->whereIn('class_id', $classIds)->latest()->get();
        $students = $this->assignedStudents()->with('user')->orderBy('admission_number')->get();

        return view('teacher.exams', compact('classes', 'exams', 'students'));
    }

    public function previewExam(Request $request, DocumentExtractorService $extractor)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'class_id' => 'required|integer',
            'document' => 'required|file|mimes:pdf,docx,pptx|max:20480',
        ]);
        $class = $this->assignedClasses()->findOrFail($validated['class_id']);

        try {
            $text = $extractor->extract(
                $request->file('document')->getRealPath(),
                $request->file('document')->getClientOriginalExtension()
            );
        } catch (RuntimeException $exception) {
            return back()->withErrors(['document' => $exception->getMessage()])->withInput();
        }

        $questions = $this->parseQuestions($text);
        $classes = $this->assignedClasses()->with('students.user')->orderBy('name')->get();
        $classIds = $classes->modelKeys();
        $exams = Exam::with(['schoolClass.students.user', 'questions', 'results.student.user'])
            ->whereIn('class_id', $classIds)->latest()->get();
        $students = $this->assignedStudents()->with('user')->orderBy('admission_number')->get();
        $preview = [
            'title' => $validated['title'],
            'class_id' => $class->id,
            'instructions' => $text,
            'questions' => $questions,
        ];

        return view('teacher.exams', compact('classes', 'exams', 'students', 'preview'));
    }

    public function publishExam(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'class_id' => 'required|integer',
            'literal_instructions' => 'required|string|max:30000',
            'questions' => 'required|array|min:1',
            'questions.*.question_text' => 'required|string|max:5000',
            'questions.*.options_text' => 'nullable|string|max:5000',
            'questions.*.correct_answer' => 'nullable|string|max:2000',
            'questions.*.points' => 'required|integer|min:1|max:10000',
        ]);
        $class = $this->assignedClasses()->findOrFail($validated['class_id']);

        DB::transaction(function () use ($validated, $class) {
            $exam = Exam::create([
                'title' => $validated['title'],
                'class_id' => $class->id,
                'literal_instructions' => $validated['literal_instructions'],
            ]);

            foreach ($validated['questions'] as $question) {
                $options = collect(preg_split('/\r\n|\r|\n/', $question['options_text'] ?? ''))
                    ->map(fn ($option) => trim($option))
                    ->filter()
                    ->values()
                    ->all();

                ExamQuestion::create([
                    'exam_id' => $exam->id,
                    'question_text' => $question['question_text'],
                    'options' => $options ?: null,
                    'correct_answer' => $question['correct_answer'] ?: null,
                    'points' => $question['points'],
                ]);
            }
        });

        return redirect()->route('teacher.exams.index')->with('success', 'Exam published for the selected class.');
    }

    public function storeResult(Request $request, Exam $exam)
    {
        $class = $this->assignedClasses()->findOrFail($exam->class_id);
        $validated = $request->validate([
            'student_id' => 'required|integer',
            'score' => 'required|integer|min:0|max:100000',
        ]);
        $student = $class->students()->findOrFail($validated['student_id']);

        Result::updateOrCreate(
            ['exam_id' => $exam->id, 'student_id' => $student->id],
            ['score' => $validated['score']]
        );

        return back()->with('success', "Result saved for {$student->user->name}.");
    }

    public function activities()
    {
        $classes = $this->assignedClasses()->with('students.user')->orderBy('name')->get();
        $activities = Activity::with(['schoolClass', 'students.user'])
            ->where('teacher_id', Auth::id())
            ->whereIn('class_id', $classes->modelKeys())
            ->latest()->get();

        return view('teacher.activities', compact('classes', 'activities'));
    }

    public function storeActivity(Request $request)
    {
        $validated = $request->validate([
            'class_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'literal_instructions' => 'required|string|max:10000',
            'activity_type' => 'required|in:sensory_task,2e_deep_dive,visual_worksheet,group_activity',
            'xp_reward' => 'required|integer|min:0|max:10000',
            'due_date' => 'nullable|date',
        ]);
        $class = $this->assignedClasses()->with('students')->findOrFail($validated['class_id']);

        DB::transaction(function () use ($validated, $class) {
            $activity = Activity::create([
                ...$validated,
                'teacher_id' => Auth::id(),
                'due_date' => $validated['due_date'] ?? null,
            ]);
            $activity->students()->sync($class->students->modelKeys());
        });

        return back()->with('success', 'Classroom activity created and assigned to enrolled learners.');
    }

    public function completeActivity(Activity $activity, Student $student)
    {
        $activity = Activity::where('teacher_id', Auth::id())
            ->whereIn('class_id', $this->assignedClasses()->select('id'))
            ->findOrFail($activity->id);
        $activity->schoolClass->students()->findOrFail($student->id);

        DB::transaction(function () use ($activity, $student) {
            $assignment = DB::table('activity_student')
                ->where('activity_id', $activity->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if (!$assignment) {
                abort(404);
            }

            if ($assignment->status !== 'completed') {
                DB::table('activity_student')
                    ->where('id', $assignment->id)
                    ->update(['status' => 'completed', 'completed_at' => now(), 'updated_at' => now()]);
                Student::whereKey($student->id)->increment('points', $activity->xp_reward);
            }
        });

        return back()->with('success', "Activity completion saved for {$student->user->name}.");
    }

    public function reports(Request $request)
    {
        $students = $this->assignedStudents()->with(['user', 'schoolClass'])->orderBy('admission_number')->get();
        $report = null;
        $student = null;
        $dateRange = $this->validatedDateRange($request);

        if ($request->filled('student_id')) {
            $student = $students->firstWhere('id', (int) $request->input('student_id'));
            abort_if(!$student, 404);
            $report = $this->buildReport($student, $dateRange);
        }

        return view('teacher.reports', compact('students', 'student', 'report', 'dateRange'));
    }

    public function exportLearnerReport(Request $request, Student $student)
    {
        abort_unless($this->assignedStudents()->whereKey($student->id)->exists(), 404);
        $dateRange = $this->validatedDateRange($request);
        $report = $this->buildReport($student, $dateRange);
        $filename = 'learner-report-' . $student->admission_number . '.csv';

        return response()->streamDownload(function () use ($report) {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Section', 'Item', 'Value']);
            fputcsv($output, ['Profile', 'Admission number', $report['student']->admission_number]);
            fputcsv($output, ['Profile', 'Learner', $report['student']->user->name]);
            fputcsv($output, ['Profile', 'Learning track', $report['student']->learning_track]);
            fputcsv($output, ['Profile', 'Accessibility mode', $report['student']->accessibility_mode]);
            foreach ($report['attendance'] as $status => $count) {
                fputcsv($output, ['Attendance', $status, $count]);
            }
            foreach ($report['energy'] as $battery => $count) {
                fputcsv($output, ['Energy battery', $battery, $count]);
            }
            foreach ($report['milestones'] as $milestone) {
                fputcsv($output, ['IEP milestone', $milestone->goal_title, $milestone->progress_percent . '%']);
            }
            foreach ($report['results'] as $result) {
                fputcsv($output, ['Exam result', $result->exam->title, $result->score]);
            }
            foreach ($report['pulses'] as $pulse) {
                fputcsv($output, ['Pulse', $pulse->created_at->toDateString(), $pulse->mood_status . ' | ' . $pulse->learning_response . ' | ' . $pulse->teacher_note . ' | Guardian reply: ' . ($pulse->parent_reply ?? '')]);
            }
            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function validatedDateRange(Request $request): array
    {
        return $request->validate([
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ]);
    }

    private function buildReport(Student $student, array $dateRange): array
    {
        $inRange = function ($query, string $column = 'created_at') use ($dateRange) {
            if (!empty($dateRange['start_date'])) {
                $query->whereDate($column, '>=', $dateRange['start_date']);
            }
            if (!empty($dateRange['end_date'])) {
                $query->whereDate($column, '<=', $dateRange['end_date']);
            }

            return $query;
        };

        $attendanceRows = $inRange(Attendance::where('student_id', $student->id), 'date')->get();
        $attendance = collect(['present', 'sensory_rest', 'absent'])
            ->mapWithKeys(fn ($status) => [$status => $attendanceRows->where('status', $status)->count()]);
        $energy = collect(['100%', '60%', 'low_battery'])
            ->mapWithKeys(fn ($battery) => [$battery => $attendanceRows->where('energy_battery', $battery)->count()]);

        return [
            'student' => $student->loadMissing(['user', 'schoolClass']),
            'attendance' => $attendance,
            'energy' => $energy,
            'milestones' => $inRange(IepMilestone::where('student_id', $student->id))->latest()->get(),
            'results' => $inRange(
                Result::with('exam')
                    ->where('student_id', $student->id)
                    ->whereHas('exam', fn ($query) => $query->whereIn('class_id', $this->assignedClasses()->select('id')))
            )->latest()->get(),
            'pulses' => $inRange(StudentProgressLog::where('student_id', $student->id))->latest()->take(10)->get(),
        ];
    }

    private function parseQuestions(string $text): array
    {
        $lines = preg_split('/\r\n|\r|\n/', str_replace(["\r\n", "\r"], "\n", $text));
        $groups = [];
        $current = null;

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (preg_match('/^(?:question\s*)?\d{1,3}[.)\s:-]+(.+)$/i', $line, $match)) {
                if ($current !== null) {
                    $groups[] = $current;
                }
                $current = ['question' => trim($match[1]), 'options' => []];
            } elseif ($current !== null && preg_match('/^[A-H][.)]\s*(.+)$/i', $line, $match)) {
                $current['options'][] = trim($match[1]);
            } elseif ($current !== null) {
                $current['question'] .= ' ' . $line;
            }
        }
        if ($current !== null) {
            $groups[] = $current;
        }

        if (!$groups) {
            $paragraphs = array_values(array_filter(array_map('trim', $lines)));
            if (count($paragraphs) > 1) {
                $groups = array_map(fn ($paragraph) => ['question' => $paragraph, 'options' => []], $paragraphs);
            } else {
                $groups = [['question' => $text, 'options' => []]];
            }
        }

        return array_map(fn ($group) => [
            'question_text' => $group['question'],
            'options_text' => implode("\n", $group['options']),
            'correct_answer' => '',
            'points' => 10,
        ], $groups);
    }
}
