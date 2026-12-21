<?php

namespace Tests\Feature\Chat;

use App\Events\MessageSent;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_the_chat_index(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/chat');

        $response->assertOk();
        $response->assertSee('Yoo Chat');
    }

    public function test_chat_index_orders_contacts_by_latest_message_activity(): void
    {
        $currentUser = User::factory()->create();
        $olderContact = User::factory()->create(['name' => 'Older Contact']);
        $newerContact = User::factory()->create(['name' => 'Newer Contact']);
        $emptyContact = User::factory()->create(['name' => 'No History Contact']);

        $olderConversation = Conversation::create();
        $olderConversation->users()->attach([
            $currentUser->id,
            $olderContact->id,
        ]);
        $olderMessage = $olderConversation->messages()->create([
            'sender_id' => $olderContact->id,
            'body' => 'Older message preview',
        ]);
        $olderMessage->created_at = now()->subMinutes(5);
        $olderMessage->save();

        $newerConversation = Conversation::create();
        $newerConversation->users()->attach([
            $currentUser->id,
            $newerContact->id,
        ]);
        $newerMessage = $newerConversation->messages()->create([
            'sender_id' => $newerContact->id,
            'body' => 'Newer message preview',
        ]);

        $response = $this->actingAs($currentUser)->get('/chat');

        $response->assertOk();
        $response->assertSeeInOrder([
            'Newer Contact',
            'Newer message preview',
            'Older Contact',
            'Older message preview',
            'No History Contact',
        ]);
        $response->assertSee(
            $newerMessage->created_at->copy()
                ->timezone('Asia/Kolkata')
                ->format('g:i A')
        );
    }

    public function test_starting_a_conversation_creates_membership_and_redirects_to_chat(): void
    {
        $currentUser = User::factory()->create();
        $otherUser = User::factory()->create();

        $response = $this->actingAs($currentUser)
            ->get('/chat/start/'.$otherUser->id);

        $response->assertRedirect();

        $conversation = $currentUser->conversations()->firstOrFail();
        $this->assertTrue($conversation->users->contains($currentUser->id));
        $this->assertTrue($conversation->users->contains($otherUser->id));
        $response->assertRedirect(route('chat.show', $conversation->id, false));
    }

    public function test_starting_a_chat_with_self_is_forbidden(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get('/chat/start/'.$user->id);

        $response->assertForbidden();
    }

    public function test_member_can_view_conversation_history(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Saved history message',
        ]);

        $response = $this->actingAs($receiver)
            ->get('/chat/'.$conversation->id);

        $response->assertOk();
        $response->assertSee('Saved history message');
    }

    public function test_non_member_cannot_view_a_conversation(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $response = $this->actingAs($outsider)
            ->get('/chat/'.$conversation->id);

        $response->assertForbidden();
    }

    public function test_member_can_synchronize_conversation_messages(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'First saved message',
        ]);
        $conversation->messages()->create([
            'sender_id' => $receiver->id,
            'body' => 'Second saved message',
        ]);

        $response = $this->actingAs($receiver)
            ->getJson(route('chat.messages', $conversation->id));

        $response->assertOk();
        $response->assertJsonCount(2, 'messages');
        $response->assertJsonPath('messages.0.body', 'First saved message');
        $response->assertJsonPath('messages.1.body', 'Second saved message');
        $response->assertJsonPath('messages.0.sender_name', $sender->name);
    }

    public function test_non_member_cannot_synchronize_conversation_messages(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $response = $this->actingAs($outsider)
            ->getJson(route('chat.messages', $conversation->id));

        $response->assertForbidden();
    }

    public function test_unread_counts_are_grouped_for_the_current_users_conversations(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Unread one',
        ]);
        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Unread two',
        ]);
        $conversation->messages()->create([
            'sender_id' => $receiver->id,
            'body' => 'My own message',
        ]);

        $response = $this->actingAs($receiver)
            ->getJson(route('chat.unread-counts'));

        $response->assertOk();
        $response->assertJsonPath(
            'unread_counts.'.$sender->id,
            2
        );
    }

    public function test_unread_sync_includes_each_contacts_latest_message_snapshot(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $olderMessage = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Earlier message',
        ]);
        $olderMessage->created_at = now()->subMinute();
        $olderMessage->save();

        $latestMessage = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Latest message preview that is long enough to be shortened',
        ]);

        $response = $this->actingAs($receiver)
            ->getJson(route('chat.unread-counts'));

        $response->assertOk();
        $response->assertJsonPath(
            'last_messages.'.$sender->id.'.id',
            $latestMessage->id
        );
        $response->assertJsonPath(
            'last_messages.'.$sender->id.'.preview',
            Str::limit($latestMessage->body, 28)
        );
        $response->assertJsonPath(
            'last_messages.'.$sender->id.'.created_at',
            $latestMessage->created_at->toIso8601String()
        );
        $response->assertJsonPath(
            'last_messages.'.$sender->id.'.conversation_id',
            $conversation->id
        );
    }

    public function test_message_event_includes_receiver_and_authoritative_unread_count(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $message = $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'New message',
        ]);

        $conversation->messages()->create([
            'sender_id' => $sender->id,
            'body' => 'Another unread message',
        ]);

        $conversation->messages()->create([
            'sender_id' => $receiver->id,
            'body' => 'Outgoing message',
        ]);

        $event = new MessageSent($message);
        $payload = $event->broadcastWith();
        $channels = array_map(
            static fn (PrivateChannel $channel): string => $channel->name,
            $event->broadcastOn()
        );

        $this->assertSame($receiver->id, $payload['receiver_id']);
        $this->assertSame('New message', $payload['preview']);
        $this->assertSame(2, $payload['unread_count']);
        $this->assertSame([
            'private-conversation.'.$conversation->id,
            'private-App.Models.User.'.$sender->id,
            'private-App.Models.User.'.$receiver->id,
        ], $channels);
    }

    public function test_member_can_send_a_message(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $this->freezeTime();
        Event::fake([MessageSent::class]);

        $response = $this->actingAs($sender)
            ->postJson('/chat/'.$conversation->id.'/send', [
                'body' => 'A real-time message',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => [
                'body' => 'A real-time message',
                'sender_id' => $sender->id,
                'conversation_id' => $conversation->id,
                'delivered_at' => null,
                'read_at' => null,
            ],
        ]);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $sender->id,
            'body' => 'A real-time message',
            'delivered_at' => null,
            'read_at' => null,
        ]);
        Event::assertDispatched(MessageSent::class);
    }

    public function test_non_member_cannot_send_a_message(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $outsider = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $response = $this->actingAs($outsider)
            ->postJson('/chat/'.$conversation->id.'/send', [
                'body' => 'Not allowed',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('messages', [
            'conversation_id' => $conversation->id,
            'body' => 'Not allowed',
        ]);
    }

    public function test_message_body_is_required(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        $conversation = Conversation::create();
        $conversation->users()->attach([$sender->id, $receiver->id]);

        $response = $this->actingAs($sender)
            ->from('/chat/'.$conversation->id)
            ->post('/chat/'.$conversation->id.'/send', [
                'body' => '',
            ]);

        $response->assertRedirect('/chat/'.$conversation->id);
        $response->assertSessionHasErrors('body');
    }
}
