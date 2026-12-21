
<!DOCTYPE html>
<html lang="en" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Yoo Chat</title>

    <link rel="stylesheet" href="{{ asset('css/style.css') }}">

    <script>
        const savedTheme = localStorage.getItem('yoo-chat-theme') || 'light';
        document.documentElement.dataset.theme = savedTheme;
    </script>

    @vite('resources/js/app.js')
</head>

<body>

<div class="app-shell">
    @include('chat.partials.sidebar')

    {{-- <aside class="sidebar">

        <div class="sidebar-header">

            <a href="{{ route('chat.index') }}" class="brand">
                <span class="brand-icon">Y</span>
                <span>Yoo Chat</span>
            </a>

            <button class="theme-toggle" id="theme-toggle" type="button">
                🌙
            </button>

        </div>


        <div class="profile-card">

            <div class="avatar avatar-primary">
                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
            </div>

            <div class="profile-info">
                <strong>{{ auth()->user()->name }}</strong>
                <span>My account</span>
            </div>

            <span class="my-online-dot"></span>

        </div>


        <div class="sidebar-title">
            <h3>Messages</h3>
            <span class="user-count">{{ $users->count() }}</span>
        </div>


        <div class="search-box">
            <span>⌕</span>
            <input
                type="text"
                id="user-search"
                placeholder="Search people..."
            >
        </div>


        <div class="user-list" id="user-list">

            @forelse($users as $user)

         <a href="{{ route('chat.start', $user->id) }}"
   class="user-card"
   data-name="{{ strtolower($user->name) }}"
   data-user-id="{{ $user->id }}"
   data-conversation-id="{{ $user->chat_conversation_id }}"
   data-last-message-id="{{ $user->last_message?->id ?? '' }}"
   data-last-message-created-at="{{ $user->last_message?->created_at?->toIso8601String() ?? '' }}">
                    <div class="avatar">

                        {{ strtoupper(substr($user->name, 0, 1)) }}

                        <span
                            class="user-status-dot"
                            id="status-dot-{{ $user->id }}">
                        </span>

                    </div>


                    <div class="user-details">

                        <strong>{{ $user->name }}</strong>

                        <span id="status-{{ $user->id }}">
                            Offline
                        </span>

                        <small class="last-message-preview"
       id="last-message-{{ $user->id }}">
    @if($user->last_message)
        @if($user->last_message->sender_id == auth()->id())
            You:
        @endif
        {{ \Illuminate\Support\Str::limit($user->last_message->body, 28) }}
    @else
        Start a conversation
    @endif
</small>

                    </div>


                    <div class="user-card-meta">

    <small class="last-message-time"
           id="last-time-{{ $user->id }}">
        @if($user->last_message)
            {{ $user->last_message->created_at->copy()
                ->timezone('Asia/Kolkata')->format('g:i A') }}
        @endif
    </small>

    <span class="unread-badge"
          id="unread-{{ $user->id }}"
          @if($user->unread_count === 0) hidden @endif>
        {{ $user->unread_count }}
    </span>

</div>

                </a>

            @empty

                <div class="empty-users">
                    <span>👥</span>
                    <p>No other users found.</p>
                </div>

            @endforelse


            <p class="no-search-results" id="no-results" hidden>
                No matching users found.
            </p>

        </div>


        <div class="sidebar-footer">

            <form method="POST" action="{{ route('logout') }}">
                @csrf

                <button type="submit" class="logout-button">
                    <span>↪</span> Logout
                </button>

            </form>

            <span>Yoo Chat · Real-time messaging</span>

        </div>

    </aside> --}}


    <main class="welcome-panel" data-chat-view="welcome">

        <div class="welcome-content">

            <div class="welcome-icon">💬</div>

            <h1>Welcome to Yoo Chat</h1>

            <p>
                Your conversations, all in one place.
                Select someone from the sidebar to start chatting.
            </p>

            <div class="welcome-features">
                <span>⚡ Real-time messages</span>
                <span>🟢 Online status</span>
                <span>✓✓ Read receipts</span>
            </div>

        </div>

        <div class="welcome-bottom">
            Made with ❤️ using Laravel & Reverb
        </div>

    </main>

</div>



</body>
</html>
