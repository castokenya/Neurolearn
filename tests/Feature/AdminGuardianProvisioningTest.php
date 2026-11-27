<?php

namespace Tests\Feature;

use App\Mail\ParentNotificationMail;
use App\Models\FeePayment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminGuardianProvisioningTest extends TestCase
{
    use RefreshDatabase;

    public function test_admission_provisions_and_reuses_one_guardian_account_for_siblings(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $class = SchoolClass::create(['name' => 'Visual Learning Group']);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), $this->studentAdmissionData([
                'admission_number' => 'NLH-2026-301',
                'school_class_id' => $class->id,
                'login_mode' => 'visual_pin',
                'picture_pin' => 'sun-tree-fish',
                'auto_read_aloud' => '1',
                'guardian_name' => 'Guardian One',
                'guardian_email' => 'GUARDIAN@example.test ',
                'guardian_phone' => '0712 345 678',
                'guardian_password' => 'InitialGuardian123!',
                'initial_fee_due' => 12500,
            ]))
            ->assertRedirect(route('admin.students.index'));
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('guardian@example.test')
            && in_array('Your temporary password: InitialGuardian123!', $mail->lines, true));
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('learner@example.test')
            && collect($mail->lines)->contains(fn ($line) => str_starts_with($line, 'Temporary password: ')));

        $guardian = User::where('email', 'guardian@example.test')->firstOrFail();
        $firstStudent = Student::where('admission_number', 'NLH-2026-301')->firstOrFail();
        $this->assertSame('parent', $guardian->role);
        $this->assertSame($guardian->id, $firstStudent->parent_id);
        $this->assertSame('+254712345678', $guardian->phone);
        $this->assertSame($class->id, $firstStudent->class_id);
        $this->assertSame('visual_pin', $firstStudent->accessibility_mode);
        $this->assertSame('sun-tree-fish', $firstStudent->visual_pin);
        $this->assertTrue($firstStudent->audio_narration);
        $this->assertSame(0, $firstStudent->points);
        $this->assertSame(1, $firstStudent->streak_days);
        $this->assertSame([
            'prefers_literal' => true,
            'calm_default' => false,
        ], $firstStudent->sensory_preferences);
        $this->assertTrue(Hash::check('InitialGuardian123!', $guardian->password));
        $this->assertDatabaseHas('fee_payments', [
            'student_id' => $firstStudent->id,
            'guardian_id' => $guardian->id,
            'amount_due' => 12500,
        ]);
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Link / Update Guardian')
            ->assertSee('guardian@example.test')
            ->assertSee('Learner One')
            ->assertSee('Temporary admission credentials')
            ->assertSee('InitialGuardian123!')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertDontSee('InitialGuardian123!')
            ->assertDontSee('Temporary admission credentials');

        $this->post(route('admin.students.store'), $this->studentAdmissionData([
            'admission_number' => 'NLH-2026-302',
            'student_name' => 'Sibling Learner',
            'student_email' => 'sibling@example.test',
            'parent_email' => 'guardian@example.test',
            'parent_password' => 'IgnoredPassword123!',
        ]))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'Existing guardian account reused'));

        $sibling = Student::where('admission_number', 'NLH-2026-302')->firstOrFail();
        $this->assertSame($guardian->id, $sibling->parent_id);
        $this->assertSame(1, User::where('email', 'guardian@example.test')->count());
        $this->assertTrue(Hash::check('InitialGuardian123!', $guardian->fresh()->password));
    }

    public function test_admin_can_link_a_guardian_and_reset_their_password(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $guardian = User::factory()->create(['role' => 'parent']);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::create([
            'user_id' => $studentUser->id,
            'admission_number' => 'NLH-2026-303',
        ]);
        FeePayment::create([
            'student_id' => $student->id,
            'guardian_id' => null,
            'term' => 'Term 1 - 2026',
            'amount_due' => 1000,
            'amount_paid' => 0,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.students.guardian', $student), [
                'parent_email' => $guardian->email,
                'parent_password' => 'ResetGuardian123!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', fn ($message) => ! str_contains($message, 'ResetGuardian123!'));

        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo($guardian->email)
            && $mail->title === 'Your NeuroLearn password was updated');
        $this->assertSame($guardian->id, $student->fresh()->parent_id);
        $this->assertTrue(Hash::check('ResetGuardian123!', $guardian->fresh()->password));
        $this->assertDatabaseHas('fee_payments', [
            'student_id' => $student->id,
            'guardian_id' => $guardian->id,
        ]);
    }

    public function test_guardian_email_cannot_take_over_a_non_parent_user_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), $this->studentAdmissionData([
                'admission_number' => 'NLH-2026-304',
                'parent_email' => $teacher->email,
            ]))
            ->assertSessionHasErrors('guardian_email');

        $this->assertDatabaseMissing('students', ['admission_number' => 'NLH-2026-304']);
        $this->assertSame('teacher', $teacher->fresh()->role);
    }

    public function test_admission_form_posts_to_the_admin_store_route(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('action="'.route('admin.students.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="school_class_id"', false)
            ->assertSee('name="login_mode"', false)
            ->assertSee('name="guardian_email"', false)
            ->assertSee('type="submit"', false)
            ->assertSee('Complete Admission & Generate Accounts', false);

        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($teacher)
            ->get(route('admin.students.create'))
            ->assertForbidden();
        $this->post(route('admin.students.store'), [])
            ->assertForbidden();
    }

    public function test_duplicate_student_email_and_admission_number_return_validation_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $existingUser = User::factory()->create([
            'email' => 'learner@example.test',
            'role' => 'student',
        ]);
        Student::create([
            'user_id' => $existingUser->id,
            'admission_number' => 'NLH-2026-300',
        ]);

        $this->from(route('admin.students.create'))
            ->actingAs($admin)
            ->post(route('admin.students.store'), $this->studentAdmissionData())
            ->assertRedirect(route('admin.students.create'))
            ->assertSessionHasErrors(['student_email', 'admission_number']);

        $this->get(route('admin.students.create'))
            ->assertOk()
            ->assertSee('Admission could not be completed')
            ->assertSee('learner@example.test');
        $this->assertSame(1, User::where('email', 'learner@example.test')->count());
        $this->assertSame(1, Student::where('admission_number', 'NLH-2026-300')->count());
    }

    public function test_admission_without_guardian_still_creates_student_and_registration_notification(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.students.store'), $this->studentAdmissionData([
                'student_email' => 'LEARNER@example.test ',
                'parent_name' => null,
            ]))
            ->assertRedirect(route('admin.students.index'));

        $student = Student::with('user')->where('admission_number', 'NLH-2026-300')->firstOrFail();
        $this->assertNull($student->parent_id);
        $this->assertSame('learner@example.test', $student->user->email);
        $this->assertDatabaseHas('fee_payments', [
            'student_id' => $student->id,
            'guardian_id' => null,
        ]);
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('learner@example.test')
            && $mail->title === 'Welcome to NeuroLearn');
    }

    private function studentAdmissionData(array $overrides = []): array
    {
        return array_merge([
            'student_name' => 'Learner One',
            'student_email' => 'learner@example.test',
            'admission_number' => 'NLH-2026-300',
            'class_id' => null,
            'learning_track' => 'balanced',
            'accessibility_mode' => 'calm',
            'parent_name' => null,
            'parent_email' => null,
            'parent_phone' => null,
        ], $overrides);
    }
}
