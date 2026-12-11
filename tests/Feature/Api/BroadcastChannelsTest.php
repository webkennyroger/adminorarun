<?php

use App\Events\CommentPosted;
use App\Events\LikeToggled;
use App\Events\SaveToggled;
use App\Models\ChatGroup;
use App\Models\User;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/** Registra routes/channels.php num driver que autentica de verdade (o de teste é `null`). */
function canJoin(User $user, string $channel): bool
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'k',
        'broadcasting.connections.reverb.secret' => 's',
        'broadcasting.connections.reverb.app_id' => '1',
        'broadcasting.connections.reverb.options.host' => 'localhost',
    ]);
    app(BroadcastManager::class)->purge('reverb');
    require base_path('routes/channels.php');

    $request = Request::create('/broadcasting/auth', 'POST', ['channel_name' => 'private-'.$channel, 'socket_id' => '123.456']);
    $request->setUserResolver(fn () => $user);

    try {
        Broadcast::driver('reverb')->auth($request);

        return true;
    } catch (AccessDeniedHttpException) {
        return false;
    }
}

test('a direct chat channel accepts only its two ends', function () {
    [$a, $b, $c] = User::factory()->count(3)->create();

    expect(canJoin($a, "chat.{$a->id}_{$b->id}"))->toBeTrue()
        ->and(canJoin($b, "chat.{$a->id}_{$b->id}"))->toBeTrue()
        ->and(canJoin($c, "chat.{$a->id}_{$b->id}"))->toBeFalse();
});

test('a direct chat channel is closed when there is a block between the ends', function () {
    [$a, $b] = User::factory()->count(2)->create();
    $a->blockedUsers()->attach($b->id);

    expect(canJoin($a, "chat.{$a->id}_{$b->id}"))->toBeFalse()
        ->and(canJoin($b, "chat.{$a->id}_{$b->id}"))->toBeFalse();
});

test('the personal chat channel accepts only its owner', function () {
    [$a, $b] = User::factory()->count(2)->create();

    expect(canJoin($a, "chat.{$a->id}"))->toBeTrue()
        ->and(canJoin($b, "chat.{$a->id}"))->toBeFalse();
});

test('a group chat channel accepts only members', function () {
    [$member, $outsider] = User::factory()->count(2)->create();
    $group = ChatGroup::create(['name' => 'Grupo', 'created_by' => $member->id]);
    $group->members()->attach($member->id);

    expect(canJoin($member, "chat.group.{$group->id}"))->toBeTrue()
        ->and(canJoin($outsider, "chat.group.{$group->id}"))->toBeFalse()
        ->and(canJoin($member, 'chat.group.99999'))->toBeFalse();
});

test('like, comment and save events no longer use a public channel', function () {
    $events = [
        new LikeToggled('activity_1', true, 1, 5, 7),
        new CommentPosted('activity_1', ['text' => 'x'], 7),
        new SaveToggled('activity_1', true, 7),
    ];

    foreach ($events as $event) {
        $channels = $event->broadcastOn();

        expect($channels)->toHaveCount(1)
            ->and($channels[0])->toBeInstanceOf(PrivateChannel::class)
            ->and($channels[0]->name)->toBe('private-App.Models.User.7');
    }
});
