<?php
/**
 * API Endpoint - Get Conversations
 * Lấy danh sách conversations với filters
 */
require_once '../config/database.php';

header('Content-Type: application/json');
requireAuth();

$db = Database::getInstance();
$user = Auth::getCurrentUser();

// Get query parameters
$project_id = $_GET['project_id'] ?? null;
$status = $_GET['status'] ?? null;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$page_size = isset($_GET['page_size']) ? (int)$_GET['page_size'] : 20;
$search = $_GET['search'] ?? null;

// Build query
$where = ["1=1"];
$params = [];

if ($project_id) {
    $where[] = "c.project_id = :project_id";
    $params[':project_id'] = $project_id;
}

if ($status) {
    $where[] = "c.status = :status";
    $params[':status'] = $status;
}

// For agents, only show their conversations
if ($user['role'] === 'agent') {
    $where[] = "c.agent_id = :agent_id";
    $params[':agent_id'] = $user['id'];
}

if ($search) {
    $where[] = "(v.name ILIKE :search OR v.email ILIKE :search OR c.subject ILIKE :search)";
    $params[':search'] = "%$search%";
}

$where_clause = implode(' AND ', $where);

// Count total
$count_sql = "
    SELECT COUNT(DISTINCT c.id) as total
    FROM conversations c
    LEFT JOIN visitors v ON c.visitor_id = v.id
    WHERE $where_clause
";

$total_result = $db->fetch($count_sql, $params);
$total = $total_result['total'] ?? 0;

// Get conversations with details
$offset = ($page - 1) * $page_size;
$params[':limit'] = $page_size;
$params[':offset'] = $offset;

$sql = "
    SELECT 
        c.id,
        c.project_id,
        c.visitor_id,
        c.agent_id,
        c.status,
        c.subject,
        c.priority,
        c.is_unread_by_agent,
        c.message_count,
        c.rating,
        c.started_at,
        c.created_at,
        c.updated_at,
        v.name as visitor_name,
        v.email as visitor_email,
        v.phone as visitor_phone,
        v.country as visitor_country,
        v.city as visitor_city,
        u.full_name as agent_name,
        u.email as agent_email,
        u.avatar_url as agent_avatar,
        (
            SELECT content
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.created_at DESC
            LIMIT 1
        ) as last_message_content,
        (
            SELECT created_at
            FROM messages m
            WHERE m.conversation_id = c.id
            ORDER BY m.created_at DESC
            LIMIT 1
        ) as last_message_time
    FROM conversations c
    LEFT JOIN visitors v ON c.visitor_id = v.id
    LEFT JOIN users u ON c.agent_id = u.id
    WHERE $where_clause
    ORDER BY c.updated_at DESC
    LIMIT :limit OFFSET :offset
";

$conversations = $db->fetchAll($sql, $params);

// Format response
$data = [];
foreach ($conversations as $conv) {
    $data[] = [
        'id' => $conv['id'],
        'project_id' => $conv['project_id'],
        'status' => $conv['status'],
        'subject' => $conv['subject'],
        'priority' => (int)$conv['priority'],
        'is_unread_by_agent' => (bool)$conv['is_unread_by_agent'],
        'message_count' => (int)$conv['message_count'],
        'rating' => $conv['rating'] ? (int)$conv['rating'] : null,
        'started_at' => $conv['started_at'],
        'updated_at' => $conv['updated_at'],
        'visitor' => [
            'id' => $conv['visitor_id'],
            'name' => $conv['visitor_name'],
            'email' => $conv['visitor_email'],
            'phone' => $conv['visitor_phone'],
            'country' => $conv['visitor_country'],
            'city' => $conv['visitor_city']
        ],
        'agent' => $conv['agent_id'] ? [
            'id' => $conv['agent_id'],
            'name' => $conv['agent_name'],
            'email' => $conv['agent_email'],
            'avatar_url' => $conv['agent_avatar']
        ] : null,
        'last_message' => [
            'content' => $conv['last_message_content'],
            'created_at' => $conv['last_message_time']
        ]
    ];
}

echo json_encode([
    'success' => true,
    'total' => (int)$total,
    'page' => $page,
    'page_size' => $page_size,
    'data' => $data
]);
