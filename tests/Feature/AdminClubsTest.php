<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\ClubStream;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClubsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_start_and_end_a_club_stream(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $club = Club::create([
            'name' => 'Robotics Club',
            'category' => 'STEM',
            'description' => 'Build and explore robotics.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.clubs.index'))
            ->assertOk();

        $this->post(route('admin.streams.store'), [
            'club_id' => $club->id,
            'title' => 'Robotics Showcase',
            'stream_url' => 'https://example.com/stream',
        ])->assertRedirect();

        $this->assertDatabaseHas('club_streams', [
            'club_id' => $club->id,
            'started_by' => $admin->id,
            'title' => 'Robotics Showcase',
            'is_live' => true,
        ]);

        $streamId = ClubStream::query()->value('id');

        $this->patch(route('admin.streams.end', $streamId))
            ->assertRedirect();

        $this->assertDatabaseHas('club_streams', [
            'id' => $streamId,
            'is_live' => false,
        ]);
    }
}
