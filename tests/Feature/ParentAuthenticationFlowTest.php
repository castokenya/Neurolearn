<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\StudentProgressLog;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentAuthenticationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guardian_login_redirects_directly_to_parent_portal(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Guardians sign in with the email address registered by School Administration');

        $this->post(route('login'), [
            'email' => $parent->email,
            'password' => 'password',
        ])->assertRedirect(route('parent.dashboard'));

        $this->get(route('dashboard'))->assertRedirect(route('parent.dashboard'));
        $this->get(route('parent.dashboard'))->assertOk();
    }

    public function test_dashboard_redirects_each_supported_role_to_its_own_portal(): void
    {
        foreach ([
            'admin' => 'admin.dashboard',
            'teacher' => 'teacher.dashboard',
            'parent' => 'parent.dashboard',
            'student' => 'student.dashboard',
        ] as $role => $route) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertRedirect(route($route));
        }
    }

    public function test_parent_pages_and_check_in_replies_are_scoped_to_their_linked_learners(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $otherParent = User::factory()->create(['role' => 'parent']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $ownStudent = $this->createStudent($parent, 'NLH-2026-201', 'Own Learner');
        $otherStudent = $this->createStudent($otherParent, 'NLH-2026-202', 'Other Learner');

        $ownLog = $this->createProgressLog($ownStudent, $teacher, 'Own learner update');
        $otherLog = $this->createProgressLog($otherStudent, $teacher, 'Private other learner update');

        $this->actingAs($parent)
            ->get(route('parent.dashboard'))
            ->assertOk()
            ->assertSee('Own Learner')
            ->assertDontSee('Other Learner');

        $this->get(route('parent.checkins.index'))
            ->assertOk()
            ->assertSee('Own learner update')
            ->assertDontSee('Private other learner update');

        $this->post(route('parent.checkins.reply', $otherLog), [
            'parent_reply' => 'This must not be stored.',
        ])->assertNotFound();

        $this->post(route('parent.checkins.reply', $ownLog), [
            'parent_reply' => 'Thank you for the update.',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_progress_logs', [
            'id' => $ownLog->id,
            'parent_reply' => 'Thank you for the update.',
        ]);
        $this->assertDatabaseMissing('student_progress_logs', [
            'id' => $otherLog->id,
            'parent_reply' => 'This must not be stored.',
        ]);
    }

    public function test_non_parent_roles_cannot_open_parent_routes(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)
            ->get(route('parent.dashboard'))
            ->assertForbidden();
    }

    public function test_parent_home_note_is_saved_only_for_a_linked_learner_with_an_assigned_teacher(): void
    {
        $parent = User::factory()->create(['role' => 'parent']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $student = $this->createStudent($parent, 'NLH-2026-203', 'Home Note Learner');
        $class = SchoolClass::create([
            'name' => 'Sensory Foundation',
            'support_tier' => 'Sensory Foundation',
            'teacher_id' => $teacher->id,
        ]);
        $student->update(['class_id' => $class->id]);

        $this->actingAs($parent)
            ->post(route('parent.checkins.note'), [
                'student_id' => $student->id,
                'mood_status' => 'Calm & Well-Rested',
                'parent_note' => 'Ready for a quiet start.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('student_progress_logs', [
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'parent_id' => $parent->id,
            'teacher_note' => '',
            'parent_reply' => 'Ready for a quiet start.',
        ]);
    }

    private function createStudent(User $parent, string $admissionNumber, string $name): Student
    {
        $studentUser = User::factory()->create(['name' => $name, 'role' => 'student']);

        return Student::create([
            'user_id' => $studentUser->id,
            'parent_id' => $parent->id,
            'admission_number' => $admissionNumber,
        ]);
    }

    private function createProgressLog(Student $student, User $teacher, string $note): StudentProgressLog
    {
        return StudentProgressLog::create([
            'student_id' => $student->id,
            'teacher_id' => $teacher->id,
            'mood_status' => 'Calm & Focused',
            'learning_response' => 'Thriving with Visuals',
            'teacher_note' => $note,
        ]);
    }
}
