
<aside class="sidebar">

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
        <input type="text" id="user-search" placeholder="Search people...">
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

                    <span class="user-status-dot"
                          id="status-dot-{{ $user->id }}">
                    </span>
                </div>

                <div class="user-details">
                    <strong>{{ $user->name }}</strong>

                    <span id="status-{{ $user->id }}">Offline</span>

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
                            {{ $user->last_message->created_at->copy()->timezone('Asia/Kolkata')->format('g:i A') }}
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

</aside>


<script>
document.addEventListener('DOMContentLoaded', () => {

    // THEME TOGGLE

    const themeButton = document.getElementById('theme-toggle');

    function updateThemeButton() {
        if (!themeButton) return;

        themeButton.textContent =
            document.documentElement.dataset.theme === 'dark'
                ? '☀️'
                : '🌙';
    }

    updateThemeButton();

    if (themeButton) {
        themeButton.addEventListener('click', () => {
            const current = document.documentElement.dataset.theme;
            const next = current === 'dark' ? 'light' : 'dark';

            document.documentElement.dataset.theme = next;
            localStorage.setItem('yoo-chat-theme', next);

            updateThemeButton();
        });
    }


    // SEARCH USERS

    const searchInput = document.getElementById('user-search');
    const userCards = document.querySelectorAll('.user-card');
    const noResults = document.getElementById('no-results');

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const search = searchInput.value.toLowerCase().trim();
            let visibleCount = 0;

            userCards.forEach(card => {
                const matches = card.dataset.name.includes(search);
                card.hidden = !matches;

                if (matches) visibleCount++;
            });

            if (noResults) {
                noResults.hidden = visibleCount !== 0;
            }
        });
    }


    // ONLINE / OFFLINE STATUS

    const currentUserId = Number(@json(auth()->id()));

    const csrfToken = document.querySelector(
        'meta[name="csrf-token"]'
    )?.content;

    const onlineUsers = new Set();
    const inboxEventRevisions = new Map();
    const latestMessageIds = new Map();
    const latestStatusMessageIds = new Map();

    userCards.forEach(card => {
        const messageId = Number(card.dataset.lastMessageId || 0);

        if (messageId > 0) {
            latestMessageIds.set(
                Number(card.dataset.userId),
                messageId
            );
        }
    });

    function formatSidebarTime(value) {
        if (!value) return '';

        return new Date(value).toLocaleTimeString('en-US', {
            timeZone: 'Asia/Kolkata',
            hour: 'numeric',
            minute: '2-digit',
            hour12: true
        });
    }

    function findUserCard(userId) {
        return Array.from(userCards).find(
            card => Number(card.dataset.userId) === Number(userId)
        );
    }

    function recordInboxEvent(userId) {
        const revision = inboxEventRevisions.get(userId) || 0;
        inboxEventRevisions.set(userId, revision + 1);
    }

    function updateUnreadBadge(userId, unreadCount) {
        const badge = document.getElementById('unread-' + userId);

        if (!badge) return;

        badge.textContent = String(unreadCount);
        badge.hidden = unreadCount === 0;
    }

    function updateLastMessage(userId, message) {
        const card = findUserCard(userId);

        if (!card) return;

        const preview = document.getElementById(
            'last-message-' + userId
        );

        const time = document.getElementById('last-time-' + userId);

        if (!message) {
            latestMessageIds.delete(userId);

            card.dataset.lastMessageId = '';
            card.dataset.lastMessageCreatedAt = '';
            card.dataset.conversationId = '';

            if (preview) preview.textContent = 'Start a conversation';
            if (time) time.textContent = '';

            return;
        }

        const messageId = Number(message.id);
        const latestMessageId = latestMessageIds.get(userId) || 0;

        if (messageId < latestMessageId) return;

        latestMessageIds.set(userId, messageId);

        card.dataset.lastMessageId = String(messageId);
        card.dataset.lastMessageCreatedAt = message.created_at;
        card.dataset.conversationId = String(message.conversation_id);

        if (preview) {
            const messagePreview = typeof message.preview === 'string'
                ? message.preview
                : message.body;

            preview.textContent = Number(message.sender_id) === currentUserId
                ? 'You: ' + messagePreview
                : messagePreview;
        }

        if (time) {
            time.textContent = formatSidebarTime(message.created_at);
        }
    }

    function sortUserCardsByActivity() {
        const userList = document.getElementById('user-list');

        if (!userList) return;

        const sortedCards = Array.from(userCards).sort((a, b) => {
            const firstTimestamp =
                Date.parse(a.dataset.lastMessageCreatedAt || '') || 0;

            const secondTimestamp =
                Date.parse(b.dataset.lastMessageCreatedAt || '') || 0;

            if (firstTimestamp !== secondTimestamp) {
                return secondTimestamp - firstTimestamp;
            }

            return Number(b.dataset.lastMessageId || 0)
                - Number(a.dataset.lastMessageId || 0);
        });

        sortedCards.forEach(card => userList.append(card));
    }

    function handleMessageSent(event) {
        const senderId = Number(event.sender_id);

        const otherUserId = senderId === currentUserId
            ? Number(event.receiver_id)
            : senderId;

        const card = findUserCard(otherUserId);

        if (!card) return;

        const messageId = Number(event.id);
        const latestMessageId = latestMessageIds.get(otherUserId) || 0;

        if (messageId <= latestMessageId) return;

        recordInboxEvent(otherUserId);
        updateLastMessage(otherUserId, event);
        sortUserCardsByActivity();

        if (senderId !== currentUserId) {
            updateUnreadBadge(
                otherUserId,
                Number(event.unread_count) || 0
            );
        }
    }

    function handleMessageStatusUpdated(event) {
        const receiverId = Number(event.receiver_id);

        if (receiverId !== currentUserId) return;

        const otherUserId = Number(event.sender_id);
        const card = findUserCard(otherUserId);

        if (!card) return;

        const messageId = Number(event.id);

        const latestStatusMessageId =
            latestStatusMessageIds.get(otherUserId) || 0;

        if (messageId < latestStatusMessageId) return;

        latestStatusMessageIds.set(otherUserId, messageId);
        recordInboxEvent(otherUserId);

        updateUnreadBadge(
            otherUserId,
            Number(event.unread_count) || 0
        );
    }

    async function syncInboxState() {
        const revisionsAtStart = new Map();

        userCards.forEach(card => {
            const userId = Number(card.dataset.userId);

            revisionsAtStart.set(
                userId,
                inboxEventRevisions.get(userId) || 0
            );
        });

        try {
            const response = await fetch('/chat/unread-counts', {
                headers: {
                    'Accept': 'application/json'
                }
            });

            if (!response.ok) {
                throw new Error('Could not synchronize unread counts.');
            }

            const result = await response.json();

            userCards.forEach(card => {
                const userId = Number(card.dataset.userId);

                const revisionAtStart =
                    revisionsAtStart.get(userId) || 0;

                const currentRevision =
                    inboxEventRevisions.get(userId) || 0;

                if (currentRevision !== revisionAtStart) return;

                const unreadCount =
                    Number(result.unread_counts[userId]) || 0;

                updateUnreadBadge(userId, unreadCount);

                updateLastMessage(
                    userId,
                    result.last_messages[userId] || null
                );
            });

            sortUserCardsByActivity();

        } catch (error) {
            console.error('Inbox synchronization error:', error);
        }
    }


    // PRIVATE INBOX CHANNEL

    const inboxChannel = window.Echo.private(
        'App.Models.User.' + currentUserId
    );

    inboxChannel.listen('.message.sent', async event => {

        if (Number(event.receiver_id) === currentUserId) {
            try {
                await fetch('/message/' + event.id + '/delivered', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

            } catch (error) {
                console.error('Auto delivery error:', error);
            }
        }

        handleMessageSent(event);
    });

    inboxChannel.listen(
        '.message.status.updated',
        handleMessageStatusUpdated
    );

    inboxChannel.error(error => {
        console.error('Inbox channel subscription error:', error);
    });

    syncInboxState();

    inboxChannel.subscribed(() => {
        syncInboxState();
    });


    // UPDATE USER STATUS

    function updateStatus(userId) {
        const statusText = document.getElementById('status-' + userId);
        const statusDot = document.getElementById('status-dot-' + userId);

        if (!statusText || !statusDot) return;

        if (onlineUsers.has(Number(userId))) {
            statusText.textContent = 'Online';
            statusText.classList.add('online-text');
            statusDot.classList.add('online-dot');
        } else {
            statusText.textContent = 'Offline';
            statusText.classList.remove('online-text');
            statusDot.classList.remove('online-dot');
        }
    }


    // PRESENCE CHANNEL

    window.Echo.join('online')

        .here(users => {
            onlineUsers.clear();

            users.forEach(user => {
                onlineUsers.add(Number(user.id));
            });

            userCards.forEach(card => {
                const dot = card.querySelector('.user-status-dot');

                if (dot) {
                    updateStatus(
                        dot.id.replace('status-dot-', '')
                    );
                }
            });
        })

        .joining(user => {
            onlineUsers.add(Number(user.id));
            updateStatus(user.id);
        })

        .leaving(user => {
            onlineUsers.delete(Number(user.id));
            updateStatus(user.id);
        });

});
</script>
