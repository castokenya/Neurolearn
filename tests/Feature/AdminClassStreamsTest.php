<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClassStreamsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_select_an_existing_class_stream_to_update(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $classStream = SchoolClass::create([
            'name' => 'Sensory Foundation A',
            'support_tier' => 'Sensory Foundation',
        ]);
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($admin)
            ->get(route('admin.classes.index'))
            ->assertOk()
            ->assertSee('name="class_stream_id"', false)
            ->assertSee('Select Class Stream')
            ->assertSee('value="'.$classStream->id.'"', false)
            ->assertSee($classStream->name);

        $this->post(route('admin.classes.store'), [
            'class_stream_id' => $classStream->id,
            'support_tier' => 'Structured Visual Support',
            'teacher_id' => $teacher->id,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('school_classes', [
            'id' => $classStream->id,
            'name' => 'Sensory Foundation A',
            'support_tier' => 'Structured Visual Support',
            'teacher_id' => $teacher->id,
        ]);
    }

    public function test_class_stream_dropdown_is_disabled_when_no_streams_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.classes.index'));

        $response->assertOk()
            ->assertSee('No active class streams available')
            ->assertSee('id="class_stream_id" name="class_stream_id" required', false)
            ->assertSee('disabled', false);
    }

    public function test_class_stream_selection_is_required_and_must_exist(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $classStream = SchoolClass::create([
            'name' => 'Sensory Foundation A',
            'support_tier' => 'Sensory Foundation',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.classes.store'), [
                'support_tier' => 'Structured Visual Support',
            ])
            ->assertSessionHasErrors('class_stream_id');

        $this->post(route('admin.classes.store'), [
            'class_stream_id' => 99999,
            'support_tier' => 'Structured Visual Support',
        ])->assertSessionHasErrors('class_stream_id');

        $this->assertDatabaseHas('school_classes', [
            'id' => $classStream->id,
            'support_tier' => 'Sensory Foundation',
        ]);
    }
}
