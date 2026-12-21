<?php

namespace App\Events;

use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public Message $message
    ) {
        $this->message->loadMissing('conversation.users');
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel(
                'conversation.' . $this->message->conversation_id
            ),
        ];

        foreach ($this->message->conversation->users as $user) {
            $channels[] = new PrivateChannel('App.Models.User.' . $user->id);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'message.status.updated';
    }

    public function broadcastWith(): array
    {
        $receiver = $this->message->conversation->users->first(
            fn (User $user): bool => $user->id !== $this->message->sender_id
        );

        $unreadCount = $receiver
            ? $this->message->conversation->messages()
                ->where('sender_id', $this->message->sender_id)
                ->whereNull('read_at')
                ->count()
            : 0;

        return [
            'id' => $this->message->id,
            'sender_id' => $this->message->sender_id,
            'receiver_id' => $receiver?->id,
            'delivered_at' => $this->message->delivered_at?->toIso8601String(),
            'read_at' => $this->message->read_at?->toIso8601String(),
            'unread_count' => $unreadCount,
        ];
    }
}
