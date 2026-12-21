
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Yoo Chat - Conversation</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <script>
        const savedTheme = localStorage.getItem('yoo-chat-theme') || 'light';
        document.documentElement.dataset.theme = savedTheme;
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>

@php
    $otherUser = $conversation->users->first(
        fn ($user) => $user->id != auth()->id()
    );
@endphp

<div class="app-shell">
@include('chat.partials.sidebar')
    {{-- <aside class="sidebar chat-sidebar">

        <div class="sidebar-header">
            <a href="{{ route('chat.index') }}" class="brand">
                <span class="brand-icon">Y</span>
                <span>Yoo Chat</span>
            </a>

            <button class="theme-toggle" id="theme-toggle" type="button">
                🌙
            </button>
        </div>

        <a href="{{ route('chat.index') }}" class="back-link">
            <span>←</span> Back to conversations
        </a>

        <div class="sidebar-title">
            <h3>Chat details</h3>
        </div>

        @if($otherUser)

            <div class="chat-profile">
                <div class="avatar avatar-large">
                    {{ strtoupper(substr($otherUser->name, 0, 1)) }}
                    <span class="user-status-dot"
                          id="status-dot-{{ $otherUser->id }}"></span>
                </div>

                <h3>{{ $otherUser->name }}</h3>

                <span id="status-{{ $otherUser->id }}"
                      class="profile-status">
                    Offline
                </span>
            </div>

        @endif

        <div class="sidebar-info">
            <div>🔒 <span>Private conversation</span></div>
            <div>⚡ <span>Real-time messaging</span></div>
            <div>✓✓ <span>Message read receipts</span></div>
        </div>

        <div class="sidebar-footer">
            <div class="logged-user">
                <div class="avatar avatar-small">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

                <div>
                    <strong>{{ auth()->user()->name }}</strong>
                    <span>You</span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="logout-button">
                    <span>↪</span> Logout
                </button>
            </form>
        </div>

    </aside> --}}

    <main class="chat-main"
          data-chat-view="conversation"
          data-conversation-id="{{ $conversation->id }}"
          data-partner-id="{{ $otherUser?->id }}">

        <header class="chat-header">

            <div class="header-user">

                <div class="avatar">
                    {{ $otherUser
                        ? strtoupper(substr($otherUser->name, 0, 1))
                        : '?' }}
                </div>

                <div>
                    <h2>{{ $otherUser?->name ?? 'Conversation' }}</h2>
                    <span class="header-subtitle" id="header-status">
                        @if($otherUser)
                            Offline
                        @else
                            Private conversation
                        @endif
                    </span>
                </div>

            </div>

            <div class="header-actions">
                <span class="secure-label">🔒 Secure chat</span>
            </div>

        </header>

        <section class="messages-area" id="messages">


@php
    $previousMessageDate = null;
    $todayDate = now('Asia/Kolkata')->toDateString();
    $yesterdayDate = now('Asia/Kolkata')->subDay()->toDateString();
@endphp

@forelse($messages as $message)

    @php
        $messageDate = $message->created_at
            ->timezone('Asia/Kolkata')
            ->toDateString();

        if ($messageDate === $todayDate) {
            $dateLabel = 'Today';
        } elseif ($messageDate === $yesterdayDate) {
            $dateLabel = 'Yesterday';
        } else {
            $dateLabel = $message->created_at
                ->timezone('Asia/Kolkata')
                ->format('F j, Y');
        }
    @endphp

    @if($messageDate !== $previousMessageDate)
        <div class="chat-date-label">
            <span>{{ $dateLabel }}</span>
        </div>
    @endif

    @php
        $previousMessageDate = $messageDate;
    @endphp

    <div class="message-row
        {{ $message->sender_id == auth()->id()
            ? 'message-own'
            : 'message-other' }}"
        id="message-{{ $message->id }}">

        <div class="message-bubble">

            @if($message->sender_id != auth()->id())
                <strong class="message-sender">
                    {{ $message->sender->name }}
                </strong>
            @endif

            <div class="message-body">
                {{ $message->body }}
            </div>

            <div class="message-meta">

                <span class="message-time">
                    {{ $message->created_at->copy()->timezone('Asia/Kolkata')->format('g:i A') }}
                </span>

                @if($message->sender_id == auth()->id())
                    <span
                        class="message-status"
                        id="status-{{ $message->id }}"
                        data-delivered="{{ $message->delivered_at ? '1' : '0' }}"
                        data-read="{{ $message->read_at ? '1' : '0' }}"
                    >
                        @if($message->read_at)
                            <span class="read-tick">✓✓</span>
                        @elseif($message->delivered_at)
                            <span>✓✓</span>
                        @else
                            <span>✓</span>
                        @endif
                    </span>
                @endif

            </div>

        </div>

    </div>

@empty

    <div class="empty-chat" id="empty-chat">
        <div>👋</div>
        <h3>Say hello!</h3>
        <p>Your conversation starts here.</p>
    </div>

@endforelse

            {{-- <div class="chat-date-label">
                <span>Messages</span>
            </div>

            @forelse($messages as $message)

                <div class="message-row
                    {{ $message->sender_id == auth()->id()
                        ? 'message-own'
                        : 'message-other' }}"
                    id="message-{{ $message->id }}">

                    <div class="message-bubble">

                        @if($message->sender_id != auth()->id())
                            <strong class="message-sender">
                                {{ $message->sender->name }}
                            </strong>
                        @endif

                        <div class="message-body">
                            {{ $message->body }}
                        </div>

                        <div class="message-meta">

                            <span class="message-time">
{{ $message->created_at->copy()->timezone('Asia/Kolkata')->format('g:i A') }}                            </span>

 @if($message->sender_id == auth()->id())
    <span
        class="message-status"
        id="status-{{ $message->id }}"
        data-delivered="{{ $message->delivered_at ? '1' : '0' }}"
        data-read="{{ $message->read_at ? '1' : '0' }}"
    >
        @if($message->read_at)
            <span class="read-tick">✓✓</span>
        @elseif($message->delivered_at)
            <span>✓✓</span>
        @else
            <span>✓</span>
        @endif
    </span>
@endif

                        </div>

                    </div>

                </div>

            @empty

                <div class="empty-chat" id="empty-chat">
                    <div>👋</div>
                    <h3>Say hello!</h3>
                    <p>Your conversation starts here.</p>
                </div>

            @endforelse --}}

        </section>

        <div class="typing-area">
            <span id="typing-indicator"></span>
        </div>

        <footer class="message-composer">

            <form id="message-form"
                  action="{{ route('chat.send', $conversation->id) }}"
                  method="POST">

                @csrf

                <input
                    type="text"
                    id="message-input"
                    name="body"
                    placeholder="Write your message..."
                    autocomplete="off"
                    required
                    maxlength="5000"
                >

                <button type="submit" class="send-button">
                    <span>➤</span>
                    Send
                </button>

            </form>

            <div class="composer-caption">
                Press Enter or click Send to message
            </div>

        </footer>

    </main>

</div>


</body>
</html>
