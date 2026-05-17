<?php
require_once '../config.php';
requireLogin();

$page_title = 'Messages';
$page_scripts = ['messages'];

$conn = getDB();

// Get conversations with more details
$conversations = getRecords("
    SELECT DISTINCT 
        CASE 
            WHEN sender_id = ? THEN receiver_id
            ELSE sender_id
        END as other_user_id,
        MAX(timestamp) as last_message,
        (SELECT content FROM messages m2 
         WHERE (m2.sender_id = ? AND m2.receiver_id = other_user_id) 
            OR (m2.sender_id = other_user_id AND m2.receiver_id = ?)
         ORDER BY timestamp DESC LIMIT 1) as last_message_content,
        (SELECT COUNT(*) FROM messages 
         WHERE receiver_id = ? AND sender_id = other_user_id AND read_status = 0) as unread_count
    FROM messages 
    WHERE sender_id = ? OR receiver_id = ?
    GROUP BY other_user_id
    ORDER BY last_message DESC
", "iiiiii", [
    $_SESSION['user_id'], 
    $_SESSION['user_id'], 
    $_SESSION['user_id'], 
    $_SESSION['user_id'], 
    $_SESSION['user_id'], 
    $_SESSION['user_id']
]);

// Get user details for each conversation
foreach ($conversations as &$conv) {
    $user = getUser($conv['other_user_id']);
    $conv['other_name'] = $user['name'];
    $conv['other_role'] = getRoleName($user['role']);
    $conv['other_avatar'] = $user['profile_pic_url'] ?? '';
    // Generate a unique HSL color for the avatar background
    $hue = (crc32($conv['other_name'] ?? '') % 360);
    $conv['avatar_bg'] = "hsl($hue, 60%, 45%)";
}

$init_user_id = (int)($_GET['user_id'] ?? 0);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
/* ── Premium Messaging Styles ────────────────────────────────────────── */
:root {
    --chat-bg: rgba(248, 249, 250, 0.8);
    --glass-bg: rgba(255, 255, 255, 0.7);
    --glass-border: rgba(255, 255, 255, 0.4);
    --bubble-sent: #2c3e50;
    --bubble-received: #ffffff;
}

.messaging-wrapper {
    height: calc(100vh - 140px);
    display: flex;
    gap: 20px;
    padding: 10px;
}

/* Glassmorphism Container */
.glass-panel {
    background: var(--glass-bg);
    backdrop-filter: blur(15px) saturate(180%);
    -webkit-backdrop-filter: blur(15px) saturate(180%);
    border: 1px solid var(--glass-border);
    border-radius: 24px;
    box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.08);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

/* Left Sidebar: Conversations */
.conv-sidebar {
    width: 350px;
    flex-shrink: 0;
}

.conv-header {
    padding: 24px 20px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
}

.search-wrap {
    position: relative;
    margin-top: 15px;
}

.search-wrap i {
    position: absolute;
    left: 15px;
    top: 50%;
    transform: translateY(-50%);
    color: #999;
}

.conv-search {
    width: 100%;
    padding: 12px 15px 12px 40px;
    border-radius: 14px;
    border: 1px solid rgba(0,0,0,0.1);
    background: rgba(255,255,255,0.5);
    font-size: 0.9rem;
    outline: none;
    transition: all 0.2s;
}

.conv-search:focus {
    background: white;
    border-color: var(--primary-color);
    box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1);
}

.conv-list {
    flex: 1;
    overflow-y: auto;
    padding: 10px;
}

.conv-item {
    display: flex;
    align-items: center;
    padding: 14px 16px;
    border-radius: 18px;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    margin-bottom: 4px;
    border: 1px solid transparent;
}

.conv-item:hover {
    background: rgba(255,255,255,0.6);
}

.conv-item.active {
    background: white;
    border-color: rgba(0,0,0,0.05);
    box-shadow: 0 4px 12px rgba(0,0,0,0.03);
}

.avatar-stack {
    position: relative;
    width: 52px;
    height: 52px;
    flex-shrink: 0;
}

.avatar-circle {
    width: 100%;
    height: 100%;
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    color: white;
    font-size: 1.2rem;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.unread-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: #e74c3c;
    color: white;
    font-size: 0.7rem;
    padding: 2px 6px;
    border-radius: 10px;
    border: 2px solid white;
    font-weight: 800;
}

.conv-info {
    margin-left: 14px;
    flex: 1;
    min-width: 0;
}

.conv-name {
    font-weight: 700;
    font-size: 0.95rem;
    color: #2c3e50;
    margin-bottom: 2px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.conv-last-msg {
    font-size: 0.82rem;
    color: #7f8c8d;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Right Side: Chat Window */
.chat-window {
    flex: 1;
}

.chat-header {
    padding: 16px 24px;
    border-bottom: 1px solid rgba(0,0,0,0.05);
    display: flex;
    align-items: center;
}

.chat-title-info {
    margin-left: 14px;
}

.chat-title-info h6 { margin: 0; font-weight: 700; }
.status-pill { font-size: 0.72rem; color: #2ecc71; font-weight: 600; display: flex; align-items: center; gap: 4px; }
.status-dot { width: 6px; height: 6px; background: #2ecc71; border-radius: 50%; display: inline-block; }

.chat-messages {
    flex: 1;
    overflow-y: auto;
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    background: url('https://www.transparenttextures.com/patterns/cubes.png');
    background-color: rgba(245, 247, 250, 0.4);
}

.msg-row {
    display: flex;
    flex-direction: column;
    max-width: 75%;
}

.msg-row.sent { align-self: flex-end; align-items: flex-end; }
.msg-row.received { align-self: flex-start; align-items: flex-start; }

.bubble {
    padding: 12px 18px;
    border-radius: 20px;
    font-size: 0.92rem;
    line-height: 1.5;
    position: relative;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.sent .bubble {
    background: var(--bubble-sent);
    color: rgba(255,255,255,0.95);
    border-bottom-right-radius: 4px;
}

.received .bubble {
    background: var(--bubble-received);
    color: #34495e;
    border-bottom-left-radius: 4px;
    border: 1px solid rgba(0,0,0,0.03);
}

.msg-meta {
    font-size: 0.7rem;
    color: #95a5a6;
    margin-top: 4px;
    padding: 0 4px;
}

.sent .msg-meta { text-align: right; }

/* Chat Input */
.chat-footer {
    padding: 20px 24px;
    border-top: 1px solid rgba(0,0,0,0.05);
}

.input-box {
    background: white;
    border: 1px solid rgba(0,0,0,0.08);
    border-radius: 18px;
    padding: 8px 12px;
    display: flex;
    align-items: center;
    gap: 12px;
    transition: border-color 0.2s;
}

.input-box:focus-within {
    border-color: var(--primary-color);
}

.input-box textarea {
    flex: 1;
    border: none;
    outline: none;
    resize: none;
    padding: 8px 4px;
    font-size: 0.95rem;
    max-height: 120px;
}

.send-btn {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    background: var(--primary-color);
    color: white;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s;
}

.send-btn:hover { transform: scale(1.05); }
.send-btn:active { transform: scale(0.95); }

/* Empty State */
.empty-chat {
    flex: 1;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #bdc3c7;
    text-align: center;
}

.empty-chat i { font-size: 5rem; margin-bottom: 20px; opacity: 0.3; }

/* Start New Chat UI */
.start-chat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.new-msg-btn {
    width: 38px;
    height: 38px;
    border-radius: 12px;
    background: rgba(52, 152, 219, 0.1);
    color: var(--primary-color);
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.new-msg-btn:hover {
    background: var(--primary-color);
    color: white;
}

.search-results-modal {
    position: absolute;
    top: 130px;
    left: 20px;
    right: 20px;
    background: white;
    border-radius: 18px;
    box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    z-index: 1000;
    max-height: 400px;
    overflow-y: auto;
    display: none;
    border: 1px solid rgba(0,0,0,0.05);
}

.result-item {
    padding: 12px 15px;
    display: flex;
    align-items: center;
    cursor: pointer;
    transition: background 0.2s;
}

.result-item:hover {
    background: #f8f9fa;
}

.result-item + .result-item {
    border-top: 1px solid rgba(0,0,0,0.03);
}

.result-info {
    margin-left: 12px;
}

.result-info strong {
    display: block;
    font-size: 0.9rem;
}

.result-info span {
    font-size: 0.75rem;
    color: #95a5a6;
}
</style>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-3 col-lg-2 px-0">
            <?php include '../includes/sidebar.php'; ?>
        </div>
        
        <div class="col-md-9 col-lg-10">
            <div class="messaging-wrapper">
                
                <!-- Left: Conversation List -->
                <div class="glass-panel conv-sidebar">
                    <div class="conv-header">
                        <div class="start-chat-header">
                            <h4 class="mb-0 fw-bold">Conversations</h4>
                            <button class="new-msg-btn" onclick="toggleSearch()" title="New Message">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="convSearch" class="conv-search" placeholder="Search chats or find people..." autocomplete="off">
                        </div>
                    </div>
                    
                    <div id="userSearchResults" class="search-results-modal">
                        <!-- AJAX results here -->
                    </div>
                    
                    <div class="conv-list" id="conversationList">
                        <?php if (count($conversations) > 0): ?>
                            <?php foreach($conversations as $conv): ?>
                                <div class="conv-item <?php echo $init_user_id == $conv['other_user_id'] ? 'active' : ''; ?>" 
                                     data-user-id="<?php echo $conv['other_user_id']; ?>" 
                                     data-user-name="<?php echo htmlspecialchars($conv['other_name']); ?>"
                                     onclick="loadConversation(<?php echo $conv['other_user_id']; ?>, '<?php echo addslashes($conv['other_name']); ?>', '<?php echo $conv['other_role']; ?>', '<?php echo $conv['avatar_bg']; ?>')">
                                    <div class="avatar-stack">
                                        <div class="avatar-circle" style="background: <?php echo $conv['avatar_bg']; ?>">
                                            <?php echo strtoupper(substr($conv['other_name'] ?? 'U', 0, 1)); ?>
                                        </div>
                                        <?php if ($conv['unread_count'] > 0): ?>
                                            <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="conv-info">
                                        <div class="conv-name">
                                            <span><?php echo htmlspecialchars($conv['other_name']); ?></span>
                                            <span class="small text-muted fw-normal" style="font-size: 0.7rem;"><?php echo date('H:i', strtotime($conv['last_message'])); ?></span>
                                        </div>
                                        <div class="conv-last-msg">
                                            <?php echo htmlspecialchars($conv['last_message_content'] ?? 'No messages'); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-center p-5 text-muted">
                                <i class="fas fa-comment-slash fa-3x mb-3 opacity-20"></i>
                                <p>No chats found</p>
                                <button class="btn btn-outline-primary btn-sm rounded-pill" onclick="toggleSearch()">Find someone to message</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right: Chat Window -->
                <div class="glass-panel chat-window" id="chatWindow">
                    <div class="empty-chat">
                        <i class="fas fa-comments"></i>
                        <h5>Select a conversation</h5>
                        <p class="small">Tap on a message on the left to start chatting</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
let currentUserId = null;
let currentUserName = null;
let currentUserRole = null;
let currentAvatarBg = null;
let pollInterval = null;
let isSearchActive = false;

// Conversation Search & New Chat Search Logic
document.getElementById('convSearch').addEventListener('input', function(e) {
    const term = e.target.value.toLowerCase();
    
    // Filter local conversations
    const items = document.querySelectorAll('.conv-item');
    let localsFound = 0;
    items.forEach(item => {
        const name = item.getAttribute('data-user-name').toLowerCase();
        const visible = name.includes(term);
        item.style.display = visible ? 'flex' : 'none';
        if (visible) localsFound++;
    });

    // If search is active or term is long, search all users
    if (term.length >= 2) {
        searchUsers(term);
    } else {
        hideSearchResults();
    }
});

function toggleSearch() {
    isSearchActive = !isSearchActive;
    const searchInput = document.getElementById('convSearch');
    if (isSearchActive) {
        searchInput.focus();
        searchInput.placeholder = "Type name to find people...";
    } else {
        searchInput.placeholder = "Search chats or find people...";
        hideSearchResults();
    }
}

function searchUsers(query) {
    $.ajax({
        url: '../api/messages_api.php',
        type: 'POST',
        data: { action: 'search_users', query: query },
        success: function(response) {
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if (data.success && data.users.length > 0) {
                renderSearchResults(data.users);
            } else {
                hideSearchResults();
            }
        }
    });
}

function renderSearchResults(users) {
    const resultsModal = document.getElementById('userSearchResults');
    resultsModal.innerHTML = users.map(u => `
        <div class="result-item" onclick="startNewChat(${u.user_id}, '${u.name.replace(/'/g, "\\'")}', '${u.role_name}', '${u.avatar_bg}')">
            <div class="avatar-circle" style="width: 32px; height: 32px; font-size: 0.8rem; background: ${u.avatar_bg}">
                ${u.name.charAt(0).toUpperCase()}
            </div>
            <div class="result-info">
                <strong>${u.name}</strong>
                <span>${u.role_name}</span>
            </div>
        </div>
    `).join('');
    resultsModal.style.display = 'block';
}

function hideSearchResults() {
    document.getElementById('userSearchResults').style.display = 'none';
}

function startNewChat(userId, userName, roleName, avatarBg) {
    hideSearchResults();
    document.getElementById('convSearch').value = '';
    
    // Check if conversation already exists in list
    const existing = document.querySelector(`.conv-item[data-user-id="${userId}"]`);
    if (existing) {
        existing.click();
        return;
    }

    // Otherwise, load it as a new/temporary conversation
    loadConversation(userId, userName, roleName, avatarBg);
}

function loadConversation(userId, userName, userRole, avatarBg) {
    currentUserId = userId;
    currentUserName = userName;
    currentUserRole = userRole;
    currentAvatarBg = avatarBg;
    
    // Highlight active conversation
    document.querySelectorAll('.conv-item').forEach(item => {
        item.classList.toggle('active', item.getAttribute('data-user-id') == userId);
    });

    // Update URL without reloading
    const newurl = window.location.protocol + "//" + window.location.host + window.location.pathname + '?user_id=' + userId;
    window.history.pushState({path:newurl},'',newurl);

    // Render the chat skeleton first
    renderChatSkeleton();
    fetchMessages(userId);
    
    // Setup polling
    if (pollInterval) clearInterval(pollInterval);
    pollInterval = setInterval(() => fetchMessages(userId), 3000);
}

function renderChatSkeleton() {
    const chatWindow = document.getElementById('chatWindow');
    chatWindow.innerHTML = `
        <div class="chat-header">
            <div class="avatar-stack" style="width: 44px; height: 44px;">
                <div class="avatar-circle" style="background: ${currentAvatarBg}; font-size: 1rem;">
                    ${currentUserName.charAt(0).toUpperCase()}
                </div>
            </div>
            <div class="chat-title-info">
                <h6>${currentUserName}</h6>
                <div class="status-pill">
                    <span class="status-dot"></span>
                    ${currentUserRole}
                </div>
            </div>
        </div>
        <div class="chat-messages" id="chatMessages">
            <div class="empty-chat h-100"><div class="spinner-border text-primary"></div></div>
        </div>
        <div class="chat-footer">
            <div class="input-box">
                <textarea id="messageInput" placeholder="Message ${currentUserName}..." rows="1"></textarea>
                <button onclick="sendMessage()" class="send-btn">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    `;

    // Setup input listeners once
    const tx = document.getElementById('messageInput');
    tx.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    tx.addEventListener('keypress', function(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            sendMessage();
        }
    });
}

function fetchMessages(userId) {
    $.ajax({
        url: '../api/messages_api.php',
        type: 'POST',
        data: { action: 'get_messages', user_id: userId },
        success: function(response) {
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if (data.success) {
                renderMessagesOnly(data.messages);
            }
        }
    });
}

let lastMessageCount = 0;

function renderMessagesOnly(messages) {
    const messagesDiv = document.getElementById('chatMessages');
    if (!messagesDiv) return;

    // Only re-render if message count changed or it's empty
    if (messages.length === lastMessageCount && messages.length > 0) return;
    lastMessageCount = messages.length;

    const wasAtBottom = messagesDiv.scrollHeight - messagesDiv.scrollTop <= messagesDiv.clientHeight + 100;
    
    let messagesHtml = messages.length > 0 ? messages.map(msg => {
        const isSent = msg.sender_id == <?php echo $_SESSION['user_id']; ?>;
        const time = new Date(msg.timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        
        return `
            <div class="msg-row ${isSent ? 'sent' : 'received'} animate__animated animate__fadeInUp animate__faster">
                <div class="bubble">
                    ${msg.content}
                </div>
                <div class="msg-meta">${time}</div>
            </div>
        `;
    }).join('') : `
        <div class="empty-chat h-100">
            <i class="fas fa-paper-plane" style="font-size: 3rem;"></i>
            <p>Say hello to ${currentUserName}!</p>
        </div>
    `;

    messagesDiv.innerHTML = messagesHtml;
    
    if (wasAtBottom) {
        messagesDiv.scrollTop = messagesDiv.scrollHeight;
    }

    // Mark as read
    $.ajax({
        url: '../api/messages_api.php',
        type: 'POST',
        data: { action: 'mark_read', user_id: currentUserId }
    });
}

function sendMessage() {
    const input = document.getElementById('messageInput');
    const content = input.value.trim();
    if (!content || !currentUserId) return;
    
    $.ajax({
        url: '../api/messages_api.php',
        type: 'POST',
        data: { action: 'send', receiver_id: currentUserId, content: content },
        success: function(response) {
            const data = typeof response === 'string' ? JSON.parse(response) : response;
            if (data.success) {
                input.value = '';
                input.style.height = 'auto';
                fetchMessages(currentUserId);
            }
        }
    });
}

// Initial Auto-load if user_id in URL
window.onload = function() {
    <?php if ($init_user_id): ?>
        $.ajax({
            url: '../api/messages_api.php',
            type: 'POST',
            data: { action: 'get_user_details', user_id: <?php echo $init_user_id; ?> },
            success: function(response) {
                const data = typeof response === 'string' ? JSON.parse(response) : response;
                if (data.success) {
                    startNewChat(data.user.user_id, data.user.name, data.user.role_name, data.user.avatar_bg);
                }
            }
        });
    <?php endif; ?>
}
</script>
<?php include '../includes/footer.php'; ?>