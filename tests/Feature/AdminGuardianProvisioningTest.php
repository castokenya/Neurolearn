<?php

namespace Tests\Feature;

use App\Models\FeePayment;
use App\Models\Student;
use App\Models\User;
use App\Mail\ParentNotificationMail;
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

        $this->actingAs($admin)
            ->post(route('admin.students.store'), $this->studentAdmissionData([
                'admission_number' => 'NLH-2026-301',
                'parent_email' => 'guardian@example.test',
                'parent_password' => 'InitialGuardian123!',
            ]))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('success', fn ($message) => str_contains($message, 'NLH-2026-301')
                && !str_contains($message, 'InitialGuardian123!'));
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('guardian@example.test')
            && in_array('Your temporary password: InitialGuardian123!', $mail->lines, true));
        Mail::assertSent(ParentNotificationMail::class, fn ($mail) => $mail->hasTo('learner@example.test')
            && collect($mail->lines)->contains(fn ($line) => str_starts_with($line, 'Temporary password: ')));

        $guardian = User::where('email', 'guardian@example.test')->firstOrFail();
        $firstStudent = Student::where('admission_number', 'NLH-2026-301')->firstOrFail();
        $this->assertSame('parent', $guardian->role);
        $this->assertSame($guardian->id, $firstStudent->parent_id);
        $this->assertTrue(Hash::check('InitialGuardian123!', $guardian->password));
        $this->assertDatabaseHas('fee_payments', [
            'student_id' => $firstStudent->id,
            'guardian_id' => $guardian->id,
        ]);
        $this->get(route('admin.students.index'))
            ->assertOk()
            ->assertSee('Link / Update Guardian')
            ->assertSee('guardian@example.test');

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
            ->assertSessionHas('success', fn ($message) => !str_contains($message, 'ResetGuardian123!'));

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
            ->assertSessionHasErrors('parent_email');

        $this->assertDatabaseMissing('students', ['admission_number' => 'NLH-2026-304']);
        $this->assertSame('teacher', $teacher->fresh()->role);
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
            'parent_name' => 'Guardian One',
            'parent_email' => null,
            'parent_phone' => null,
        ], $overrides);
    }
}
