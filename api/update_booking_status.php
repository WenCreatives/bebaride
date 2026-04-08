<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false]); exit(); }

ob_start();
require_once __DIR__ . '/../config/database.php';
ob_end_clean();

$input      = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$driver_id  = intval($input['driver_id'] ?? 0);
$token      = trim($input['token'] ?? '');
$booking_id = intval($input['booking_id'] ?? 0);
$new_status = trim($input['status'] ?? '');
$lat        = isset($input['lat']) ? (float)$input['lat'] : null;
$lng        = isset($input['lng']) ? (float)$input['lng'] : null;

$allowed_statuses = ['driver_arriving', 'driver_arrived', 'ride_started', 'completed', 'cancelled'];

if (!$driver_id || !$token || !$booking_id || !in_array($new_status, $allowed_statuses)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Invalid parameters.']);
    exit();
}

// Verify token
$stmt = $pdo->prepare("SELECT id FROM drivers WHERE id = ? AND driver_token = ? AND is_active = 1");
$stmt->execute([$driver_id, $token]);
if (!$stmt->fetch()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}

try {
    // Verify booking belongs to this driver
    $stmt = $pdo->prepare("SELECT id, booking_status FROM taxi_bookings WHERE id = ? AND driver_id = ?");
    $stmt->execute([$booking_id, $driver_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found or not assigned to you.']);
        exit();
    }

    // Update booking status
    $stmt = $pdo->prepare("
        UPDATE taxi_bookings
        SET booking_status = ?, updated_at = NOW()
        WHERE id = ?
    ");
    $stmt->execute([$new_status, $booking_id]);

    // Update driver location + status
    if ($new_status === 'completed' || $new_status === 'cancelled') {
        $pdo->prepare("UPDATE drivers SET status = 'online', current_lat = ?, current_lng = ?, last_seen = NOW() WHERE id = ?")
            ->execute([$lat, $lng, $driver_id]);
    } else {
        $pdo->prepare("UPDATE drivers SET current_lat = ?, current_lng = ?, last_seen = NOW() WHERE id = ?")
            ->execute([$lat, $lng, $driver_id]);
    }

    echo json_encode([
        'success'    => true,
        'message'    => 'Status updated to: ' . $new_status,
        'booking_id' => $booking_id,
        'status'     => $new_status,
    ]);

    // ─── Push Notification to Passenger ─────────────────────────────────
    try {
        require_once __DIR__ . '/push/send_notification.php';
        // Get booking + passenger token
        $bkStmt = $pdo->prepare("SELECT b.passenger_id, b.total_amount, d.name AS driver_name, d.vehicle_model, d.vehicle_plate FROM taxi_bookings b LEFT JOIN drivers d ON d.id = b.driver_id WHERE b.id = ?");
        $bkStmt->execute([$booking_id]);
        $bk = $bkStmt->fetch(PDO::FETCH_ASSOC);
        if ($bk && !empty($bk['passenger_id'])) {
            $paxStmt = $pdo->prepare("SELECT push_token FROM passengers WHERE id = ? AND push_token IS NOT NULL");
            $paxStmt->execute([$bk['passenger_id']]);
            $paxToken = $paxStmt->fetchColumn();
            if ($paxToken) {
                $vehicle = trim(($bk['vehicle_model'] ?? '') . ' (' . ($bk['vehicle_plate'] ?? '') . ')');
                $pushTitle = '';
                $pushBody  = '';
                $pushData  = ['screen' => 'Confirmation', 'booking_id' => (int)$booking_id];
                if ($new_status === 'driver_arrived') {
                    $pushTitle = 'Your Driver Has Arrived!';
                    $pushBody  = ($bk['driver_name'] ?? 'Your driver') . " is here in a $vehicle. Head to your pickup point.";
                } elseif ($new_status === 'completed') {
                    $amt = number_format((int)($bk['total_amount'] ?? 0));
                    $pushTitle = 'Trip Complete!';
                    $pushBody  = "Your ride is done — KES $amt. Thanks for riding with Bebaride!";
                }
                if ($pushTitle) {
                    sendPushNotification($paxToken, $pushTitle, $pushBody, $pushData);
                }
            }
        }
    } catch (Exception $e) {
        error_log("Push on status update failed: " . $e->getMessage());
    }

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
