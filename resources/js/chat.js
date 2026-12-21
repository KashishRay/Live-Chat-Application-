const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
const onlineUsers = window.__yooOnlineUsers instanceof Set
    ? window.__yooOnlineUsers
    : new Set();

window.__yooOnlineUsers = onlineUsers;

let activeConversation = null;
let navigationSequence = 0;

function requestHeaders(includeJsonContentType = false) {
    const headers = {
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
    };

    if (includeJsonContentType) {
        headers['Content-Type'] = 'application/json';
    }

    if (typeof window.Echo.socketId === 'function') {
        const socketId = window.Echo.socketId();

        if (socketId) {
            headers['X-Socket-ID'] = socketId;
        }
    }

    return headers;
}

function currentUserId() {
    return Number(document.querySelector('.sidebar')?.dataset.currentUserId || 0);
}

function currentUserName() {
    return document.querySelector('.sidebar .profile-info strong')
        ?.textContent.trim() || '';
}

function activeMain() {
    return document.querySelector('.app-shell > main');
}

function formatSidebarTime(value) {
    if (!value) {
        return '';
    }

    return new Date(value).toLocaleTimeString('en-US', {
        timeZone: 'Asia/Kolkata',
        hour: 'numeric',
        minute: '2-digit',
        hour12: true,
    });
}

function formatMessageTime(value) {
    return new Date(value).toLocaleTimeString('en-IN', {
        timeZone: 'Asia/Kolkata',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true,
    });
}

function findUserCard(userId) {
    return Array.from(document.querySelectorAll('.user-card')).find(
        card => Number(card.dataset.userId) === Number(userId),
    );
}

function updatePartnerStatus(userId, main = activeMain()) {
    if (!main || Number(main.dataset.partnerId) !== Number(userId)) {
        return;
    }

    const isOnline = onlineUsers.has(Number(userId));
    const statusText = document.getElementById('status-' + userId);
    const statusDot = document.getElementById('status-dot-' + userId);
    const headerStatus = main.querySelector('#header-status');

    if (statusText) {
        statusText.textContent = isOnline ? 'Online' : 'Offline';
        statusText.classList.toggle('online-text', isOnline);
    }

    if (statusDot) {
        statusDot.classList.toggle('online-dot', isOnline);
    }

    if (headerStatus) {
        headerStatus.textContent = isOnline ? 'Online' : 'Offline';
        headerStatus.classList.toggle('online-text', isOnline);
    }
}

function updateAllOnlineStatuses() {
    document.querySelectorAll('.user-card[data-user-id]').forEach(card => {
        const userId = Number(card.dataset.userId);
        const statusText = document.getElementById('status-' + userId);
        const statusDot = document.getElementById('status-dot-' + userId);
        const isOnline = onlineUsers.has(userId);

        if (statusText) {
            statusText.textContent = isOnline ? 'Online' : 'Offline';
            statusText.classList.toggle('online-text', isOnline);
        }

        if (statusDot) {
            statusDot.classList.toggle('online-dot', isOnline);
        }
    });

    const main = activeMain();

    if (main?.dataset.partnerId) {
        updatePartnerStatus(Number(main.dataset.partnerId), main);
    }
}

function updateUnreadBadge(userId, unreadCount) {
    const badge = document.getElementById('unread-' + userId);

    if (!badge) {
        return;
    }

    const count = Math.max(0, Number(unreadCount) || 0);
    badge.textContent = String(count);
    badge.hidden = count === 0;
}

const latestMessageIds = new Map();
const inboxEventRevisions = new Map();
const latestStatusMessageIds = new Map();

function updateLastMessage(userId, message) {
    const card = findUserCard(userId);

    if (!card) {
        return;
    }

    const preview = document.getElementById('last-message-' + userId);
    const time = document.getElementById('last-time-' + userId);

    if (!message) {
        latestMessageIds.delete(Number(userId));
        card.dataset.lastMessageId = '';
        card.dataset.lastMessageCreatedAt = '';
        card.dataset.conversationId = '';

        if (preview) {
            preview.textContent = 'Start a conversation';
        }

        if (time) {
            time.textContent = '';
        }

        return;
    }

    const messageId = Number(message.id);
    const latestMessageId = latestMessageIds.get(Number(userId)) || 0;

    if (messageId < latestMessageId) {
        return;
    }

    latestMessageIds.set(Number(userId), messageId);
    card.dataset.lastMessageId = String(messageId);
    card.dataset.lastMessageCreatedAt = message.created_at;
    card.dataset.conversationId = String(message.conversation_id);

    if (preview) {
        const messagePreview = typeof message.preview === 'string'
            ? message.preview
            : message.body;

        preview.textContent = Number(message.sender_id) === currentUserId()
            ? 'You: ' + messagePreview
            : messagePreview;
    }

    if (time) {
        time.textContent = formatSidebarTime(message.created_at);
    }
}

function sortUserCardsByActivity() {
    const userList = document.getElementById('user-list');

    if (!userList) {
        return;
    }

    const cards = Array.from(userList.querySelectorAll('.user-card'));

    cards.sort((firstCard, secondCard) => {
        const firstTimestamp =
            Date.parse(firstCard.dataset.lastMessageCreatedAt || '') || 0;
        const secondTimestamp =
            Date.parse(secondCard.dataset.lastMessageCreatedAt || '') || 0;

        if (firstTimestamp !== secondTimestamp) {
            return secondTimestamp - firstTimestamp;
        }

        return Number(secondCard.dataset.lastMessageId || 0)
            - Number(firstCard.dataset.lastMessageId || 0);
    });

    cards.forEach(card => userList.append(card));
}

function recordInboxEvent(userId) {
    const revision = inboxEventRevisions.get(userId) || 0;
    inboxEventRevisions.set(userId, revision + 1);
}

function handleMessageSent(event) {
    const senderId = Number(event.sender_id);
    const otherUserId = senderId === currentUserId()
        ? Number(event.receiver_id)
        : senderId;
    const card = findUserCard(otherUserId);

    if (!card) {
        return;
    }

    const messageId = Number(event.id);
    const latestMessageId = latestMessageIds.get(otherUserId) || 0;

    if (messageId <= latestMessageId) {
        return;
    }

    recordInboxEvent(otherUserId);
    updateLastMessage(otherUserId, event);
    sortUserCardsByActivity();

    if (senderId !== currentUserId()) {
        updateUnreadBadge(otherUserId, event.unread_count);
    }
}

function handleMessageStatusUpdated(event) {
    if (Number(event.receiver_id) !== currentUserId()) {
        return;
    }

    const otherUserId = Number(event.sender_id);

    if (!findUserCard(otherUserId)) {
        return;
    }

    const messageId = Number(event.id);
    const latestStatusMessageId =
        latestStatusMessageIds.get(otherUserId) || 0;

    if (messageId < latestStatusMessageId) {
        return;
    }

    latestStatusMessageIds.set(otherUserId, messageId);
    recordInboxEvent(otherUserId);
    updateUnreadBadge(otherUserId, event.unread_count);
}

async function synchronizeInbox() {
    const revisionsAtStart = new Map();

    document.querySelectorAll('.user-card[data-user-id]').forEach(card => {
        const userId = Number(card.dataset.userId);
        revisionsAtStart.set(userId, inboxEventRevisions.get(userId) || 0);

        const messageId = Number(card.dataset.lastMessageId || 0);

        if (messageId > 0) {
            latestMessageIds.set(
                userId,
                Math.max(messageId, latestMessageIds.get(userId) || 0),
            );
        }
    });

    try {
        const response = await fetch('/chat/unread-counts', {
            headers: requestHeaders(),
        });

        if (!response.ok) {
            throw new Error('Could not synchronize unread counts.');
        }

        const result = await response.json();

        document.querySelectorAll('.user-card[data-user-id]').forEach(card => {
            const userId = Number(card.dataset.userId);
            const initialRevision = revisionsAtStart.get(userId) || 0;
            const currentRevision = inboxEventRevisions.get(userId) || 0;

            if (initialRevision !== currentRevision) {
                return;
            }

            updateUnreadBadge(userId, result.unread_counts?.[userId]);
            updateLastMessage(userId, result.last_messages?.[userId] || null);
        });

        sortUserCardsByActivity();
    } catch (error) {
        console.error('Inbox synchronization error:', error);
    }
}

async function acknowledgeDelivery(messageId) {
    const response = await fetch('/message/' + messageId + '/delivered', {
        method: 'POST',
        headers: requestHeaders(),
    });

    if (!response.ok) {
        throw new Error('Could not update message delivery status.');
    }
}

function initializeSidebar() {
    document.querySelectorAll('.user-card[data-user-id]').forEach(card => {
        const userId = Number(card.dataset.userId);
        const messageId = Number(card.dataset.lastMessageId || 0);

        if (messageId > 0) {
            latestMessageIds.set(userId, messageId);
        }
    });

    const themeButton = document.getElementById('theme-toggle');

    if (themeButton) {
        const updateThemeButton = () => {
            themeButton.textContent =
                document.documentElement.dataset.theme === 'dark'
                    ? '☀️'
                    : '🌙';
        };

        updateThemeButton();
        themeButton.addEventListener('click', () => {
            const nextTheme =
                document.documentElement.dataset.theme === 'dark'
                    ? 'light'
                    : 'dark';

            document.documentElement.dataset.theme = nextTheme;
            localStorage.setItem('yoo-chat-theme', nextTheme);
            updateThemeButton();
        });
    }

    const searchInput = document.getElementById('user-search');
    const noResults = document.getElementById('no-results');

    searchInput?.addEventListener('input', () => {
        const search = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        document.querySelectorAll('.user-card[data-name]').forEach(card => {
            const matches = card.dataset.name.includes(search);
            card.hidden = !matches;

            if (matches) {
                visibleCount++;
            }
        });

        if (noResults) {
            noResults.hidden = visibleCount !== 0;
        }
    });

    if (!window.__yooPresenceChannel) {
        window.__yooPresenceChannel = window.Echo.join('online')
            .here(users => {
                onlineUsers.clear();
                users.forEach(user => onlineUsers.add(Number(user.id)));
                updateAllOnlineStatuses();
            })
            .joining(user => {
                onlineUsers.add(Number(user.id));
                updateAllOnlineStatuses();
            })
            .leaving(user => {
                onlineUsers.delete(Number(user.id));
                updateAllOnlineStatuses();
            })
            .error(error => {
                console.error('Presence channel subscription error:', error);
            });
    }

    if (!window.__yooInboxChannel) {
        window.__yooInboxChannel = window.Echo.private(
            'App.Models.User.' + currentUserId(),
        )
            .listen('.message.sent', event => {
                handleMessageSent(event);

                const activeConversationReceivesMessage =
                    activeConversation?.subscribed &&
                    activeConversation.conversationId === Number(event.conversation_id);

                if (
                    Number(event.receiver_id) === currentUserId() &&
                    !activeConversationReceivesMessage
                ) {
                    acknowledgeDelivery(event.id).catch(error => {
                        console.error('Auto delivery error:', error);
                    });
                }
            })
            .listen(
                '.message.status.updated',
                handleMessageStatusUpdated,
            )
            .error(error => {
                console.error('Inbox channel subscription error:', error);
            });

        window.__yooInboxChannel.subscribed(() => {
            synchronizeInbox();
        });
    }

    synchronizeInbox();
}

function updateTicks(main) {
    main.querySelectorAll('.message-own .message-status').forEach(status => {
        if (status.dataset.read === '1') {
            status.innerHTML = '<span class="read-tick">✓✓</span>';
        } else if (status.dataset.delivered === '1') {
            status.textContent = '✓✓';
        } else {
            status.textContent = '✓';
        }
    });
}

function appendOwnMessage(main, message) {
    const messages = main.querySelector('#messages');

    if (main.querySelector('#message-' + message.id)) {
        return;
    }

    main.querySelector('#empty-chat')?.remove();

    const row = document.createElement('div');
    row.className = 'message-row message-own';
    row.id = 'message-' + message.id;

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';

    const body = document.createElement('div');
    body.className = 'message-body';
    body.textContent = message.body;

    const meta = document.createElement('div');
    meta.className = 'message-meta';

    const time = document.createElement('span');
    time.className = 'message-time';
    time.textContent = formatMessageTime(message.created_at);

    const status = document.createElement('span');
    status.className = 'message-status';
    status.id = 'status-' + message.id;
    status.dataset.delivered = message.delivered_at ? '1' : '0';
    status.dataset.read = message.read_at ? '1' : '0';
    status.textContent = message.delivered_at ? '✓✓' : '✓';

    meta.append(time, status);
    bubble.append(body, meta);
    row.append(bubble);
    messages.append(row);
}

function appendReceivedMessage(main, message) {
    const messages = main.querySelector('#messages');

    if (main.querySelector('#message-' + message.id)) {
        return;
    }

    main.querySelector('#empty-chat')?.remove();

    const row = document.createElement('div');
    row.className = 'message-row message-other';
    row.id = 'message-' + message.id;

    const bubble = document.createElement('div');
    bubble.className = 'message-bubble';

    const sender = document.createElement('strong');
    sender.className = 'message-sender';
    sender.textContent = message.sender_name;

    const body = document.createElement('div');
    body.className = 'message-body';
    body.textContent = message.body;

    const meta = document.createElement('div');
    meta.className = 'message-meta';

    const time = document.createElement('span');
    time.className = 'message-time';
    time.textContent = formatMessageTime(message.created_at);

    meta.append(time);
    bubble.append(sender, body, meta);
    row.append(bubble);
    messages.append(row);
}

function sortMessageHistory(main) {
    const messages = main.querySelector('#messages');
    const messageRows = Array.from(
        messages.querySelectorAll('.message-row[id^="message-"]'),
    );

    messageRows.sort((firstRow, secondRow) => {
        const firstId = Number(firstRow.id.replace('message-', ''));
        const secondId = Number(secondRow.id.replace('message-', ''));

        return firstId - secondId;
    });

    messageRows.forEach(row => messages.append(row));
}

function scrollToBottom(main) {
    const messages = main.querySelector('#messages');
    messages.scrollTop = messages.scrollHeight;
}

function destroyConversation() {
    if (!activeConversation) {
        return;
    }

    const {
        abortController,
        channel,
        conversationId,
        isTyping,
        remoteTypingTimeout,
        typingTimeout,
        subscribed,
        typingName,
    } = activeConversation;

    clearTimeout(remoteTypingTimeout);
    clearTimeout(typingTimeout);

    if (isTyping && subscribed) {
        channel.whisper('typing', {
            name: typingName,
            typing: false,
        });
    }

    abortController.abort();
    window.Echo.leave('conversation.' + conversationId);
    activeConversation = null;
}

function initializeConversation(main) {
    if (!main?.dataset.conversationId || !main.dataset.partnerId) {
        updateAllOnlineStatuses();
        return;
    }

    const conversationId = Number(main.dataset.conversationId);
    const partnerId = Number(main.dataset.partnerId);
    const userId = currentUserId();
    const input = main.querySelector('#message-input');
    const form = main.querySelector('#message-form');
    const messages = main.querySelector('#messages');
    const typingIndicator = main.querySelector('#typing-indicator');
    const abortController = new AbortController();
    const channel = window.Echo.private('conversation.' + conversationId);

    activeConversation = {
        abortController,
        channel,
        conversationId,
        isTyping: false,
        remoteTypingTimeout: null,
        readRequest: null,
        subscribed: false,
        typingName: currentUserName(),
        typingTimeout: null,
    };

    const state = activeConversation;
    const requestOptions = { signal: abortController.signal };

    function isChatVisible() {
        return document.visibilityState === 'visible' && document.hasFocus();
    }

    async function markConversationRead() {
        if (!isChatVisible()) {
            return;
        }

        if (state.readRequest) {
            return state.readRequest;
        }

        state.readRequest = (async () => {
            const response = await fetch('/chat/' + conversationId + '/read', {
                method: 'POST',
                headers: requestHeaders(true),
                ...requestOptions,
            });

            if (!response.ok) {
                throw new Error('Could not update read status.');
            }
        })().catch(error => {
            if (!abortController.signal.aborted) {
                console.error('Read status error:', error);
            }
        }).finally(() => {
            state.readRequest = null;
        });

        return state.readRequest;
    }

    function handleStatusUpdated(event) {
        const status = main.querySelector('#status-' + event.id);

        if (!status) {
            return;
        }

        if (event.read_at) {
            status.dataset.read = '1';
            status.dataset.delivered = '1';
        } else if (event.delivered_at) {
            status.dataset.delivered = '1';
        }

        updateTicks(main);
    }

    async function receiveMessage(event, acknowledge = true) {
        const existingMessage = main.querySelector('#message-' + event.id);

        if (existingMessage) {
            if (Number(event.sender_id) === userId) {
                const status = main.querySelector('#status-' + event.id);

                if (status) {
                    status.dataset.delivered = event.delivered_at ? '1' : '0';
                    status.dataset.read = event.read_at ? '1' : '0';
                    updateTicks(main);
                }
            }

            return;
        }

        if (Number(event.sender_id) === userId) {
            appendOwnMessage(main, event);
            scrollToBottom(main);
            return;
        }

        appendReceivedMessage(main, event);
        scrollToBottom(main);

        if (!acknowledge) {
            return;
        }

        try {
            await acknowledgeDelivery(event.id);

            if (isChatVisible()) {
                await markConversationRead();
            }
        } catch (error) {
            if (!abortController.signal.aborted) {
                console.error('Message delivery error:', error);
            }
        }
    }

    async function synchronizeConversation() {
        try {
            const response = await fetch(
                '/chat/' + conversationId + '/messages',
                {
                    headers: requestHeaders(),
                    ...requestOptions,
                },
            );

            if (!response.ok) {
                throw new Error('Could not synchronize conversation history.');
            }

            const result = await response.json();

            for (const message of result.messages) {
                await receiveMessage(message, false);
            }

            sortMessageHistory(main);
            scrollToBottom(main);

            const undeliveredMessages = result.messages.filter(message => (
                Number(message.sender_id) !== userId && !message.delivered_at
            ));

            await Promise.all(
                undeliveredMessages.map(message => acknowledgeDelivery(message.id)),
            );

            if (isChatVisible()) {
                await markConversationRead();
            }
        } catch (error) {
            if (!abortController.signal.aborted) {
                console.error('Conversation synchronization error:', error);
            }
        }
    }

    channel.listen('.message.sent', event => {
        receiveMessage(event).catch(error => {
            console.error('Message receive error:', error);
        });
    });

    channel.listen('.message.status.updated', handleStatusUpdated);
    channel.error(error => {
        console.error('Conversation channel subscription error:', error);
    });
    channel.subscribed(() => {
        state.subscribed = true;
        synchronizeConversation();
    });

    channel.listenForWhisper('typing', event => {
        clearTimeout(state.remoteTypingTimeout);
        typingIndicator.textContent = event.typing
            ? event.name + ' is typing...'
            : '';

        if (event.typing) {
            state.remoteTypingTimeout = setTimeout(() => {
                typingIndicator.textContent = '';
            }, 2500);
        }
    });

    input.addEventListener('input', () => {
        if (!state.subscribed) {
            return;
        }

        state.isTyping = true;
        channel.whisper('typing', {
            name: state.typingName,
            typing: true,
        });

        clearTimeout(state.typingTimeout);
        state.typingTimeout = setTimeout(() => {
            state.isTyping = false;
            channel.whisper('typing', {
                name: state.typingName,
                typing: false,
            });
        }, 1500);
    }, { signal: abortController.signal });

    form.addEventListener('submit', async event => {
        event.preventDefault();

        const body = input.value.trim();

        if (!body) {
            return;
        }

        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: requestHeaders(true),
                body: JSON.stringify({ body }),
                ...requestOptions,
            });
            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message || 'Message could not be sent.');
            }

            appendOwnMessage(main, result.message);
            updateLastMessage(partnerId, result.message);
            sortUserCardsByActivity();
            input.value = '';
            scrollToBottom(main);
            input.focus();

            if (result.broadcasted === false) {
                console.warn(
                    'Message saved; it will sync to other devices when Reverb reconnects.',
                );
            }
        } catch (error) {
            if (!abortController.signal.aborted) {
                console.error('Send message error:', error);
                window.alert(error.message);
            }
        } finally {
            if (!abortController.signal.aborted) {
                button.disabled = false;
            }
        }
    }, { signal: abortController.signal });

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            markConversationRead();
        }
    }, { signal: abortController.signal });

    window.addEventListener('focus', markConversationRead, {
        signal: abortController.signal,
    });

    updatePartnerStatus(partnerId, main);
    synchronizeConversation();
    scrollToBottom(main);
}

async function navigateTo(url, pushHistory) {
    const target = new URL(url, window.location.href);

    if (target.origin !== window.location.origin) {
        return;
    }

    const requestId = ++navigationSequence;

    try {
        const response = await fetch(target.href, {
            headers: {
                'Accept': 'text/html',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            throw new Error('Could not load the selected conversation.');
        }

        const html = await response.text();
        const nextDocument = new DOMParser().parseFromString(html, 'text/html');
        const nextMain = nextDocument.querySelector('.app-shell > main');

        if (!nextMain) {
            window.location.assign(response.url);
            return;
        }

        if (requestId !== navigationSequence) {
            return;
        }

        const current = activeMain();

        if (!current) {
            window.location.assign(response.url);
            return;
        }

        destroyConversation();
        const replacement = document.importNode(nextMain, true);
        current.replaceWith(replacement);
        document.title = nextDocument.title;

        if (pushHistory) {
            const finalUrl = new URL(response.url);
            history.pushState(
                { yooChat: true },
                '',
                finalUrl.pathname + finalUrl.search + finalUrl.hash,
            );
        }

        initializeConversation(replacement);
    } catch (error) {
        if (requestId === navigationSequence) {
            console.error('Chat navigation error:', error);
            window.alert('Unable to open this conversation. Please try again.');
        }
    }
}

function initializeNavigation() {
    document.addEventListener('click', event => {
        const targetElement = event.target instanceof Element
            ? event.target
            : null;
        const link = targetElement?.closest('a[data-chat-navigation]');

        if (
            !link ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            link.target ||
            link.hasAttribute('download')
        ) {
            return;
        }

        const target = new URL(link.href, window.location.href);

        if (target.origin !== window.location.origin) {
            return;
        }

        event.preventDefault();

        const main = activeMain();
        const linkedUserId = Number(link.dataset.userId || 0);

        if (
            (linkedUserId > 0 &&
                linkedUserId === Number(main?.dataset.partnerId || 0)) ||
            (target.pathname === window.location.pathname &&
                target.search === window.location.search)
        ) {
            return;
        }

        navigateTo(target.href, true);
    });

    window.addEventListener('popstate', () => {
        navigateTo(window.location.href, false);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    if (!document.querySelector('.sidebar') || !window.Echo) {
        return;
    }

    if (window.__yooChatInitialized) {
        return;
    }

    window.__yooChatInitialized = true;

    document.querySelectorAll('.user-card[data-user-id]').forEach(card => {
        const messageId = Number(card.dataset.lastMessageId || 0);

        if (messageId > 0) {
            latestMessageIds.set(Number(card.dataset.userId), messageId);
        }
    });

    initializeSidebar();
    initializeNavigation();
    initializeConversation(activeMain());
});
