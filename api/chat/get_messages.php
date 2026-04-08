<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$token     = trim($_GET['token'] ?? '');
$senderType= trim($_GET['sender_type'] ?? '');
$bookingId = intval($_GET['booking_id'] ?? 0);
$afterId   = intval($_GET['after_id'] ?? 0);

if (!$token || !$senderType || !$bookingId) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'token, sender_type, and booking_id are required.']);
    exit();
}

// Verify sender
$senderId = 0;
if ($senderType === 'driver') {
    $stmt = $pdo->prepare("SELECT id FROM drivers WHERE driver_token = ?");
    $stmt->execute([$token]);
    $senderId = (int)$stmt->fetchColumn();
} else {
    $stmt = $pdo->prepare("SELECT id FROM passengers WHERE auth_token = ?");
    $stmt->execute([$token]);
    $senderId = (int)$stmt->fetchColumn();
}

if (!$senderId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}

try {
    // Fetch messages
    $sql = "SELECT m.id, m.sender_type, m.sender_id, m.message, m.is_read, m.created_at
            FROM messages m
            WHERE m.booking_id = ?";
    $params = [$bookingId];

    if ($afterId > 0) {
        $sql .= " AND m.id > ?";
        $params[] = $afterId;
    }

    $sql .= " ORDER BY m.id ASC LIMIT 100";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Mark messages from the OTHER party as read
    $otherType = ($senderType === 'driver') ? 'passenger' : 'driver';
    $markRead = $pdo->prepare("
        UPDATE messages SET is_read = 1 
        WHERE booking_id = ? AND sender_type = ? AND is_read = 0
    ");
    $markRead->execute([$bookingId, $otherType]);

    // Get unread count for this user (messages FROM the other side that are unread)
    $unreadStmt = $pdo->prepare("
        SELECT COUNT(*) FROM messages 
        WHERE booking_id = ? AND sender_type = ? AND is_read = 0
    ");
    $unreadStmt->execute([$bookingId, $otherType]);
    $unreadCount = (int)$unreadStmt->fetchColumn();

    echo json_encode([
        'success'  => true,
        'messages' => $messages,
        'unread'   => $unreadCount,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
