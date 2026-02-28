<?php
require_once '../config/database.php';
requireAuth();

$user = Auth::getCurrentUser();
$db = Database::getInstance();

// Get user's project
$project = $db->fetch("
    SELECT p.* 
    FROM projects p
    JOIN project_agents pa ON p.id = pa.project_id
    WHERE pa.agent_id = :agent_id
    LIMIT 1
", [':agent_id' => $user['id']]);

if (!$project) {
    die("Bạn chưa được gán vào dự án nào. Vui lòng liên hệ admin.");
}

// Get agent status
$agent_status = $db->fetch("
    SELECT status, current_chat_count 
    FROM project_agents 
    WHERE agent_id = :agent_id AND project_id = :project_id
", [
    ':agent_id' => $user['id'],
    ':project_id' => $project['id']
]);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Agent Console - Live Chat SaaS</title>
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script src="https://cdn.socket.io/4.5.4/socket.io.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        "primary": "#137fec",
                        "background-light": "#f6f7f8"
                    },
                    fontFamily: {
                        "display": ["Manrope", "sans-serif"]
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Manrope', sans-serif; }
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
            vertical-align: middle;
        }
        .chat-container { height: calc(100vh - 64px); }
    </style>
</head>
<body class="bg-background-light">
<!-- Header -->
<header class="flex h-16 items-center justify-between border-b border-[#e5e7eb] bg-white px-6">
    <div class="flex items-center gap-8">
        <div class="flex items-center gap-3">
            <div class="text-primary">
                <svg class="size-8" fill="none" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                    <path clip-rule="evenodd" d="M24 0.757355L47.2426 24L24 47.2426L0.757355 24L24 0.757355ZM21 35.7574V12.2426L9.24264 24L21 35.7574Z" fill="currentColor" fill-rule="evenodd"></path>
                </svg>
            </div>
            <h2 class="text-lg font-bold">Agent Console</h2>
        </div>
        <nav class="hidden md:flex items-center gap-6">
            <a class="text-sm font-semibold text-primary" href="dashboard.php">Hội thoại</a>
            <a class="text-sm font-medium text-[#617589]" href="canned-responses.php">Mẫu trả lời</a>
            <a class="text-sm font-medium text-[#617589]" href="settings.php">Cài đặt</a>
        </nav>
    </div>
    <div class="flex items-center gap-4">
        <div class="flex items-center gap-3 rounded-full bg-primary/10 px-4 py-1.5 border border-primary/20">
            <span class="relative flex h-2.5 w-2.5">
                <?php if ($agent_status['status'] === 'online'): ?>
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-green-500"></span>
                <?php else: ?>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-gray-400"></span>
                <?php endif; ?>
            </span>
            <span class="text-sm font-bold text-primary">
                <?php echo $agent_status['status'] === 'online' ? 'Đang trực tuyến' : 'Ngoại tuyến'; ?>
            </span>
            <button onclick="toggleStatus()" class="bg-primary text-white text-[10px] px-2 py-0.5 rounded uppercase font-bold">
                <?php echo $agent_status['status'] === 'online' ? 'Tắt' : 'Bật'; ?>
            </button>
        </div>
        <div class="flex items-center gap-2">
            <button class="flex items-center justify-center rounded-lg h-10 w-10 bg-[#f0f2f4]">
                <span class="material-symbols-outlined">notifications</span>
            </button>
            <img src="<?php echo getAvatarUrl($user['avatar_url'] ?? null); ?>" class="h-10 w-10 rounded-full border-2 border-white shadow-sm" alt="Avatar"/>
        </div>
    </div>
</header>

<main class="flex chat-container overflow-hidden">
    <!-- Conversation List -->
    <aside class="w-[320px] flex flex-col border-r border-[#e5e7eb] bg-white">
        <div class="p-4 space-y-4">
            <div class="flex items-center justify-between">
                <h1 class="text-lg font-bold">Hội thoại</h1>
                <span class="bg-primary text-white text-xs px-2 py-1 rounded-full" id="unread-count">0</span>
            </div>
            <div class="relative">
                <span class="material-symbols-outlined absolute left-3 top-2.5 text-[#617589]">search</span>
                <input id="search-input" class="w-full h-10 pl-10 pr-4 bg-[#f0f2f4] border-none rounded-lg text-sm focus:ring-2 focus:ring-primary" placeholder="Tìm kiếm..." type="text"/>
            </div>
            <div class="flex gap-2">
                <button onclick="filterStatus('open')" class="flex-1 py-2 text-xs font-bold rounded-lg bg-primary text-white" id="btn-open">Đang xử lý</button>
                <button onclick="filterStatus('pending')" class="flex-1 py-2 text-xs font-bold rounded-lg bg-[#f0f2f4] text-[#617589]" id="btn-pending">Đang chờ</button>
            </div>
        </div>
        <div class="flex-1 overflow-y-auto" id="conversation-list">
            <div class="p-4 text-center text-[#617589]">
                <p>Đang tải...</p>
            </div>
        </div>
    </aside>

    <!-- Chat Area -->
    <div class="flex-1 flex flex-col" id="chat-area">
        <div class="flex-1 flex items-center justify-center text-[#617589]">
            <div class="text-center">
                <span class="material-symbols-outlined text-6xl mb-4 opacity-50">chat_bubble</span>
                <p class="text-lg">Chọn một hội thoại để bắt đầu</p>
            </div>
        </div>
    </div>
</main>

<script>
const PROJECT_ID = '<?php echo $project['id']; ?>';
const AGENT_ID = '<?php echo $user['id']; ?>';
const SOCKET_URL = 'http://localhost:8000';

let currentStatus = '<?php echo $agent_status['status']; ?>';
let currentConversationId = null;
let conversations = [];
let socket = null;

// Initialize Socket.IO
function initSocket() {
    socket = io(SOCKET_URL);
    
    socket.on('connect', () => {
        console.log('Connected to Socket.IO');
        socket.emit('join_room', { room: `agent_${AGENT_ID}` });
    });
    
    socket.on('new_message', (data) => {
        console.log('New message received:', data);
        if (data.conversation_id === currentConversationId) {
            appendMessage(data);
        }
        loadConversations();
    });
}

// Load conversations
async function loadConversations(status = 'open') {
    try {
        const url = `/api/conversations.php?project_id=${PROJECT_ID}&status=${status}`;
        const response = await fetch(url);
        const result = await response.json();
        
        if (result.success) {
            conversations = result.data;
            renderConversationList();
            updateUnreadCount();
        }
    } catch (error) {
        console.error('Error loading conversations:', error);
    }
}

// Render conversation list
function renderConversationList() {
    const listEl = document.getElementById('conversation-list');
    if (conversations.length === 0) {
        listEl.innerHTML = '<div class="p-4 text-center text-[#617589]"><p>Chưa có hội thoại nào</p></div>';
        return;
    }
    
    listEl.innerHTML = conversations.map(conv => `
        <div class="flex items-center gap-3 px-4 py-3 cursor-pointer hover:bg-[#f8fafc] ${conv.id === currentConversationId ? 'bg-primary/5 border-l-4 border-primary' : ''}"
             onclick="selectConversation('${conv.id}')">
            <div class="relative shrink-0">
                <div class="h-12 w-12 rounded-full bg-gray-300 flex items-center justify-center">
                    <span class="text-sm font-bold">${(conv.visitor.name || 'Guest').substring(0, 2).toUpperCase()}</span>
                </div>
                ${conv.is_unread_by_agent ? '<div class="absolute bottom-0 right-0 h-3 w-3 bg-green-500 border-2 border-white rounded-full"></div>' : ''}
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between">
                    <h4 class="font-bold text-sm truncate">${conv.visitor.name || 'Khách'}</h4>
                    <span class="text-[10px] text-[#617589]">${formatTime(conv.last_message.created_at)}</span>
                </div>
                <p class="text-xs text-[#617589] truncate">${conv.last_message.content || 'Chưa có tin nhắn'}</p>
            </div>
        </div>
    `).join('');
}

// Select conversation
async function selectConversation(convId) {
    currentConversationId = convId;
    renderConversationList();
    
    const conv = conversations.find(c => c.id === convId);
    if (!conv) return;
    
    // Load messages
    try {
        const response = await fetch(`/api/messages.php?conversation_id=${convId}`);
        const result = await response.json();
        
        if (result.success) {
            renderChatArea(conv, result.data);
        }
    } catch (error) {
        console.error('Error loading messages:', error);
    }
}

// Render chat area
function renderChatArea(conv, messages) {
    const chatArea = document.getElementById('chat-area');
    chatArea.innerHTML = `
        <!-- Chat Header -->
        <div class="p-4 border-b border-[#e5e7eb] bg-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="h-10 w-10 rounded-full bg-gray-300 flex items-center justify-center">
                    <span class="font-bold">${(conv.visitor.name || 'G').substring(0, 2).toUpperCase()}</span>
                </div>
                <div>
                    <h3 class="font-bold">${conv.visitor.name || 'Khách'}</h3>
                    <p class="text-xs text-[#617589]">${conv.visitor.email || 'Không có email'}</p>
                </div>
            </div>
            <button onclick="closeConversation('${conv.id}')" class="px-4 py-2 bg-red-500 text-white rounded-lg text-sm font-bold">
                Kết thúc
            </button>
        </div>
        
        <!-- Messages -->
        <div class="flex-1 overflow-y-auto p-4 space-y-4 bg-[#f8fafc]" id="messages-container">
            ${messages.map(msg => renderMessage(msg)).join('')}
        </div>
        
        <!-- Input -->
        <div class="p-4 bg-white border-t border-[#e5e7eb]">
            <form onsubmit="sendMessage(event)" class="flex gap-2">
                <input id="message-input" class="flex-1 px-4 py-3 bg-[#f0f2f4] border-none rounded-lg focus:ring-2 focus:ring-primary" placeholder="Nhập tin nhắn..." required/>
                <button type="submit" class="px-6 py-3 bg-primary text-white rounded-lg font-bold">Gửi</button>
            </form>
        </div>
    `;
    
    // Scroll to bottom
    setTimeout(() => {
        const container = document.getElementById('messages-container');
        if (container) container.scrollTop = container.scrollHeight;
    }, 100);
}

// Render single message
function renderMessage(msg) {
    const isAgent = !msg.is_from_visitor;
    return `
        <div class="flex ${isAgent ? 'justify-end' : 'justify-start'}">
            <div class="max-w-[70%] ${isAgent ? 'bg-primary text-white' : 'bg-white'} rounded-lg px-4 py-2 shadow-sm">
                <p class="text-sm">${escapeHtml(msg.content)}</p>
                <span class="text-[10px] opacity-70">${formatTime(msg.created_at)}</span>
            </div>
        </div>
    `;
}

// Send message
async function sendMessage(event) {
    event.preventDefault();
    const input = document.getElementById('message-input');
    const content = input.value.trim();
    
    if (!content || !currentConversationId) return;
    
    // Emit via Socket.IO
    socket.emit('send_message', {
        conversation_id: currentConversationId,
        content: content,
        is_from_visitor: false,
        sender_id: AGENT_ID
    });
    
    input.value = '';
}

// Append new message
function appendMessage(data) {
    const container = document.getElementById('messages-container');
    if (!container) return;
    
    container.innerHTML += renderMessage({
        content: data.content,
        is_from_visitor: data.is_from_visitor,
        created_at: data.created_at
    });
    
    container.scrollTop = container.scrollHeight;
}

// Toggle agent status
async function toggleStatus() {
    const newStatus = currentStatus === 'online' ? 'offline' : 'online';
    
    if (socket) {
        socket.emit('agent_status_change', {
            agent_id: AGENT_ID,
            project_id: PROJECT_ID,
            status: newStatus
        });
    }
    
    currentStatus = newStatus;
    location.reload();
}

// Filter by status
function filterStatus(status) {
    document.getElementById('btn-open').className = 'flex-1 py-2 text-xs font-bold rounded-lg ' + (status === 'open' ? 'bg-primary text-white' : 'bg-[#f0f2f4] text-[#617589]');
    document.getElementById('btn-pending').className = 'flex-1 py-2 text-xs font-bold rounded-lg ' + (status === 'pending' ? 'bg-primary text-white' : 'bg-[#f0f2f4] text-[#617589]');
    loadConversations(status);
}

// Close conversation
async function closeConversation(convId) {
    if (!confirm('Bạn muốn kết thúc hội thoại này?')) return;
    
    // Call API to close
    // Then reload
    loadConversations();
    currentConversationId = null;
    document.getElementById('chat-area').innerHTML = `
        <div class="flex-1 flex items-center justify-center text-[#617589]">
            <div class="text-center">
                <span class="material-symbols-outlined text-6xl mb-4 opacity-50">chat_bubble</span>
                <p class="text-lg">Chọn một hội thoại để bắt đầu</p>
            </div>
        </div>
    `;
}

// Update unread count
function updateUnreadCount() {
    const count = conversations.filter(c => c.is_unread_by_agent).length;
    document.getElementById('unread-count').textContent = count;
}

// Utility functions
function formatTime(timestamp) {
    if (!timestamp) return '';
    const date = new Date(timestamp);
    const now = new Date();
    const diff = (now - date) / 1000;
    
    if (diff < 60) return 'Vừa xong';
    if (diff < 3600) return Math.floor(diff / 60) + ' phút';
    if (diff < 86400) return Math.floor(diff / 3600) + ' giờ';
    return Math.floor(diff / 86400) + ' ngày';
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    initSocket();
    loadConversations();
    
    // Auto refresh every 30s
    setInterval(() => loadConversations(), 30000);
});
</script>
</body>
</html>
