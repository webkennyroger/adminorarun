<?php

use App\Models\Activity;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Support;
use App\Models\User;
use App\Notifications\TicketCreated;

test('notifications require authentication', function () {
    $this->getJson('/api/notifications')->assertUnauthorized();
    $this->postJson('/api/notifications/read-all')->assertUnauthorized();
});

test('notifications are empty for a user with no activity', function () {
    $me = User::factory()->create();

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertExactJson(['success' => true, 'data' => []]);
});

test('lists likes, comments, followers and messages in the format the app expects', function () {
    $me = User::factory()->create();
    $other = User::factory()->create(['name' => 'Maria Souza']);
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post', 'content' => 'Corrida de hoje']);
    $activity = Activity::factory()->create(['user_id' => $me->id]);

    $post->likes()->create(['user_id' => $other->id]);
    $activity->comments()->create(['user_id' => $other->id, 'body' => 'Mandou bem!']);
    $other->following()->attach($me->id);
    Message::create(['sender_id' => $other->id, 'receiver_id' => $me->id, 'content' => 'Oi']);

    $response = $this->actingAs($me, 'sanctum')->getJson('/api/notifications');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(4, 'data')
        ->assertJsonStructure(['data' => ['*' => [
            'id', 'type', 'user_name', 'user_handle', 'user_avatar',
            'content', 'context_content', 'read_at', 'created_at',
        ]]]);

    $byType = collect($response->json('data'))->keyBy('type');
    expect($byType->keys()->sort()->values()->all())->toBe(['comment', 'follow', 'like', 'message']);
    expect($byType['like']['user_name'])->toBe('Maria Souza');
    expect($byType['like']['content'])->toBe('curtiu sua publicação');
    expect($byType['like']['context_content'])->toBe('Corrida de hoje');
    expect($byType['comment']['content'])->toBe('comentou na sua atividade');
    expect($byType['comment']['context_content'])->toBe('Mandou bem!');
    expect($byType['follow']['content'])->toBe('começou a seguir você');
    expect($byType['message']['context_content'])->toBe('Oi');
    expect($byType['like']['user_avatar'])->toBeNull();
    expect($byType['like']['read_at'])->toBeNull();
    expect(strtotime($byType['like']['created_at']))->not->toBeFalse();
});

test('a like on a poll shows the poll title, not its description', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $poll = Post::factory()->create([
        'user_id' => $me->id,
        'type' => 'poll',
        'title' => 'Qual o melhor horário de treino?',
        'content' => 'Descrição longa da enquete',
    ]);
    $poll->likes()->create(['user_id' => $other->id]);

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.content', 'curtiu sua enquete')
        ->assertJsonPath('data.0.context_content', 'Qual o melhor horário de treino?');
});

test('only notifications about the authenticated user are listed', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $stranger = User::factory()->create();
    $othersPost = Post::factory()->create(['user_id' => $other->id, 'type' => 'post']);

    // Curtida do próprio autor, curtida em item de terceiro, mensagem entre outros dois
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post']);
    $post->likes()->create(['user_id' => $me->id]);
    $othersPost->likes()->create(['user_id' => $stranger->id]);
    $other->following()->attach($stranger->id);
    Message::create(['sender_id' => $other->id, 'receiver_id' => $stranger->id, 'content' => 'Oi']);
    Message::create(['sender_id' => $me->id, 'receiver_id' => $other->id, 'content' => 'Oi']);

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('likes on my comments are listed', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $other->id, 'type' => 'post']);
    $comment = Comment::create([
        'user_id' => $me->id, 'body' => 'Boa!', 'commentable_id' => $post->id, 'commentable_type' => Post::class,
    ]);
    $comment->likes()->create(['user_id' => $other->id]);

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.content', 'curtiu seu comentário');
});

test('only the latest message of each sender is listed', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    Message::create(['sender_id' => $other->id, 'receiver_id' => $me->id, 'content' => 'Primeira']);
    Message::create(['sender_id' => $other->id, 'receiver_id' => $me->id, 'content' => 'Segunda']);

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.context_content', 'Segunda');
});

test('blocked users do not generate notifications', function () {
    $me = User::factory()->create();
    $blocked = User::factory()->create();
    $blockedMe = User::factory()->create();
    $me->blockedUsers()->attach($blocked->id);
    $blockedMe->blockedUsers()->attach($me->id);
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post']);

    foreach ([$blocked, $blockedMe] as $user) {
        $post->likes()->create(['user_id' => $user->id]);
        $user->following()->attach($me->id);
        Message::create(['sender_id' => $user->id, 'receiver_id' => $me->id, 'content' => 'Oi']);
    }

    $this->actingAs($me, 'sanctum')->getJson('/api/notifications')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

test('stored notifications of the user are listed with the app types', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $ticket = Support::factory()->create();
    $me->notify(new TicketCreated($ticket));
    $other->notify(new TicketCreated($ticket));

    $response = $this->actingAs($me, 'sanctum')->getJson('/api/notifications');

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.type', 'ticket')
        ->assertJsonPath('data.0.content', $ticket->subject);
});

test('mark all as read stamps what existed and leaves newer ones unread', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $post = Post::factory()->create(['user_id' => $me->id, 'type' => 'post']);
    $post->likes()->create(['user_id' => $other->id])->forceFill(['created_at' => now()->subHour()])->save();
    $me->notify(new TicketCreated(Support::factory()->create()));

    $this->actingAs($me, 'sanctum')->postJson('/api/notifications/read-all')
        ->assertOk()
        ->assertJsonPath('success', true);

    expect($me->unreadNotifications()->count())->toBe(0);

    $third = User::factory()->create();
    $this->travel(5)->minutes();
    $post->likes()->create(['user_id' => $third->id]);

    $data = collect($this->actingAs($me, 'sanctum')->getJson('/api/notifications')->json('data'));
    expect($data)->toHaveCount(3);
    expect($data->firstWhere('user_name', $other->name)['read_at'])->not->toBeNull();
    expect($data->firstWhere('user_name', $third->name)['read_at'])->toBeNull();
});

test('mark all as read keeps the other profile settings and does not touch other users', function () {
    $me = User::factory()->create();
    $other = User::factory()->create();
    $me->profile()->updateOrCreate([], ['settings' => ['theme' => 'dark']]);

    $this->actingAs($me, 'sanctum')->postJson('/api/notifications/read-all')->assertOk();

    expect($me->profile()->first()->settings['theme'])->toBe('dark');
    expect($me->profile()->first()->settings)->toHaveKey('notifications_read_at');
    expect($other->profile?->settings)->not->toHaveKey('notifications_read_at');
});
