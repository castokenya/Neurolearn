<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Mail\ParentNotificationMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use ZipArchive;
use Tests\TestCase;

class TeacherAcademicModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_save_bulk_attendance_only_for_learners_in_their_class(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $otherClass = $this->createClassWithLearner($otherTeacher, 'NLH-2026-902');
        $student = $class->students->first();
        $otherStudent = $otherClass->students->first();

        $this->actingAs($teacher)->post(route('teacher.attendance.store'), [
            'class_id' => $class->id,
            'date' => '2026-11-25',
            'attendance' => [
                ['student_id' => $student->id, 'status' => 'sensory_rest', 'energy_battery' => '60%'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'status' => 'sensory_rest',
            'energy_battery' => '60%',
        ]);
        $this->assertSame(1, DB::table('attendances')->where('student_id', $student->id)->whereDate('date', '2026-11-25')->count());

        $this->actingAs($teacher)->post(route('teacher.attendance.store'), [
            'class_id' => $class->id,
            'date' => '2026-11-26',
            'attendance' => [
                ['student_id' => $otherStudent->id, 'status' => 'present', 'energy_battery' => '100%'],
            ],
        ])->assertSessionHasErrors('attendance');

        $this->assertDatabaseMissing('attendances', ['student_id' => $otherStudent->id]);
    }

    public function test_completing_an_activity_awards_xp_only_once(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $student = $class->students->first();
        $activity = Activity::create([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'title' => 'Visual sequence',
            'literal_instructions' => 'Arrange the cards from first to last.',
            'activity_type' => 'visual_worksheet',
            'xp_reward' => 15,
        ]);
        $activity->students()->attach($student->id, ['status' => 'pending']);

        $this->actingAs($teacher);
        $url = route('teacher.activities.complete', [$activity, $student]);
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'points' => 15]);
        $this->assertDatabaseHas('activity_student', [
            'activity_id' => $activity->id,
            'student_id' => $student->id,
            'status' => 'completed',
        ]);
    }

    public function test_exam_questions_results_and_reports_are_limited_to_assigned_learners(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $otherClass = $this->createClassWithLearner($otherTeacher, 'NLH-2026-903');
        $student = $class->students->first();
        $otherStudent = $otherClass->students->first();

        $this->actingAs($teacher)->post(route('teacher.exams.store'), [
            'title' => 'Sensory science',
            'class_id' => $class->id,
            'literal_instructions' => 'Answer each question in one sentence.',
            'questions' => [
                [
                    'question_text' => 'Name one safe sensory break.',
                    'options_text' => "Quiet room\nHeadphones",
                    'correct_answer' => 'Quiet room',
                    'points' => 10,
                ],
            ],
        ])->assertRedirect(route('teacher.exams.index'));

        $exam = Exam::with('questions')->where('title', 'Sensory science')->firstOrFail();
        $this->assertSame(['Quiet room', 'Headphones'], $exam->questions->first()->options);
        $this->post(route('teacher.exams.results.store', $exam), [
            'student_id' => $student->id,
            'score' => 8,
        ])->assertRedirect();
        $this->assertDatabaseHas('results', ['exam_id' => $exam->id, 'student_id' => $student->id, 'score' => 8]);

        $this->post(route('teacher.exams.results.store', $exam), [
            'student_id' => $otherStudent->id,
            'score' => 10,
        ])->assertNotFound();

        $this->get(route('teacher.reports.index', ['student_id' => $student->id]))
            ->assertOk()
            ->assertSee('Sensory science')
            ->assertDontSee('Other Teacher Learner');

        $this->get(route('teacher.reports.csv', ['student' => $student->id]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_exam_completion_and_teacher_progress_notify_the_linked_guardian(): void
    {
        Mail::fake();
        $teacher = User::factory()->create(['role' => 'teacher']);
        $guardian = User::factory()->create(['role' => 'parent']);
        $class = SchoolClass::create([
            'name' => 'Calm Learning Group',
            'teacher_id' => $teacher->id,
        ]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'parent_id' => $guardian->id,
            'class_id' => $class->id,
            'admission_number' => 'NLH-2026-910',
        ]);
        $exam = Exam::create([
            'title' => 'Gentle maths check-in',
            'class_id' => $class->id,
            'literal_instructions' => 'Choose the answer.',
            'is_published' => true,
        ]);
        $question = ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_text' => 'What is two plus two?',
            'correct_answer' => '4',
            'points' => 5,
        ]);

        $this->actingAs($studentUser)
            ->post(route('student.exam.submit', $exam), ['answers' => [$question->id => '4']])
            ->assertRedirect(route('student.exam.result', $exam));
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($guardian->email)
            && $mail->title === 'A learning check-in is complete'
            && in_array('Score: 5 out of 5', $mail->lines, true));

        $this->actingAs($teacher)
            ->post(route('teacher.progress-logs.store'), [
                'student_id' => $student->id,
                'mood_status' => 'Feeling calm',
                'learning_response' => 'Responded well',
                'teacher_note' => 'You can pause when needed.',
            ])
            ->assertRedirect();
        Mail::assertSent(ParentNotificationMail::class, 2);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($guardian->email)
            && $mail->title === 'Daily progress update');
    }

    public function test_document_extractor_preserves_office_paragraphs_for_question_parsing(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'neurolearn-docx-');
        $archive = new ZipArchive();
        $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $archive->addFromString(
            'word/document.xml',
            '<w:document xmlns:w="urn:word"><w:body><w:p><w:r><w:t>1. Name one way to pause.</w:t></w:r></w:p><w:p><w:r><w:t>2. Choose a calm activity.</w:t></w:r></w:p></w:body></w:document>'
        );
        $archive->close();

        try {
            $text = app(\App\Services\DocumentExtractorService::class)->extract($path, 'docx');
            $this->assertSame("1. Name one way to pause.\n2. Choose a calm activity.", $text);
        } finally {
            unlink($path);
        }
    }

    private function createClassWithLearner(User $teacher, string $admissionNumber = 'NLH-2026-901'): SchoolClass
    {
        $class = SchoolClass::create([
            'name' => 'Structured Visual Support',
            'support_tier' => 'Structured Visual Support',
            'teacher_id' => $teacher->id,
        ]);
        $user = User::factory()->create(['role' => 'student']);
        Student::create([
            'user_id' => $user->id,
            'class_id' => $class->id,
            'admission_number' => $admissionNumber,
        ]);

        return $class->load('students.user');
    }
}
