<?php

namespace Tests\Feature\Livewire\Support;

use App\Livewire\Support\SupportList;
use App\Models\Support;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupportListTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_view_support_list()
    {
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'admin']);
        Support::create([
            'user_id' => $user->id,
            'subject' => 'Test Ticket 1',
            'message' => 'Message 1',
            'status' => 'open',
            'priority' => 'low',
        ]);

        $this->actingAs($user)
            ->get(route('support.list'))
            ->assertOk()
            ->assertSee('Test Ticket 1')
            ->assertSee('Lista de Tickets');
    }

    public function test_can_filter_by_status()
    {
        $user = User::factory()->create();
        Support::create([
            'user_id' => $user->id,
            'subject' => 'Pending Ticket',
            'status' => 'pending',
            'message' => 'msg', 'priority' => 'low',
        ]);
        Support::create([
            'user_id' => $user->id,
            'subject' => 'Solved Ticket',
            'status' => 'solved',
            'message' => 'msg', 'priority' => 'low',
        ]);

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->set('status', 'solved')
            ->assertSee('Solved Ticket')
            ->assertDontSee('Pending Ticket');
    }

    public function test_can_search_tickets()
    {
        $user = User::factory()->create();
        Support::create([
            'user_id' => $user->id,
            'subject' => 'Find Me',
            'message' => 'msg', 'priority' => 'low', 'status' => 'open',
        ]);
        Support::create([
            'user_id' => $user->id,
            'subject' => 'Hide Me',
            'message' => 'msg', 'priority' => 'low', 'status' => 'open',
        ]);

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->set('search', 'Find')
            ->assertSee('Find Me')
            ->assertDontSee('Hide Me');
    }

    public function test_can_sort_tickets()
    {
        $user = User::factory()->create();
        $ticket1 = Support::create(['user_id' => $user->id, 'subject' => 'A Ticket', 'created_at' => now()->subDay(), 'message' => 'm', 'status' => 'o', 'priority' => 'l']);
        $ticket2 = Support::create(['user_id' => $user->id, 'subject' => 'B Ticket', 'created_at' => now(), 'message' => 'm', 'status' => 'o', 'priority' => 'l']);

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->set('sortBy', 'subject')
            ->set('sortAsc', true)
            ->assertSeeInOrder(['A Ticket', 'B Ticket'])
            ->set('sortAsc', false)
            ->assertSeeInOrder(['B Ticket', 'A Ticket']);
    }

    public function test_select_all_matching_and_clear_selection()
    {
        $user = User::factory()->create();
        foreach (['Primeiro', 'Segundo', 'Terceiro'] as $subject) {
            Support::create(['user_id' => $user->id, 'subject' => $subject, 'message' => 'msg', 'priority' => 'low', 'status' => 'open']);
        }

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->call('selectAllMatching')
            ->assertSet('selectAll', true)
            ->assertCount('selected', 3)
            ->call('clearSelection')
            ->assertSet('selectAll', false)
            ->assertSet('selected', []);
    }

    public function test_delete_selected_removes_only_own_tickets()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $mine = Support::create(['user_id' => $user->id, 'subject' => 'Meu', 'message' => 'msg', 'priority' => 'low', 'status' => 'open']);
        $theirs = Support::create(['user_id' => $other->id, 'subject' => 'Alheio', 'message' => 'msg', 'priority' => 'low', 'status' => 'open']);

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->set('selected', [(string) $mine->id, (string) $theirs->id])
            ->call('deleteSelected')
            ->assertSet('selected', []);

        $this->assertDatabaseMissing('supports', ['id' => $mine->id]);
        $this->assertDatabaseHas('supports', ['id' => $theirs->id]);
    }

    public function test_confirm_delete_then_delete_removes_the_ticket()
    {
        $user = User::factory()->create();
        $ticket = Support::create(['user_id' => $user->id, 'subject' => 'Apagar', 'message' => 'msg', 'priority' => 'low', 'status' => 'open']);

        Livewire::actingAs($user)
            ->test(SupportList::class)
            ->call('confirmDelete', $ticket->id)
            ->call('delete');

        $this->assertDatabaseMissing('supports', ['id' => $ticket->id]);
    }
}
