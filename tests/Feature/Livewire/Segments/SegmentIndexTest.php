<?php

namespace Tests\Feature\Livewire\Segments;

use App\Livewire\Segments\SegmentIndex;
use App\Models\Activity;
use App\Models\Segment;
use App\Models\SegmentEffort;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SegmentIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_view_segments_page()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        Segment::factory()->create(['name' => 'Volta do Parque']);

        $this->actingAs($user)
            ->get(route('admin.segments.index'))
            ->assertOk()
            ->assertSee('Volta do Parque');
    }

    public function test_search_filters_segments_by_name()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        Segment::factory()->create(['name' => 'Volta do Parque']);
        Segment::factory()->create(['name' => 'Subida da Serra']);

        Livewire::actingAs($user)
            ->test(SegmentIndex::class)
            ->set('search', 'Parque')
            ->assertSee('Volta do Parque')
            ->assertDontSee('Subida da Serra');
    }

    public function test_can_delete_segment_and_its_efforts()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        $segment = Segment::factory()->create(['name' => 'Volta do Parque']);
        $activity = Activity::factory()->create();
        $effort = SegmentEffort::factory()->create([
            'segment_id' => $segment->id,
            'activity_id' => $activity->id,
        ]);

        Livewire::actingAs($user)
            ->test(SegmentIndex::class)
            ->call('confirmDelete', $segment->id)
            ->call('delete');

        $this->assertDatabaseMissing('segments', ['id' => $segment->id]);
        $this->assertDatabaseMissing('segment_efforts', ['id' => $effort->id]);
    }

    public function test_leaderboard_shows_efforts_ordered_by_fastest_time()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        $segment = Segment::factory()->create(['name' => 'Volta do Parque']);
        $fastRunner = User::factory()->create(['name' => 'Fast Runner']);
        $slowRunner = User::factory()->create(['name' => 'Slow Runner']);

        SegmentEffort::factory()->create([
            'segment_id' => $segment->id,
            'activity_id' => Activity::factory()->create()->id,
            'user_id' => $slowRunner->id,
            'duration_seconds' => 200,
        ]);
        SegmentEffort::factory()->create([
            'segment_id' => $segment->id,
            'activity_id' => Activity::factory()->create()->id,
            'user_id' => $fastRunner->id,
            'duration_seconds' => 100,
        ]);

        Livewire::actingAs($user)
            ->test(SegmentIndex::class)
            ->call('viewLeaderboard', $segment->id)
            ->assertSet('showLeaderboardModal', true)
            ->assertSeeInOrder(['Fast Runner', 'Slow Runner']);
    }

    public function test_select_all_matching_selects_every_filtered_segment_and_can_be_cleared()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        Segment::factory()->count(3)->create(['name' => 'Trilha Norte']);
        Segment::factory()->create(['name' => 'Subida da Serra']);

        Livewire::actingAs($user)
            ->test(SegmentIndex::class)
            ->set('search', 'Trilha')
            ->call('selectAllMatching')
            ->assertCount('selected', 3)
            ->call('clearSelection')
            ->assertSet('selected', []);
    }

    public function test_leaderboard_opens_and_closes_the_modal_by_event()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);
        $segment = Segment::factory()->create();

        Livewire::actingAs($user)
            ->test(SegmentIndex::class)
            ->call('viewLeaderboard', $segment->id)
            ->assertDispatched('open-modal', 'segment-leaderboard')
            ->call('closeLeaderboardModal')
            ->assertDispatched('close-modal', 'segment-leaderboard');
    }

    public function test_admin_can_create_a_segment_from_pasted_coordinates()
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(SegmentIndex::class)
            ->call('create')
            ->set('name', 'Volta do Ibirapuera')
            ->set('sport_type', 'Corrida')
            ->set('start', '-23.587416, -46.657634')
            ->set('end', '-23.5921 -46.6612')
            ->set('radius_m', 50)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('segments', [
            'name' => 'Volta do Ibirapuera',
            'sport_type' => 'Corrida',
            'start_lat' => -23.587416,
            'start_lng' => -46.657634,
            'end_lat' => -23.5921,
            'end_lng' => -46.6612,
            'radius_m' => 50,
            'created_by' => $admin->id,
        ]);
    }

    public function test_segment_form_rejects_bad_coordinates_and_identical_points()
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(SegmentIndex::class)
            ->set('name', 'Trecho')
            ->set('start', 'perto do parque')
            ->set('end', '-123.0, 10.0')
            ->call('save')
            ->assertHasErrors(['start', 'end']);

        Livewire::actingAs($admin)
            ->test(SegmentIndex::class)
            ->set('name', 'Trecho')
            ->set('start', '-23.5874, -46.6576')
            ->set('end', '-23.5874, -46.6576')
            ->call('save')
            ->assertHasErrors(['end']);

        $this->assertDatabaseCount('segments', 0);
    }

    public function test_admin_can_edit_a_segment_keeping_its_efforts()
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        $segment = Segment::factory()->create(['name' => 'Antigo', 'sport_type' => 'running', 'radius_m' => 40]);
        $effort = SegmentEffort::factory()->create([
            'segment_id' => $segment->id,
            'activity_id' => Activity::factory()->create()->id,
        ]);

        Livewire::actingAs($admin)
            ->test(SegmentIndex::class)
            ->call('edit', $segment->id)
            ->assertSet('name', 'Antigo')
            ->assertSet('sport_type', 'running') // esporte antigo (padrão da API) continua válido
            ->set('name', 'Novo nome')
            ->set('end', '-23.6000, -46.6700')
            ->call('save')
            ->assertHasNoErrors();

        expect($segment->fresh())->name->toBe('Novo nome')->end_lat->toBe(-23.6)->sport_type->toBe('running');
        $this->assertDatabaseHas('segment_efforts', ['id' => $effort->id]);
    }
}
