<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\GradeClassSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminGradeRestrictionTest extends TestCase
{
    use RefreshDatabase;

    public function test_grade_seeder_creates_only_grade_one_through_grade_seven(): void
    {
        $this->seed(GradeClassSeeder::class);

        $this->assertSame(
            SchoolClass::GRADE_NAMES,
            SchoolClass::orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_admission_form_only_offers_grade_one_through_grade_seven(): void
    {
        $this->seed(GradeClassSeeder::class);
        SchoolClass::create(['name' => 'Grade 8']);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.students.create'));

        $response->assertOk();
        foreach (SchoolClass::GRADE_NAMES as $grade) {
            $response->assertSee($grade);
        }
        $response->assertDontSee('Grade 8');
    }

    public function test_student_admission_rejects_a_class_outside_grade_one_through_grade_seven(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $gradeEight = SchoolClass::create(['name' => 'Grade 8']);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), [
                'student_name' => 'Learner One',
                'student_email' => 'learner@example.test',
                'admission_number' => 'NLH-2026-801',
                'school_class_id' => $gradeEight->id,
                'learning_track' => 'balanced',
                'login_mode' => 'calm',
            ])
            ->assertSessionHasErrors('school_class_id');

        $this->assertDatabaseMissing('users', ['email' => 'learner@example.test']);
        $this->assertDatabaseMissing('students', ['admission_number' => 'NLH-2026-801']);
    }
}
