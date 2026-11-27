<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminStudentEnrollmentCardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_search_filter_and_sort_enrollment_cards(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $guardian = User::factory()->create([
            'name' => 'Morgan Guardian',
            'phone' => '+254700123456',
            'role' => 'parent',
        ]);
        $class = SchoolClass::create([
            'name' => 'Support Class A',
            'support_tier' => 'Sensory Foundation',
        ]);
        $firstStudent = $this->createStudent('Alex Learner', 'ADM-001', $class, [
            'parent_id' => $guardian->id,
            'stream' => 'Blue',
        ]);
        $secondStudent = $this->createStudent('Jamie Learner', 'ADM-002', null, [
            'is_active' => false,
            'stream' => 'Green',
        ]);
        Student::whereKey($firstStudent->id)->update(['created_at' => '2025-01-01 00:00:00']);
        Student::whereKey($secondStudent->id)->update(['created_at' => '2026-01-01 00:00:00']);

        $this->actingAs($admin)
            ->get(route('admin.students.index', ['search' => 'Morgan Guardian']))
            ->assertOk()
            ->assertSee('Alex Learner')
            ->assertDontSee('Jamie Learner')
            ->assertSee('Total Enrolled Students')
            ->assertSee('Active Students')
            ->assertSee('Inactive Students')
            ->assertSee('NeuroLearn Hub')
            ->assertSee('Blue')
            ->assertSee('No student photo available');

        $this->get(route('admin.students.index', [
            'class' => $class->id,
            'stream' => 'Blue',
            'status' => 'active',
            'sort' => 'name_desc',
        ]))
            ->assertOk()
            ->assertSee('Alex Learner')
            ->assertDontSee('Jamie Learner');

        $this->get(route('admin.students.index', ['search' => '700123456']))
            ->assertOk()
            ->assertSee('Alex Learner')
            ->assertDontSee('Jamie Learner');
        $this->get(route('admin.students.index', ['search' => '0700123456']))
            ->assertOk()
            ->assertSee('Alex Learner')
            ->assertDontSee('Jamie Learner');

        $this->get(route('admin.students.index', ['sort' => 'name_desc']))
            ->assertSeeInOrder(['Jamie Learner', 'Alex Learner']);
        $this->get(route('admin.students.index', ['sort' => 'oldest']))
            ->assertSeeInOrder(['Alex Learner', 'Jamie Learner']);
        $this->get(route('admin.students.index', ['sort' => 'recent']))
            ->assertSeeInOrder(['Jamie Learner', 'Alex Learner']);

        $this->assertSame(2, Student::count());
        $this->assertSame(1, Student::where('is_active', true)->count());
        $this->assertSame(1, Student::where('is_active', false)->count());
        $this->assertDatabaseHas('students', ['id' => $firstStudent->id]);
        $this->assertDatabaseHas('students', ['id' => $secondStudent->id]);
    }

    public function test_admin_can_update_student_card_details_and_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent('Alex Learner', 'ADM-001');
        $student->update(['profile_photo_path' => 'student-profiles/old-photo.png']);
        Storage::disk('public')->put('student-profiles/old-photo.png', 'old image');
        $guardian = User::factory()->create(['role' => 'parent', 'name' => 'Morgan Guardian']);
        $student->update(['parent_id' => $guardian->id]);
        $class = SchoolClass::create([
            'name' => 'Support Class B',
            'support_tier' => 'Structured Visual Support',
        ]);
        $photo = UploadedFile::fake()->createWithContent(
            'student.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l+UAAAAASUVORK5CYII=')
        );

        $this->actingAs($admin)
            ->put(route('admin.students.update', $student), [
                'name' => 'Alex Updated',
                'admission_number' => 'ADM-001',
                'class_id' => $class->id,
                'stream' => 'Gold',
                'gender' => 'Non-binary',
                'guardian_name' => 'Morgan Updated',
                'guardian_phone' => '0700123456',
                'is_active' => '0',
                'profile_photo' => $photo,
            ])
            ->assertRedirect(route('admin.students.show', $student))
            ->assertSessionHas('success');

        $student->refresh();
        $this->assertSame('Alex Updated', $student->user->name);
        $this->assertSame('ADM-001', $student->admission_number);
        $this->assertSame($class->id, $student->class_id);
        $this->assertSame('Gold', $student->stream);
        $this->assertSame('Non-binary', $student->gender);
        $this->assertSame('Morgan Updated', $student->guardian_name);
        $this->assertSame('+254700123456', $student->guardian_phone);
        $this->assertSame('Morgan Updated', $guardian->fresh()->name);
        $this->assertSame('+254700123456', $guardian->fresh()->phone);
        $this->assertFalse($student->is_active);
        Storage::disk('public')->assertMissing('student-profiles/old-photo.png');
        Storage::disk('public')->assertExists($student->profile_photo_path);
    }

    public function test_admin_can_view_profile_and_delete_student_without_reloading_list(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $student = $this->createStudent('Alex Learner', 'ADM-001');
        $student->update(['profile_photo_path' => 'student-profiles/alex.png']);
        Storage::disk('public')->put('student-profiles/alex.png', 'image');
        $studentUser = $student->user;

        $this->actingAs($admin)
            ->get(route('admin.students.show', $student))
            ->assertOk()
            ->assertSee('Alex Learner')
            ->assertSee('View Profile')
            ->assertSee('Update Student')
            ->assertSee('Delete Student');

        $this->deleteJson(route('admin.students.destroy', $student))
            ->assertOk()
            ->assertJson(['message' => 'Student deleted successfully.']);

        $this->assertDatabaseMissing('students', ['id' => $student->id]);
        $this->assertDatabaseMissing('users', ['id' => $studentUser->id]);
        Storage::disk('public')->assertMissing('student-profiles/alex.png');
    }

    private function createStudent(string $name, string $admissionNumber, ?SchoolClass $class = null, array $attributes = []): Student
    {
        $user = User::factory()->create(['name' => $name, 'role' => 'student']);

        return Student::create(array_merge([
            'user_id' => $user->id,
            'class_id' => $class?->id,
            'admission_number' => $admissionNumber,
        ], $attributes));
    }
}
