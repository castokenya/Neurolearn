<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubPost;
use App\Models\ClubStream;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherClubsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_clubs_page_only_shows_club_activity_for_assigned_learners(): void
    {
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);

        $assignedClass = SchoolClass::create([
            'name' => 'Visual Learning A',
            'support_tier' => 'Structured Visual Support',
            'teacher_id' => $teacher->id,
        ]);
        $otherClass = SchoolClass::create([
            'name' => 'Visual Learning B',
            'support_tier' => 'Structured Visual Support',
            'teacher_id' => $otherTeacher->id,
        ]);

        $learnerUser = User::factory()->create(['name' => 'Assigned Learner', 'role' => 'student']);
        $learner = Student::create([
            'user_id' => $learnerUser->id,
            'class_id' => $assignedClass->id,
            'admission_number' => 'NLH-2026-101',
        ]);
        $otherLearnerUser = User::factory()->create(['name' => 'Other Teacher Learner', 'role' => 'student']);
        $otherLearner = Student::create([
            'user_id' => $otherLearnerUser->id,
            'class_id' => $otherClass->id,
            'admission_number' => 'NLH-2026-102',
        ]);

        $club = Club::create([
            'name' => 'Art Studio',
            'category' => 'Arts',
            'description' => 'A calm space for creative projects.',
            'meeting_schedule' => 'Fridays at 2 PM',
            'xp_bonus' => 30,
        ]);
        $club->students()->attach($learner->id, ['role' => 'Reporter']);
        $club->students()->attach($otherLearner->id, ['role' => 'Member']);

        ClubPost::create([
            'club_id' => $club->id,
            'student_id' => $learner->id,
            'title' => 'My Color Study',
            'category' => 'Art Journal',
            'content' => 'A short description of the learner’s color study.',
            'is_published' => true,
        ]);
        ClubPost::create([
            'club_id' => $club->id,
            'student_id' => $learner->id,
            'title' => 'Unpublished Draft',
            'category' => 'Art Journal',
            'content' => 'This draft should not be visible.',
            'is_published' => false,
        ]);
        ClubPost::create([
            'club_id' => $club->id,
            'student_id' => $otherLearner->id,
            'title' => 'Other Class Post',
            'category' => 'Art Journal',
            'content' => 'This post belongs to another teacher.',
            'is_published' => true,
        ]);

        ClubStream::create([
            'club_id' => $club->id,
            'started_by' => $teacher->id,
            'title' => 'Campus Art Showcase',
            'stream_url' => 'https://example.com/art-showcase',
            'is_live' => true,
        ]);

        $this->actingAs($teacher)
            ->get(route('teacher.clubs.index'))
            ->assertOk()
            ->assertSee('Participating Learners')
            ->assertSee('Club Memberships')
            ->assertSee('Published Posts')
            ->assertSee('Active Live Broadcasts')
            ->assertSee('Campus Art Showcase')
            ->assertSee('Assigned Learner')
            ->assertSee('Reporter')
            ->assertSee('Fridays at 2 PM')
            ->assertSee('My Color Study')
            ->assertSee('A short description of the learner')
            ->assertDontSee('Other Teacher Learner')
            ->assertDontSee('Other Class Post')
            ->assertDontSee('Unpublished Draft');
    }
}
