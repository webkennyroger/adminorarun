<?php

namespace Tests\Feature\Livewire\Clubs;

use App\Livewire\Clubs\ClubIndex;
use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClubIndexTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);

        return $user;
    }

    public function test_can_view_clubs_index_page()
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.clubs.index'))
            ->assertOk()
            ->assertSeeLivewire('clubs.club-index');
    }

    public function test_can_create_a_club()
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->set('name', 'Corredores da Serra')
            ->set('description', 'Clube de corrida de trilha.')
            ->set('city', 'Petrópolis')
            ->set('state', 'RJ')
            ->set('category', 'trail')
            ->set('is_public', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clubs', [
            'name' => 'Corredores da Serra',
            'city' => 'Petrópolis',
            'state' => 'RJ',
            'category' => 'trail',
            'creator_id' => $admin->id,
            'creator_name' => $admin->name,
        ]);
    }

    public function test_create_requires_mandatory_fields()
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->set('name', '')
            ->set('city', '')
            ->set('state', '')
            ->set('category', '')
            ->call('save')
            ->assertHasErrors(['name', 'city', 'state', 'category']);
    }

    public function test_can_update_a_club()
    {
        $admin = $this->admin();
        $club = Club::factory()->create(['name' => 'Old Name']);

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('edit', $club->id)
            ->set('name', 'New Name')
            ->call('update')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clubs', [
            'id' => $club->id,
            'name' => 'New Name',
        ]);
    }

    public function test_deleting_a_club_soft_deletes_it()
    {
        $admin = $this->admin();
        $club = Club::factory()->create();

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('confirmDelete', $club->id)
            ->call('delete');

        $this->assertSoftDeleted('clubs', ['id' => $club->id]);
        $this->assertDatabaseCount('clubs', 1);
    }

    public function test_can_manage_club_members()
    {
        $admin = $this->admin();
        $club = Club::factory()->create();
        $member = User::factory()->create();
        $club->members()->attach($member->id, ['role' => 'member']);

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('manageMembers', $club->id)
            ->call('promoteMember', $member->id);

        $this->assertDatabaseHas('club_user', [
            'club_id' => $club->id,
            'user_id' => $member->id,
            'role' => 'admin',
        ]);

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('manageMembers', $club->id)
            ->call('removeMember', $member->id);

        $this->assertDatabaseMissing('club_user', [
            'club_id' => $club->id,
            'user_id' => $member->id,
        ]);
    }

    public function test_set_filter_public_filters_the_list()
    {
        $admin = $this->admin();
        Club::factory()->create(['name' => 'Clube Aberto', 'is_public' => true]);
        Club::factory()->create(['name' => 'Clube Fechado', 'is_public' => false]);

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('setFilterPublic', '0')
            ->assertSee('Clube Fechado')
            ->assertDontSee('Clube Aberto')
            ->call('setFilterPublic', '')
            ->assertSee('Clube Aberto')
            ->assertSee('Clube Fechado');
    }

    public function test_select_all_matching_and_clear_selection()
    {
        $admin = $this->admin();
        Club::factory()->count(3)->create();

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->set('perPage', 5)
            ->call('selectAllMatching')
            ->assertCount('selected', 3)
            ->call('clearSelection')
            ->assertSet('selected', []);
    }

    public function test_edit_opens_the_form_modal_and_can_remove_the_images()
    {
        $admin = $this->admin();
        $club = Club::factory()->create(['image' => 'clubs/cover.jpg', 'avatar' => 'clubs/avatar.jpg']);

        Livewire::actingAs($admin)
            ->test(ClubIndex::class)
            ->call('edit', $club->id)
            ->assertDispatched('open-modal', 'club-form')
            ->set('removeImage', true)
            ->set('removeAvatar', true)
            ->call('update')
            ->assertDispatched('close-modal', 'club-form');

        $club->refresh();
        $this->assertNull($club->image);
        $this->assertNull($club->avatar);
    }
}
