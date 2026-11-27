<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Club;
use App\Models\ClubChallenge;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_sign_in_with_admission_email_and_temporary_password(): void
    {
        $student = $this->createStudent(password: 'password123');

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('password123');

        $this->post(route('login'), [
            'email' => $student->user->email,
            'password' => 'password123',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student->user);
        $this->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Open Study Helper"', false)
            ->assertSee('class="ai-helper-trigger"', false)
            ->assertSee('Your progress')
            ->assertSee('Your recent wins');
    }

    public function test_student_dashboard_shows_real_activity_completion_progress(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = SchoolClass::create([
            'name' => 'Learning Group',
            'support_tier' => 'Inclusive',
            'teacher_id' => $teacher->id,
        ]);
        $student = $this->createStudent(classId: $class->id);
        $completed = Activity::create([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'title' => 'Completed activity',
            'literal_instructions' => 'Practice one step.',
            'activity_type' => 'visual_worksheet',
        ]);
        Activity::create([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'title' => 'Next activity',
            'literal_instructions' => 'Try the next step.',
            'activity_type' => 'visual_worksheet',
        ]);
        $student->activities()->attach($completed->id, [
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $this->actingAs($student->user)
            ->get(route('student.dashboard'))
            ->assertOk()
            ->assertSee('1 / 2')
            ->assertSee('aria-valuenow="50"', false)
            ->assertSee('You have completed 1 activity.');
    }

    public function test_picture_pin_login_uses_the_pin_configured_during_admission(): void
    {
        $student = $this->createStudent(
            accessibilityMode: 'visual_pin',
            visualPin: 'star-rocket-cat'
        );

        $this->get(route('student.picture-login'))
            ->assertOk()
            ->assertSee($student->user->name);

        $this->post(route('student.picture-login.submit'), [
            'student_id' => $student->id,
            'pin_input' => 'star-rocket-cat',
        ])->assertRedirect(route('student.dashboard'));

        $this->assertAuthenticatedAs($student->user);
    }

    public function test_student_activity_page_loads_and_completion_awards_xp_only_once(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $class = SchoolClass::create([
            'name' => 'Visual Support',
            'support_tier' => 'Inclusive',
            'teacher_id' => $teacher->id,
        ]);
        $student = $this->createStudent(classId: $class->id);
        $activity = Activity::create([
            'class_id' => $class->id,
            'teacher_id' => $teacher->id,
            'title' => 'Picture sequence',
            'literal_instructions' => 'Put the three pictures in order.',
            'activity_type' => 'visual_worksheet',
            'xp_reward' => 10,
        ]);

        $this->actingAs($student->user)
            ->get(route('student.activities'))
            ->assertOk()
            ->assertSee('Chess Practice')
            ->assertSee('use the arrow keys to move')
            ->assertSee('id="chess-board"', false)
            ->assertSee('Picture sequence')
            ->assertSee('Put the three pictures in order.');

        $url = route('student.activities.complete', $activity);
        $this->post($url)->assertRedirect();
        $this->post($url)->assertRedirect();

        $this->assertDatabaseHas('students', ['id' => $student->id, 'points' => 10]);
        $this->assertDatabaseHas('activity_student', [
            'activity_id' => $activity->id,
            'student_id' => $student->id,
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('activity_student', 1);
    }

    public function test_student_gazette_has_a_separate_index_and_submission_page(): void
    {
        $student = $this->createStudent();

        $this->actingAs($student->user)
            ->get(route('student.gazette.index'))
            ->assertOk()
            ->assertViewIs('student.gazette')
            ->assertSee('Write for the School Gazette')
            ->assertSee(route('student.gazette.store'), false)
            ->assertDontSee('panel-gazette');

        $this->post(route('student.gazette.store'), [
            'title' => 'A day at chess club',
            'category' => 'Chess Recap',
            'content' => 'We played a friendly chess game and learned how the knight moves.',
        ])->assertRedirect(route('student.gazette.index'));

        $this->assertDatabaseHas('gazette_posts', [
            'student_id' => $student->id,
            'title' => 'A day at chess club',
            'status' => 'pending',
        ]);
    }

    public function test_chess_club_shows_playable_board_and_progressive_hints(): void
    {
        $student = $this->createStudent();
        $club = Club::create([
            'name' => 'Chess & Strategy',
            'category' => 'Games',
            'description' => 'A calm place to learn chess.',
        ]);
        $club->students()->attach($student->id);
        $challenge = ClubChallenge::create([
            'club_id' => $club->id,
            'title' => 'First Chess Moves',
            'description' => 'Practice a move with a partner.',
            'challenge_type' => 'chess',
            'rules_text' => "Choose one piece.\nMove to a highlighted square.",
            'hint_steps' => ['Look near the middle.', 'Think about how the pieces move.', 'Take one move at a time.'],
        ]);

        $this->actingAs($student->user)
            ->get(route('student.clubs.show', $club))
            ->assertOk()
            ->assertSee('Local two-player chess')
            ->assertSee('Reset Board')
            ->assertSee('Read instructions aloud')
            ->assertSee('focus the board, move with the arrow keys')
            ->assertSee('How to Do This')
            ->assertSee('data-chessboard-id="' . $challenge->id . '"', false);

        $this->postJson(route('student.clubs.hint', $challenge))
            ->assertOk()
            ->assertJson([
                'hint' => 'Look near the middle.',
                'hint_level' => 1,
                'max_hints' => 3,
            ]);
        $this->postJson(route('student.clubs.hint', $challenge))
            ->assertOk()
            ->assertJson([
                'hint' => 'Think about how the pieces move.',
                'hint_level' => 2,
            ]);
    }

    private function createStudent(
        string $password = 'student-password',
        string $accessibilityMode = 'calm',
        ?string $visualPin = null,
        ?int $classId = null
    ): Student {
        $user = User::factory()->create([
            'name' => 'Test learner',
            'role' => 'student',
            'password' => $password,
        ]);

        return Student::create([
            'user_id' => $user->id,
            'class_id' => $classId,
            'admission_number' => 'STUDENT-' . $user->id,
            'accessibility_mode' => $accessibilityMode,
            'visual_pin' => $visualPin,
        ])->load('user');
    }
}
