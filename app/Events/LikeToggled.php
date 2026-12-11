<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LikeToggled implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $id;

    public $is_liked;

    public $likes_count;

    public $user_id;

    protected $ownerId;

    /**
     * Create a new event instance.
     */
    public function __construct($id, $isLiked, $likesCount, $userId, $ownerId)
    {
        $this->id = $id;
        $this->is_liked = $isLiked;
        $this->likes_count = $likesCount;
        $this->user_id = (string) $userId;
        $this->ownerId = $ownerId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            // Canal privado do dono do item: nada de dados de usuário em canal público.
            new PrivateChannel('App.Models.User.'.$this->ownerId),
        ];
    }

    public function broadcastAs(): string
    {
        return 'like.toggled';
    }
}
