<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAacBoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_goals_page_is_replaced_with_an_accessible_aac_board(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        Student::create([
            'user_id' => $user->id,
            'admission_number' => 'NLH-2026-AAC',
        ]);

        $this->actingAs($user)
            ->get(route('student.iep'))
            ->assertOk()
            ->assertSee('AAC Help &amp; Communication Board', false)
            ->assertSee('I need help')
            ->assertSee('I need a break')
            ->assertSee('Feelings')
            ->assertSee('Activities')
            ->assertSee('People')
            ->assertSee('Say message')
            ->assertSee('aria-live="polite"', false)
            ->assertDontSee('Total Goals')
            ->assertDontSee('My Goals');
    }

    public function test_student_navigation_links_to_aac_help_instead_of_goals(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        Student::create([
            'user_id' => $user->id,
            'admission_number' => 'NLH-2026-AAC-NAV',
        ]);

        $this->actingAs($user)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('AAC Help')
            ->assertDontSee('My Goals');
    }
}
