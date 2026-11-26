<?php

namespace Tests\Feature;

use App\Models\User;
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
}
