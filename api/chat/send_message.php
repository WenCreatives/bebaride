<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false]); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$input     = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token     = trim($input['token'] ?? '');
$senderType= trim($input['sender_type'] ?? '');
$bookingId = intval($input['booking_id'] ?? 0);
$message   = trim($input['message'] ?? '');

if (!$token || !$senderType || !$bookingId || !$message) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'token, sender_type, booking_id, and message are required.']);
    exit();
}

if (!in_array($senderType, ['passenger', 'driver'])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'sender_type must be passenger or driver.']);
    exit();
}

// Verify the sender
$senderId = 0;
if ($senderType === 'driver') {
    $stmt = $pdo->prepare("SELECT id FROM drivers WHERE driver_token = ? AND is_active = 1");
    $stmt->execute([$token]);
    $senderId = (int)$stmt->fetchColumn();
} else {
    $stmt = $pdo->prepare("SELECT id FROM passengers WHERE auth_token = ? AND is_active = 1");
    $stmt->execute([$token]);
    $senderId = (int)$stmt->fetchColumn();
}

if (!$senderId) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}

// Verify booking exists and sender is part of it
$stmt = $pdo->prepare("SELECT id, driver_id, passenger_id, booking_status FROM taxi_bookings WHERE id = ?");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Booking not found.']);
    exit();
}

// Only allow chat on active rides
$chatAllowed = ['accepted','driver_arriving','driver_arrived','ride_started'];
if (!in_array($booking['booking_status'], $chatAllowed)) {
    echo json_encode(['success' => false, 'error' => 'Chat is only available during an active ride.']);
    exit();
}

try {
    $stmt = $pdo->prepare("INSERT INTO messages (booking_id, sender_type, sender_id, message) VALUES (?, ?, ?, ?)");
    $stmt->execute([$bookingId, $senderType, $senderId, $message]);

    $msgId = $pdo->lastInsertId();

    // Send push notification to the other party
    try {
        require_once __DIR__ . '/../push/send_notification.php';
        
        if ($senderType === 'driver') {
            // Notify passenger
            $paxStmt = $pdo->prepare("SELECT push_token FROM passengers WHERE id = ?");
            $paxStmt->execute([$booking['passenger_id']]);
            $pushToken = $paxStmt->fetchColumn();
            $senderStmt = $pdo->prepare("SELECT name FROM drivers WHERE id = ?");
            $senderStmt->execute([$senderId]);
            $senderName = $senderStmt->fetchColumn();
            if ($pushToken) {
                sendPushNotification($pushToken, "💬 $senderName", $message, [
                    'screen' => 'Chat', 'booking_id' => $bookingId,
                ]);
            }
        } else {
            // Notify driver
            $drvStmt = $pdo->prepare("SELECT push_token FROM drivers WHERE id = ?");
            $drvStmt->execute([$booking['driver_id']]);
            $pushToken = $drvStmt->fetchColumn();
            $senderStmt = $pdo->prepare("SELECT name FROM passengers WHERE id = ?");
            $senderStmt->execute([$senderId]);
            $senderName = $senderStmt->fetchColumn();
            if ($pushToken) {
                sendPushNotification($pushToken, "💬 $senderName", $message, [
                    'screen' => 'Chat', 'booking_id' => $bookingId,
                ]);
            }
        }
    } catch (Exception $e) {
        error_log("Chat push error: " . $e->getMessage());
    }

    echo json_encode([
        'success'    => true,
        'message_id' => (int)$msgId,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
