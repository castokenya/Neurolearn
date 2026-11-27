<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_homepage_displays_the_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee("Unlocking Every Autistic Child's", false)
            ->assertSee('Start Your Journey')
            ->assertSee('Watch Demo')
            ->assertSee('Parent collaboration')
            ->assertSee('Illustrative example, not a customer testimonial.');
    }

    public function test_authenticated_homepage_redirects_to_the_role_dashboard(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)
            ->get('/')
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertRedirect(route('teacher.dashboard'));
    }
}
