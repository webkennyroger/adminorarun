<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CommentPosted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $item_id;

    public $comment;

    protected $ownerId;

    /**
     * Create a new event instance.
     */
    public function __construct($itemId, $comment, $ownerId)
    {
        $this->item_id = $itemId;
        $this->comment = $comment;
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
        return 'comment.posted';
    }
}
