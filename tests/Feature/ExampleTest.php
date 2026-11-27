<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_displays_sign_in_and_alternate_account_links(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Student Picture PIN Login')
            ->assertSee(route('student.picture-login'), false)
            ->assertSee('Register')
            ->assertSee(route('register'), false);
    }

    public function test_authenticated_homepage_redirects_directly_to_the_role_dashboard(): void
    {
        $dashboards = [
            'admin' => 'admin.dashboard',
            'teacher' => 'teacher.dashboard',
            'parent' => 'parent.dashboard',
            'student' => 'student.dashboard',
        ];

        foreach ($dashboards as $role => $dashboard) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)
                ->get('/')
                ->assertRedirect(route($dashboard));
        }
    }
}
