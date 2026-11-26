<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\NeuroAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NeuroAiInsightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_insights_use_track_aligned_fallback_when_gemini_is_not_configured(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();
        $student = $this->createStudent(learningTrack: 'visual_step_by_step');

        $insights = app(NeuroAiService::class)->generateParentProgressInsights($student);

        $this->assertFalse($insights['generated_by_ai']);
        $this->assertStringContainsString('no IEP milestones', $insights['progress_summary']);
        $this->assertStringContainsString('one step at a time', $insights['home_support'][0]);
        Http::assertNothingSent();
    }

    public function test_insights_fall_back_when_the_gemini_request_fails(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(['error' => 'unavailable'], 503),
        ]);
        $student = $this->createStudent(learningTrack: 'high_challenge_2e');

        $insights = app(NeuroAiService::class)->generateTeacherLearnerInsights($student);

        $this->assertFalse($insights['generated_by_ai']);
        $this->assertStringContainsString('optional deeper question', $insights['adjustments'][0]);
        Http::assertSent(fn ($request) => !str_contains($request->body(), '"student_id"'));
    }

    public function test_teacher_insights_use_a_valid_gemini_response(): void
    {
        config(['services.gemini.key' => 'test-key']);
        $responseText = json_encode([
            'strengths' => ['The latest log records sustained interest in the activity.'],
            'patterns' => ['The latest check-in records 60% energy.'],
            'adjustments' => ['Offer one clear step, then allow time to respond.'],
        ]);
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => $responseText]]],
                ]],
            ]),
        ]);
        $student = $this->createStudent();

        $insights = app(NeuroAiService::class)->generateTeacherLearnerInsights($student);

        $this->assertTrue($insights['generated_by_ai']);
        $this->assertSame(['The latest log records sustained interest in the activity.'], $insights['strengths']);
        $this->assertSame(['Offer one clear step, then allow time to respond.'], $insights['adjustments']);
    }

    public function test_teacher_insights_are_limited_to_learners_in_their_assigned_classes(): void
    {
        config(['services.gemini.key' => null]);
        $teacher = User::factory()->create(['role' => 'teacher']);
        $otherTeacher = User::factory()->create(['role' => 'teacher']);
        $class = SchoolClass::create([
            'name' => 'Support class',
            'support_tier' => 'Inclusive',
            'teacher_id' => $teacher->id,
        ]);
        $otherClass = SchoolClass::create([
            'name' => 'Other class',
            'support_tier' => 'Inclusive',
            'teacher_id' => $otherTeacher->id,
        ]);
        $assigned = $this->createStudent(classId: $class->id, name: 'Assigned learner');
        $unassigned = $this->createStudent(classId: $otherClass->id, name: 'Other learner');

        $this->actingAs($teacher)
            ->get(route('teacher.learners.insights', $assigned))
            ->assertOk()
            ->assertSee('Learner Pattern & Support Brief')
            ->assertSee('Assigned learner')
            ->assertDontSee('Other learner');

        $this->get(route('teacher.learners.insights', $unassigned))->assertNotFound();
    }

    public function test_parent_insight_pages_only_include_learners_linked_to_the_signed_in_parent(): void
    {
        config(['services.gemini.key' => null]);
        $parent = User::factory()->create(['role' => 'parent']);
        $otherParent = User::factory()->create(['role' => 'parent']);
        $child = $this->createStudent(parentId: $parent->id, name: 'Linked learner');
        $this->createStudent(parentId: $otherParent->id, name: 'Unlinked learner');

        $this->actingAs($parent)
            ->get(route('parent.iep.index'))
            ->assertOk()
            ->assertSee('Linked learner')
            ->assertDontSee('Unlinked learner');

        $this->get(route('parent.checkins.index'))
            ->assertOk()
            ->assertSee('Linked learner')
            ->assertDontSee('Unlinked learner');
    }

    private function createStudent(
        ?int $parentId = null,
        ?int $classId = null,
        string $name = 'Test learner',
        string $learningTrack = 'balanced'
    ): Student {
        $user = User::factory()->create(['role' => 'student', 'name' => $name]);

        return Student::create([
            'user_id' => $user->id,
            'parent_id' => $parentId,
            'class_id' => $classId,
            'admission_number' => 'TEST-' . $user->id,
            'learning_track' => $learningTrack,
        ]);
    }
}
