<?php

namespace Tests\Feature\Chat;

use App\Events\MessageStatusUpdated;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class MessageStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_receiver_can_mark_a_message_delivered(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Hello',
        ]);

        $this->freezeTime();
        Event::fake([MessageStatusUpdated::class]);

        $response = $this->actingAs($receiver)
            ->postJson('/message/'.$message->id.'/delivered');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'delivered_at' => now()->toIso8601String(),
        ]);

        $message->refresh();
        $this->assertNotNull($message->delivered_at);
        $this->assertNull($message->read_at);
        Event::assertDispatched(MessageStatusUpdated::class);
    }

    public function test_opening_a_conversation_marks_incoming_messages_delivered_and_read(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Hello',
        ]);

        $this->freezeTime();
        Event::fake([MessageStatusUpdated::class]);

        $response = $this->actingAs($receiver)
            ->postJson('/chat/'.$conversation->id.'/read');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'read_count' => 1,
        ]);

        $message->refresh();
        $this->assertNotNull($message->delivered_at);
        $this->assertNotNull($message->read_at);
        Event::assertDispatched(MessageStatusUpdated::class);
    }

    public function test_sender_cannot_mark_their_own_message_delivered(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Hello',
        ]);

        $response = $this->actingAs($sender)
            ->postJson('/message/'.$message->id.'/delivered');

        $response->assertForbidden();

        $message->refresh();
        $this->assertNull($message->delivered_at);
        $this->assertNull($message->read_at);
    }

    public function test_reading_a_conversation_does_not_mark_outgoing_messages_as_read(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'Hello',
        ]);

        $response = $this->actingAs($sender)
            ->postJson('/chat/'.$conversation->id.'/read');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'read_count' => 0,
        ]);

        $message->refresh();
        $this->assertNull($message->delivered_at);
        $this->assertNull($message->read_at);
    }

    public function test_status_event_includes_the_receivers_current_unread_count(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'First unread message',
        ]);

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Second unread message',
        ]);

        $event = new MessageStatusUpdated($message);
        $payload = $event->broadcastWith();
        $channels = array_map(
            static fn (PrivateChannel $channel): string => $channel->name,
            $event->broadcastOn()
        );

        $this->assertSame($receiver->id, $payload['receiver_id']);
        $this->assertSame(2, $payload['unread_count']);
        $this->assertContains(
            'private-App.Models.User.'.$receiver->id,
            $channels
        );
    }
}
