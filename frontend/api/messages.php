<?php
/**
 * API Endpoint - Get Messages
 * Lấy tin nhắn của một conversation
 */
require_once '../config/database.php';

header('Content-Type: application/json');
requireAuth();

$db = Database::getInstance();
$user = Auth::getCurrentUser();

$conversation_id = $_GET['conversation_id'] ?? null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

if (!$conversation_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'conversation_id is required']);
    exit;
}

// Check access permission
$conv_check = $db->fetch(
    "SELECT agent_id, project_id FROM conversations WHERE id = :id",
    [':id' => $conversation_id]
);

if (!$conv_check) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'Conversation not found']);
    exit;
}

// For agents, check if they own this conversation
if ($user['role'] === 'agent' && $conv_check['agent_id'] !== $user['id']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

// Get messages
$sql = "
    SELECT 
        m.id,
        m.conversation_id,
        m.sender_id,
        m.visitor_id,
        m.content,
        m.is_from_visitor,
        m.message_type,
        m.file_url,
        m.file_name,
        m.file_size,
        m.is_read,
        m.created_at,
        u.full_name as sender_name,
        u.avatar_url as sender_avatar,
        v.name as visitor_name
    FROM messages m
    LEFT JOIN users u ON m.sender_id = u.id
    LEFT JOIN visitors v ON m.visitor_id = v.id
    WHERE m.conversation_id = :conversation_id
    ORDER BY m.created_at ASC
    LIMIT :limit OFFSET :offset
";

$messages = $db->fetchAll($sql, [
    ':conversation_id' => $conversation_id,
    ':limit' => $limit,
    ':offset' => $offset
]);

// Format response
$data = [];
foreach ($messages as $msg) {
    $data[] = [
        'id' => $msg['id'],
        'conversation_id' => $msg['conversation_id'],
        'content' => $msg['content'],
        'is_from_visitor' => (bool)$msg['is_from_visitor'],
        'message_type' => $msg['message_type'],
        'file_url' => $msg['file_url'],
        'file_name' => $msg['file_name'],
        'file_size' => $msg['file_size'] ? (int)$msg['file_size'] : null,
        'is_read' => (bool)$msg['is_read'],
        'created_at' => $msg['created_at'],
        'sender' => $msg['is_from_visitor'] ? [
            'name' => $msg['visitor_name'],
            'type' => 'visitor'
        ] : [
            'name' => $msg['sender_name'],
            'avatar_url' => $msg['sender_avatar'],
            'type' => 'agent'
        ]
    ];
}

// Mark messages as read by agent
if ($user['role'] === 'agent') {
    $db->query(
        "UPDATE messages SET is_read = true WHERE conversation_id = :id AND is_from_visitor = true",
        [':id' => $conversation_id]
    );
    
    $db->query(
        "UPDATE conversations SET is_unread_by_agent = false WHERE id = :id",
        [':id' => $conversation_id]
    );
}

echo json_encode([
    'success' => true,
    'data' => $data
]);
