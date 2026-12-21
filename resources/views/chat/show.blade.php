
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

    <main class="chat-main">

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


<script>

document.addEventListener('DOMContentLoaded', () => {
    const currentUserId = Number(@json(auth()->id()));
    const conversationId = @json($conversation->id);
    const otherUserId = Number(@json($otherUser?->id));

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    ).content;

    function getRequestHeaders() {
        const requestHeaders = {
            'X-CSRF-TOKEN': csrfToken,
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        };

        if (typeof window.Echo.socketId === 'function') {
            const socketId = window.Echo.socketId();

            if (socketId) {
                requestHeaders['X-Socket-ID'] = socketId;
            }
        }

        return requestHeaders;
    }

    const input = document.getElementById('message-input');
    const form = document.getElementById('message-form');
    const messages = document.getElementById('messages');
    const typingIndicator = document.getElementById('typing-indicator');
    const statusText = document.getElementById('status-' + otherUserId);
    const statusDot = document.getElementById('status-dot-' + otherUserId);
    const headerStatus = document.getElementById('header-status');
    const themeButton = document.getElementById('theme-toggle');

    let partnerOnline = false;
    let typingTimeout;

    // THEME
    function updateThemeButton() {
        if (themeButton) {
            themeButton.textContent =
                document.documentElement.dataset.theme === 'dark'
                    ? '☀️' : '🌙';
        }
    }

    updateThemeButton();

    themeButton?.addEventListener('click', () => {
        const next =
            document.documentElement.dataset.theme === 'dark'
                ? 'light' : 'dark';

        document.documentElement.dataset.theme = next;
        localStorage.setItem('yoo-chat-theme', next);
        updateThemeButton();
    });

    // TIME
    function formatTime(value) {
        return new Date(value).toLocaleTimeString('en-IN', {
            timeZone: 'Asia/Kolkata',
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        });
    }

    // SCROLL
    function scrollBottom() {
        messages.scrollTop = messages.scrollHeight;
    }

    // UPDATE ALL OWN MESSAGE TICKS
    function updateTicks() {
        document.querySelectorAll('.message-own .message-status')
            .forEach(status => {
                if (status.dataset.read === '1') {
                    status.innerHTML = '<span class="read-tick">✓✓</span>';
                } else if (status.dataset.delivered === '1') {
                    status.textContent = '✓✓';
                } else {
                    status.textContent = '✓';
                }
            });
    }

    // ONLINE STATUS
    function updatePartnerStatus(isOnline) {
        partnerOnline = isOnline;

        if (statusText) {
            statusText.textContent = isOnline ? 'Online' : 'Offline';
            statusText.classList.toggle('online-text', isOnline);
        }

        if (headerStatus) {
            headerStatus.textContent = isOnline ? 'Online' : 'Offline';
            headerStatus.classList.toggle('online-text', isOnline);
        }

        if (statusDot) {
            statusDot.classList.toggle('online-dot', isOnline);
        }

        updateTicks();
    }

    // PRIVATE CONVERSATION CHANNEL
    const channel = window.Echo.private(
        'conversation.' + conversationId
    );

    // MARK UNREAD MESSAGES AS READ ONLY WHEN CHAT IS VISIBLE
    async function markConversationRead() {
        if (
            document.visibilityState !== 'visible' ||
            !document.hasFocus()
        ) {
            return;
        }

        try {
            await fetch('/chat/' + conversationId + '/read', {
                method: 'POST',
                headers: getRequestHeaders()
            });
        } catch (error) {
            console.error('Read status error:', error);
        }
    }

    function appendOwnMessage(messageId, body, createdAt, isDelivered, isRead) {
        if (document.getElementById('message-' + messageId)) {
            return;
        }

        document.getElementById('empty-chat')?.remove();

        const row = document.createElement('div');
        row.className = 'message-row message-own';
        row.id = 'message-' + messageId;

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble';

        const messageBody = document.createElement('div');
        messageBody.className = 'message-body';
        messageBody.textContent = body;

        const meta = document.createElement('div');
        meta.className = 'message-meta';

        const time = document.createElement('span');
        time.className = 'message-time';
        time.textContent = formatTime(createdAt);

        const status = document.createElement('span');
        status.className = 'message-status';
        status.id = 'status-' + messageId;
        status.dataset.delivered = isDelivered ? '1' : '0';
        status.dataset.read = isRead ? '1' : '0';
        status.textContent = isDelivered ? '✓✓' : '✓';

        meta.append(time, status);
        bubble.append(messageBody, meta);
        row.appendChild(bubble);
        messages.appendChild(row);

        if (isRead) {
            updateTicks();
        }
    }

    function sortMessageHistory() {
        const messageRows = Array.from(
            messages.querySelectorAll('.message-row[id^="message-"]')
        );

        messageRows.sort((firstRow, secondRow) => {
            const firstId = Number(firstRow.id.replace('message-', ''));
            const secondId = Number(secondRow.id.replace('message-', ''));

            return firstId - secondId;
        });

        messageRows.forEach(row => messages.appendChild(row));
    }

    // APPEND RECEIVED MESSAGE
    async function receiveMessage(event) {
        const existingMessage = document.getElementById(
            'message-' + event.id
        );

        if (existingMessage) {
            if (Number(event.sender_id) === currentUserId) {
                const status = document.getElementById(
                    'status-' + event.id
                );

                if (status) {
                    status.dataset.delivered =
                        event.delivered_at ? '1' : '0';
                    status.dataset.read = event.read_at ? '1' : '0';
                    updateTicks();
                }
            }

            return;
        }

        if (Number(event.sender_id) === currentUserId) {
            appendOwnMessage(
                event.id,
                event.body,
                event.created_at,
                Boolean(event.delivered_at),
                Boolean(event.read_at)
            );
            scrollBottom();
            return;
        }

        document.getElementById('empty-chat')?.remove();

        const row = document.createElement('div');
        row.className = 'message-row message-other';
        row.id = 'message-' + event.id;

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble';

        const sender = document.createElement('strong');
        sender.className = 'message-sender';
        sender.textContent = event.sender_name;

        const body = document.createElement('div');
        body.className = 'message-body';
        body.textContent = event.body;

        const meta = document.createElement('div');
        meta.className = 'message-meta';

        const time = document.createElement('span');
        time.className = 'message-time';
        time.textContent = formatTime(event.created_at);

        meta.appendChild(time);
        bubble.append(sender, body, meta);
        row.appendChild(bubble);
        messages.appendChild(row);

        scrollBottom();

        try {
            await fetch('/message/' + event.id + '/delivered', {
                method: 'POST',
                headers: getRequestHeaders()
            });

            if (
                document.visibilityState === 'visible' &&
                document.hasFocus()
            ) {
                await markConversationRead();
            }
        } catch (error) {
            console.error('Message delivery error:', error);
        }
    }

    async function syncConversationMessages() {
        try {
            const response = await fetch(
                '/chat/' + conversationId + '/messages',
                {
                    headers: {
                        'Accept': 'application/json'
                    }
                }
            );

            if (!response.ok) {
                throw new Error('Could not synchronize conversation history.');
            }

            const result = await response.json();

            for (const message of result.messages) {
                await receiveMessage(message);
            }

            sortMessageHistory();
            scrollBottom();
        } catch (error) {
            console.error('Conversation synchronization error:', error);
        }
    }

    // RECEIVE NEW MESSAGES
    channel.listen('.message.sent', receiveMessage);
    channel.error(error => {
        console.error('Conversation channel subscription error:', error);
    });

    // RECEIVE TICK UPDATES
    channel.listen('.message.status.updated', event => {
        const status = document.getElementById('status-' + event.id);

        if (!status) return;

        if (event.read_at) {
            status.dataset.read = '1';
            status.dataset.delivered = '1';
            status.innerHTML = '<span class="read-tick">✓✓</span>';
        } else if (event.delivered_at) {
            status.dataset.delivered = '1';
            status.textContent = '✓✓';
        } else {
            updateTicks();
        }
    });

    syncConversationMessages();

    // AJAX SEND MESSAGE
    form.addEventListener('submit', async event => {
        event.preventDefault();

        const body = input.value.trim();
        if (!body) return;

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: getRequestHeaders(),
                body: JSON.stringify({ body: body })
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Message could not be sent');
            }

            const message = result.message;
            if (result.broadcasted === false) {
                console.warn(
                    'Message saved; it will sync to other devices when Reverb reconnects.'
                );
            }

            appendOwnMessage(
                message.id,
                message.body,
                message.created_at,
                Boolean(message.delivered_at),
                Boolean(message.read_at)
            );

            input.value = '';
            scrollBottom();
            input.focus();

        } catch (error) {
            console.error('Send message error:', error);
            alert(error.message);
        } finally {
            button.disabled = false;
        }
    });

    
// TYPING
if (input && typingIndicator) {

    input.addEventListener('input', () => {

        channel.whisper('typing', {
            name: @json(auth()->user()->name),
            typing: true
        });

        clearTimeout(typingTimeout);

        typingTimeout = setTimeout(() => {

            channel.whisper('typing', {
                name: @json(auth()->user()->name),
                typing: false
            });

        }, 1500);

    });

    channel.listenForWhisper('typing', event => {

        typingIndicator.textContent = event.typing
            ? event.name + ' is typing...'
            : '';

    });
}

// PRESENCE CHANNEL
window.Echo.join('online')

    .here(users => {

        updatePartnerStatus(
            users.some(user => Number(user.id) === otherUserId)
        );

    })

    .joining(user => {

        if (Number(user.id) === otherUserId) {
            updatePartnerStatus(true);
        }

    })

    .leaving(user => {

        if (Number(user.id) === otherUserId) {
            updatePartnerStatus(false);
        }

    });

// MARK READ AFTER SUBSCRIPTION
channel.subscribed(() => {
    syncConversationMessages();
    markConversationRead();
});

// MARK READ WHEN TAB BECOMES ACTIVE
document.addEventListener('visibilitychange', () => {

    if (document.visibilityState === 'visible') {
        markConversationRead();
    }

});

window.addEventListener('focus', markConversationRead);

scrollBottom();

});
</script>
</body>
</html>
