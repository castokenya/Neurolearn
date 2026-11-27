<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\SchoolClass;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTeacherTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_teacher_with_a_supplied_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Initial Password (leave blank to auto-generate)')
            ->assertSee('name="password"', false);

        $this->post(route('admin.teachers.store'), [
            'name' => 'Taylor Teacher',
            'email' => 'taylor@example.test',
            'password' => 'TeacherPass123!',
        ])
            ->assertRedirect();

        $teacher = User::where('email', 'taylor@example.test')->firstOrFail();

        $this->assertSame('teacher', $teacher->role);
        $this->assertTrue(Hash::check('TeacherPass123!', $teacher->password));
    }

    public function test_admin_can_create_a_teacher_with_an_auto_generated_password(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->post(route('admin.teachers.store'), [
                'name' => 'Jordan Teacher',
                'email' => 'jordan@example.test',
            ]);

        $response->assertRedirect()->assertSessionHas('success');

        $teacher = User::where('email', 'jordan@example.test')->firstOrFail();
        $successMessage = session('success');

        $this->assertSame('teacher', $teacher->role);
        $this->assertSame(1, preg_match('/Temporary Password: (.+)$/', $successMessage, $matches));
        $this->assertSame(10, strlen($matches[1]));
        $this->assertTrue(Hash::check($matches[1], $teacher->password));
    }

    public function test_admin_can_update_teacher_details_assign_grade_classes_and_reset_password(): void
    {
        $this->seed(\Database\Seeders\GradeClassSeeder::class);
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'password' => 'OriginalTeacher123!',
        ]);
        $gradeOne = SchoolClass::where('name', 'Grade 1')->firstOrFail();
        $gradeTwo = SchoolClass::where('name', 'Grade 2')->firstOrFail();
        $legacyClass = SchoolClass::create([
            'name' => 'Legacy Support Group',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee($teacher->name)
            ->assertSee($teacher->email)
            ->assertSee('Active')
            ->assertSee('Grade 1');

        $this->put(route('admin.teachers.update', $teacher), [
            'name' => 'Taylor Updated',
            'email' => 'taylor-updated@example.test',
            'phone' => '0712 345 678',
            'class_ids' => [$gradeOne->id, $gradeTwo->id],
            'password' => 'UpdatedTeacher123!',
        ])
            ->assertRedirect(route('admin.classes.index'))
            ->assertSessionHas('success');

        $teacher->refresh();
        $this->assertSame('Taylor Updated', $teacher->name);
        $this->assertSame('taylor-updated@example.test', $teacher->email);
        $this->assertSame('+254712345678', $teacher->phone);
        $this->assertTrue(Hash::check('UpdatedTeacher123!', $teacher->password));
        $this->assertSame([$gradeOne->id, $gradeTwo->id], $teacher->schoolClasses()->orderBy('id')->pluck('id')->all());
        $this->assertNull($legacyClass->fresh()->teacher_id);
    }

    public function test_teacher_update_rejects_duplicate_email_and_non_grade_class(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherUser = User::factory()->create(['email' => 'taken@example.test']);
        $legacyClass = SchoolClass::create(['name' => 'Legacy Support Group']);

        $this->actingAs($admin)
            ->put(route('admin.teachers.update', $teacher), [
                'name' => $teacher->name,
                'email' => $otherUser->email,
                'class_ids' => [$legacyClass->id],
            ])
            ->assertSessionHasErrors(['email', 'class_ids.0']);

        $this->assertSame($teacher->email, $teacher->fresh()->email);
        $this->assertNull($legacyClass->fresh()->teacher_id);
    }

    public function test_admin_can_delete_teacher_after_unassigning_their_classes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = SchoolClass::create([
            'name' => 'Grade 1',
            'teacher_id' => $teacher->id,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.teachers.destroy', $teacher))
            ->assertRedirect(route('admin.classes.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $teacher->id]);
        $this->assertDatabaseHas('school_classes', [
            'id' => $class->id,
            'teacher_id' => null,
        ]);
    }

    public function test_admin_layout_displays_validation_and_flash_errors(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->withSession([
                'error' => 'The requested change could not be completed.',
                'success' => 'A prior change was saved.',
            ])
            ->get(route('admin.reports.index'))
            ->assertOk()
            ->assertSee('The requested change could not be completed.')
            ->assertSee('A prior change was saved.');

        $this->from(route('admin.classes.index'))
            ->post(route('admin.teachers.store'), [])
            ->assertRedirect(route('admin.classes.index'));

        $this->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('Please review the following:')
            ->assertSee('The name field is required.')
            ->assertSee('The email field is required.');
    }
}
