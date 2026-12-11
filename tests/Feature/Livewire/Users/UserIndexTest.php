<?php

namespace Tests\Feature\Livewire\Users;

use App\Livewire\Users\UserIndex;
use App\Models\Club;
use App\Models\Message;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class UserIndexTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->profile()->update(['role' => 'admin']);

        return $admin;
    }

    public function test_admin_can_view_users_page()
    {
        $admin = $this->admin();
        $user = User::factory()->create(['name' => 'Maria Souza']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->assertOk()
            ->assertSee('Maria Souza');
    }

    public function test_search_filters_users_by_name()
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Carlos Pereira']);
        User::factory()->create(['name' => 'Ana Lima']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->set('search', 'Carlos')
            ->assertSee('Carlos Pereira')
            ->assertDontSee('Ana Lima');
    }

    public function test_admin_can_create_a_user()
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('create')
            ->set('name', 'Novo Usuario')
            ->set('email', 'novo.usuario@example.com')
            ->set('password', 'senha123')
            ->call('store')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => 'novo.usuario@example.com',
            'name' => 'Novo Usuario',
        ]);
    }

    public function test_admin_can_toggle_user_status()
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $user->profile()->update(['status' => 'active']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('toggleStatus', $user->id);

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'status' => 'inactive',
        ]);
    }

    public function test_admin_can_delete_a_user()
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('confirmDelete', $user->id)
            ->call('delete');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    private function userWithActiveSubscription(array $attributes = []): User
    {
        // Sem chave do Stripe, o cancelamento da assinatura falha como uma falha da API.
        config(['cashier.secret' => null]);
        $user = User::factory()->create($attributes + ['stripe_id' => 'cus_teste']);
        $user->subscriptions()->create([
            'type' => 'default',
            'stripe_id' => 'sub_teste_'.$user->id,
            'stripe_status' => 'active',
            'stripe_price' => 'price_teste',
            'quantity' => 1,
        ]);

        return $user;
    }

    public function test_deleting_a_user_removes_their_files_like_the_app_does()
    {
        Storage::fake('public');
        $admin = $this->admin();
        $user = User::factory()->create();
        $other = User::factory()->create();
        Storage::disk('public')->put('profile-photos/foto.jpg', 'x');
        Storage::disk('public')->put('messages/images/recebida.jpg', 'x');
        Storage::disk('public')->put('clubs/capa.jpg', 'x');
        Storage::disk('public')->put('profiles/de-outro.jpg', 'x');
        $user->profile()->update(['image' => 'profile-photos/foto.jpg']);
        $other->profile()->update(['image' => 'profiles/de-outro.jpg']);
        Message::create(['sender_id' => $other->id, 'receiver_id' => $user->id, 'content' => 'a', 'type' => 'image', 'file_path' => 'storage/messages/images/recebida.jpg']);
        Club::factory()->create(['creator_id' => $user->id, 'image' => 'clubs/capa.jpg']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('confirmDelete', $user->id)
            ->call('delete')
            ->assertSet('confirmingDeletion', false)
            ->assertSet('userToDelete', null)
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        Storage::disk('public')->assertMissing('profile-photos/foto.jpg');
        Storage::disk('public')->assertMissing('messages/images/recebida.jpg');
        Storage::disk('public')->assertMissing('clubs/capa.jpg');
        Storage::disk('public')->assertExists('profiles/de-outro.jpg');
        $this->assertDatabaseHas('users', ['id' => $other->id]);
    }

    public function test_deleting_a_user_by_id_cancels_nothing_when_there_is_no_subscription_and_keeps_the_flow()
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('delete', $user->id);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_a_stripe_failure_shows_a_friendly_error_and_does_not_delete_the_user()
    {
        Storage::fake('public');
        $admin = $this->admin();
        $user = $this->userWithActiveSubscription(['name' => 'Cliente Pago']);
        Storage::disk('public')->put('profile-photos/foto.jpg', 'x');
        $user->profile()->update(['image' => 'profile-photos/foto.jpg']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('confirmDelete', $user->id)
            ->call('delete')
            ->assertSet('confirmingDeletion', false)
            ->assertSet('userToDelete', null)
            ->assertDispatched('toast', fn ($event, $params) => ($params['title'] ?? $params[0]['title'] ?? null) === 'Exclusão não concluída');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
        Storage::disk('public')->assertExists('profile-photos/foto.jpg');
    }

    public function test_bulk_delete_removes_files_and_skips_users_whose_subscription_cannot_be_cancelled()
    {
        Storage::fake('public');
        $admin = $this->admin();
        $free = User::factory()->create();
        $paid = $this->userWithActiveSubscription(['name' => 'Cliente Pago']);
        Storage::disk('public')->put('profile-photos/livre.jpg', 'x');
        $free->profile()->update(['image' => 'profile-photos/livre.jpg']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->set('selected', [(string) $free->id, (string) $paid->id, (string) $admin->id])
            ->call('deleteSelected')
            ->assertSet('selected', [])
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('users', ['id' => $free->id]);
        Storage::disk('public')->assertMissing('profile-photos/livre.jpg');
        $this->assertDatabaseHas('users', ['id' => $paid->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_non_super_admin_cannot_change_role_or_plan_on_update()
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $user->profile()->update(['role' => 'user', 'plan' => 'free']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('edit', $user->id)
            ->set('role', 'admin')
            ->set('plan', 'annual')
            ->call('update');

        // Regular admin (not the hardcoded super-admin email) must not be able
        // to escalate another user's role/plan via this form.
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'role' => 'user',
            'plan' => 'free',
        ]);
    }

    public function test_status_filter_separates_subscribers_free_and_inactive_users()
    {
        $admin = $this->admin();
        User::factory()->create(['name' => 'Assinante Pro'])->profile()->update(['plan' => 'monthly']);
        User::factory()->create(['name' => 'Gratuito Free'])->profile()->update(['plan' => 'free']);
        User::factory()->create(['name' => 'Inativo Off'])->profile()->update(['status' => 'inactive']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('setStatus', 'premium')
            ->assertSee('Assinante Pro')
            ->assertDontSee('Gratuito Free')
            ->call('setStatus', 'free')
            ->assertSee('Gratuito Free')
            ->assertDontSee('Assinante Pro')
            ->call('setStatus', 'inactive')
            ->assertSee('Inativo Off')
            ->assertDontSee('Gratuito Free')
            ->call('setStatus', 'bogus')
            ->assertSet('status', '');
    }

    public function test_select_all_matching_spans_pages_and_bulk_delete_keeps_the_logged_admin()
    {
        $admin = $this->admin();
        User::factory()->count(12)->create();

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('selectAllMatching')
            ->assertSet('allMatching', true)
            ->assertCount('selected', 13)
            ->call('deleteSelected')
            ->assertSet('selected', [])
            ->assertSet('allMatching', false);

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_photo_can_be_removed_when_editing_a_user()
    {
        $admin = $this->admin();
        $user = User::factory()->create();
        $user->profile()->update(['image' => 'profile-photos/old.jpg']);

        Livewire::actingAs($admin)
            ->test(UserIndex::class)
            ->call('edit', $user->id)
            ->set('removePhoto', true)
            ->call('update');

        $this->assertNull($user->profile()->first()->image);
    }

    public function test_regular_user_is_forbidden_from_users_index_route()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_users_show_route_renders_for_admin()
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('users.show', $user->id))
            ->assertOk()
            ->assertSee($user->name);
    }

    public function test_render_query_count_does_not_scale_with_user_count()
    {
        $admin = $this->admin();
        User::factory()->count(3)->create();

        DB::enableQueryLog();
        Livewire::actingAs($admin)->test(UserIndex::class)->set('perPage', 100);
        $smallCount = count(DB::getQueryLog());
        DB::flushQueryLog();

        User::factory()->count(15)->create();
        DB::flushQueryLog();

        Livewire::actingAs($admin)->test(UserIndex::class)->set('perPage', 100);
        $largeCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertEquals(
            $smallCount,
            $largeCount,
            'Query count should not scale with the number of rows displayed (possible N+1).'
        );
    }
}
