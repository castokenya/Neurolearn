<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\IepMilestone;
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

    public function test_teacher_can_create_and_update_assigned_learner_milestones(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $otherClass = $this->createClassWithLearner($otherTeacher, 'NLH-2026-904');
        $student = $class->students->first();
        $otherStudent = $otherClass->students->first();

        $this->actingAs($teacher)
            ->post(route('teacher.iep.store'), [
                'student_id' => $student->id,
                'domain' => 'Communication',
                'goal_title' => 'Request a sensory break',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $milestone = IepMilestone::where('student_id', $student->id)->firstOrFail();
        $this->patch(route('teacher.iep.update', $milestone), [
            'progress_percent' => 100,
            'status' => 'in_progress',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('iep_milestones', [
            'id' => $milestone->id,
            'progress_percent' => 100,
            'status' => 'achieved',
        ]);

        $otherMilestone = IepMilestone::create([
            'student_id' => $otherStudent->id,
            'created_by' => $otherTeacher->id,
            'domain' => 'Academics',
            'goal_title' => 'Other class milestone',
        ]);
        $this->patch(route('teacher.iep.update', $otherMilestone), [
            'progress_percent' => 50,
            'status' => 'in_progress',
        ])->assertNotFound();
    }

    public function test_teacher_can_assign_an_activity_to_every_learner_in_a_class(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $student = $class->students->first();

        $this->actingAs($teacher)
            ->post(route('teacher.activities.store'), [
                'class_id' => $class->id,
                'title' => 'Quiet reading break',
                'literal_instructions' => 'Read the selected story for five minutes.',
                'activity_type' => 'sensory_task',
                'xp_reward' => 10,
                'due_date' => '2026-12-01',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $activity = Activity::where('title', 'Quiet reading break')->firstOrFail();
        $this->assertSame([$student->id], $activity->students->modelKeys());
        $this->get(route('teacher.activities.index'))
            ->assertOk()
            ->assertSee('Classroom activity created and assigned to enrolled learners.');
    }

    public function test_teacher_can_generate_and_download_a_class_exam_pdf(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);

        $this->actingAs($teacher)
            ->post(route('teacher.exams.grade-one-iq'), ['class_id' => $class->id])
            ->assertRedirect(route('teacher.exams.index'))
            ->assertSessionHas('success');

        $exam = Exam::with('questions')->where('class_id', $class->id)->firstOrFail();
        $this->assertCount(20, $exam->questions);

        $this->get(route('teacher.exams.pdf', $exam))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="grade-1-iq-reasoning-exam.pdf"');

        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($otherTeacher)
            ->get(route('teacher.exams.pdf', $exam))
            ->assertNotFound();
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
        $this->assertTrue($exam->is_published);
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

    public function test_teacher_published_exam_is_available_for_students_to_start_and_submit(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $student = $class->students->first();

        $this->actingAs($teacher)->post(route('teacher.exams.store'), [
            'title' => 'Calm nature quiz',
            'class_id' => $class->id,
            'literal_instructions' => 'Choose one answer.',
            'questions' => [
                [
                    'question_text' => 'Which is a plant?',
                    'options_text' => "Tree\nStone",
                    'correct_answer' => 'Tree',
                    'points' => 5,
                ],
            ],
        ])->assertRedirect(route('teacher.exams.index'));

        $exam = Exam::with('questions')->where('title', 'Calm nature quiz')->firstOrFail();
        $question = $exam->questions->first();

        $this->actingAs($student->user);
        $this->get(route('student.exams'))
            ->assertOk()
            ->assertSee('Calm nature quiz')
            ->assertSee('Start Exam');
        $this->get(route('student.exam.take', $exam))
            ->assertOk()
            ->assertSee('Finish & Submit', false);

        $this->post(route('student.exam.submit', $exam), [
            'answers' => [$question->id => 'Tree'],
        ])->assertRedirect(route('student.exam.result', $exam));

        $this->assertDatabaseHas('results', [
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'score' => 5,
        ]);
    }

    public function test_teacher_can_import_and_review_a_pdf_exam_for_an_assigned_class(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);
        $pdf = new \Dompdf\Dompdf();
        $pdf->loadHtml('<p>1. Which shape has three sides?</p><p>A. Triangle</p><p>B. Circle</p>');
        $pdf->render();

        $this->actingAs($teacher)
            ->post(route('teacher.exams.preview'), [
                'title' => 'Shape Review',
                'subject' => 'Mathematics',
                'class_id' => $class->id,
                'document' => \Illuminate\Http\UploadedFile::fake()->createWithContent('shape-review.pdf', $pdf->output()),
            ])
            ->assertOk()
            ->assertSee('Review extracted exam')
            ->assertSee('Shape Review')
            ->assertSee('Which shape has three sides?');
    }

    public function test_unreadable_pdf_returns_a_validation_message_instead_of_a_server_error(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = $this->createClassWithLearner($teacher);

        $this->actingAs($teacher)
            ->post(route('teacher.exams.preview'), [
                'title' => 'Unreadable PDF',
                'class_id' => $class->id,
                'document' => \Illuminate\Http\UploadedFile::fake()->create('broken.pdf', 1, 'application/pdf'),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('document');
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
