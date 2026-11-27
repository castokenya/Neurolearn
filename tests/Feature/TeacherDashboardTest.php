<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_pages_are_available_to_authenticated_teachers(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher);

        foreach ([
            'teacher.dashboard',
            'teacher.classes.index',
            'teacher.checkins.index',
            'teacher.iep.index',
            'teacher.attendance.index',
            'teacher.exams.index',
            'teacher.activities.index',
            'teacher.reports.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }

        $this->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Open navigation"', false)
            ->assertSee('aria-label="Close navigation"', false)
            ->assertSee('aria-label="Open Study Helper"', false)
            ->assertSee('aria-label="Account and password settings"', false)
            ->assertSee('data-endpoint="' . route('ai-helper') . '"', false);
    }

    public function test_teacher_login_does_not_redirect_to_an_admin_intended_url(): void
    {
        $teacher = User::factory()->create([
            'role' => 'teacher',
            'password' => 'TeacherPass123!',
        ]);

        $this->get(route('admin.classes.index'))
            ->assertRedirect(route('login'));

        $this->post(route('login'), [
            'email' => $teacher->email,
            'password' => 'TeacherPass123!',
        ])->assertRedirect(route('teacher.dashboard'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('teacher.dashboard'));

        $this->get(route('teacher.dashboard'))->assertOk();
    }
}
