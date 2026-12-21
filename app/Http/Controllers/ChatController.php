<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Message;
use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Events\MessageSent;
use App\Events\MessageStatusUpdated;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    // CHAT INDEX
    public function index()
    {
        $currentUserId = Auth::id();

        $users = User::where('id', '!=', $currentUserId)->get()
            ->map(function ($user) use ($currentUserId) {

                $conversation = $user->conversations()
                    ->whereHas('users', function ($query) use ($currentUserId) {
                        $query->where('users.id', $currentUserId);
                    })
                    ->with([
                        'messages' => function ($query) {
                            $query->latest()
                                ->orderByDesc('id')
                                ->limit(1);
                        }
                    ])
                    ->withCount([
                        'messages as unread_count' => function ($query) use ($user) {
                            $query->where('sender_id', $user->id)
                                ->whereNull('read_at');
                        }
                    ])
                    ->first();

                $user->chat_conversation_id = $conversation?->id;
                $user->last_message = $conversation?->messages->first();
                $user->unread_count = $conversation?->unread_count ?? 0;

                return $user;
            })
            ->sort(function (User $firstUser, User $secondUser): int {
                $firstMessage = $firstUser->last_message;
                $secondMessage = $secondUser->last_message;

                $activityComparison =
                    ($secondMessage?->created_at?->getTimestamp() ?? 0)
                    <=> ($firstMessage?->created_at?->getTimestamp() ?? 0);

                if ($activityComparison !== 0) {
                    return $activityComparison;
                }

                return ($secondMessage?->id ?? 0) <=> ($firstMessage?->id ?? 0);
            })
            ->values();

        return view('chat.index', compact('users'));
    }

    public function unreadCounts(): JsonResponse
    {
        $currentUser = Auth::user();

        $conversations = $currentUser->conversations()
            ->with([
                'users',
                'messages' => function ($query) {
                    $query->latest()
                        ->orderByDesc('id')
                        ->limit(1);
                },
            ])
            ->get();

        $countsByConversation = Message::query()
            ->whereIn(
                'conversation_id',
                $currentUser->conversations()->select('conversations.id')
            )
            ->where('sender_id', '!=', $currentUser->id)
            ->whereNull('read_at')
            ->selectRaw('conversation_id, COUNT(*) as unread_count')
            ->groupBy('conversation_id')
            ->pluck('unread_count', 'conversation_id');

        $countsByUser = [];
        $lastMessagesByUser = [];

        foreach ($conversations as $conversation) {
            $otherUser = $conversation->users->first(
                fn (User $user): bool => $user->id !== $currentUser->id
            );

            if ($otherUser) {
                $countsByUser[$otherUser->id] =
                    (int) ($countsByConversation[$conversation->id] ?? 0);

                $lastMessage = $conversation->messages->first();
                $lastMessagesByUser[$otherUser->id] = $lastMessage
                    ? [
                        'id' => $lastMessage->id,
                        'body' => $lastMessage->body,
                        'preview' => Str::limit($lastMessage->body, 28),
                        'sender_id' => $lastMessage->sender_id,
                        'conversation_id' => $conversation->id,
                        'created_at' => $lastMessage->created_at->toIso8601String(),
                    ]
                    : null;
            }
        }

        return response()->json([
            'unread_counts' => $countsByUser,
            'last_messages' => $lastMessagesByUser,
        ]);
    }

    // START CONVERSATION
    public function startConversation($userId)
    {
        $otherUser = User::findOrFail($userId);

        abort_if($otherUser->id == Auth::id(), 403);

        $currentUser = Auth::user();

        $conversation = $currentUser->conversations()
            ->whereHas('users', function ($query) use ($userId) {
                $query->where('users.id', $userId);
            })
            ->first();

        if (!$conversation) {
            $conversation = Conversation::create();

            $conversation->users()->attach([
                $currentUser->id,
                $otherUser->id
            ]);
        }

        return redirect()->route('chat.show', $conversation->id);
    }

    
// SHOW CHAT

// SHOW CHAT
public function show($conversationId)
{
    $conversation = Conversation::with('users')
        ->findOrFail($conversationId);

    abort_unless(
        $conversation->users->contains(Auth::id()),
        403
    );

    // Get the other user in this conversation
    $otherUser = $conversation->users
        ->firstWhere('id', '!=', Auth::id());

    // Load current conversation messages
    $messages = $conversation->messages()
        ->with('sender')
        ->orderBy('created_at')
        ->get();

    // Load all users for chat sidebar
    $currentUserId = Auth::id();

    $users = User::where('id', '!=', $currentUserId)
        ->get()
        ->map(function ($user) use ($currentUserId) {

            $userConversation = $user->conversations()
                ->whereHas('users', function ($query) use ($currentUserId) {
                    $query->where('users.id', $currentUserId);
                })
                ->with([
                    'messages' => function ($query) {
                        $query->orderByDesc('id')->limit(1);
                    }
                ])
                ->withCount([
                    'messages as unread_count' => function ($query) use ($user) {
                        $query->where('sender_id', $user->id)
                            ->whereNull('read_at');
                    }
                ])
                ->first();

            $user->chat_conversation_id = $userConversation?->id;
            $user->last_message = $userConversation?->messages->first();
            $user->unread_count = $userConversation?->unread_count ?? 0;

            return $user;
        })
        ->sort(function (User $firstUser, User $secondUser): int {

            $firstMessage = $firstUser->last_message;
            $secondMessage = $secondUser->last_message;

            $activityComparison =
                ($secondMessage?->created_at?->getTimestamp() ?? 0)
                <=>
                ($firstMessage?->created_at?->getTimestamp() ?? 0);

            if ($activityComparison !== 0) {
                return $activityComparison;
            }

            return ($secondMessage?->id ?? 0)
                <=>
                ($firstMessage?->id ?? 0);
        })
        ->values();

    return view('chat.show', compact(
        'conversation',
        'messages',
        'users',
        'otherUser'
    ));
}


    public function syncMessages(int $conversationId): JsonResponse
    {
        $conversation = Conversation::findOrFail($conversationId);

        abort_unless(
            $conversation->users()
                ->where('users.id', Auth::id())
                ->exists(),
            403
        );

        $messages = $conversation->messages()
            ->with('sender')
            ->orderBy('id')
            ->get()
            ->map(static function (Message $message): array {
                return [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender->name,
                    'conversation_id' => $message->conversation_id,
                    'created_at' => $message->created_at->toIso8601String(),
                    'delivered_at' => $message->delivered_at?->toIso8601String(),
                    'read_at' => $message->read_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'messages' => $messages,
        ]);
    }

    // SEND MESSAGE - AJAX
    public function sendMessage(Request $request, $conversationId)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $conversation = Conversation::findOrFail($conversationId);

        abort_unless(
            $conversation->users()
                ->where('users.id', Auth::id())
                ->exists(),
            403
        );

        $message = $conversation->messages()->create([
            'sender_id' => Auth::id(),
            'body' => $validated['body'],
        ]);

        $message->load('sender');

        $broadcasted = true;

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (BroadcastException $exception) {
            $broadcasted = false;

            Log::warning('A chat message was saved but could not be broadcast.', [
                'message_id' => $message->id,
                'conversation_id' => $conversation->id,
                'exception' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'broadcasted' => $broadcasted,
                'message' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender->name,
                    'conversation_id' => $message->conversation_id,
                    'created_at' => $message->created_at->toIso8601String(),
                    'delivered_at' => null,
                    'read_at' => null,
                ],
            ]);
        }

        return redirect()->route('chat.show', $conversationId);
    }

    // MARK MESSAGE AS DELIVERED
    public function markDelivered($messageId)
    {
        $message = Message::with('conversation')->findOrFail($messageId);

        abort_unless(
            $message->conversation->users()
                ->where('users.id', Auth::id())
                ->exists(),
            403
        );

        abort_if($message->sender_id == Auth::id(), 403);

        if (!$message->delivered_at) {
            $message->update([
                'delivered_at' => now(),
            ]);

            $message->refresh();

            broadcast(new MessageStatusUpdated($message));
        }

        return response()->json([
            'success' => true,
            'delivered_at' => $message->delivered_at?->toIso8601String(),
        ]);
    }

    // MARK MESSAGES AS READ
    public function markRead($conversationId)
    {
        $conversation = Conversation::findOrFail($conversationId);

        abort_unless(
            $conversation->users()
                ->where('users.id', Auth::id())
                ->exists(),
            403
        );

        $messages = $conversation->messages()
            ->where('sender_id', '!=', Auth::id())
            ->whereNull('read_at')
            ->orderBy('id')
            ->get();

        foreach ($messages as $message) {
            $message->update([
                'delivered_at' => $message->delivered_at ?? now(),
                'read_at' => now(),
            ]);

            $message->refresh();

            broadcast(new MessageStatusUpdated($message));
        }

        return response()->json([
            'success' => true,
            'read_count' => $messages->count(),
        ]);
    }
}
