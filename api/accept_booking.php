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

$input     = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$driver_id = intval($input['driver_id'] ?? 0);
$token     = trim($input['token'] ?? '');
$booking_id = intval($input['booking_id'] ?? 0);

if (!$driver_id || !$token || !$booking_id) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Missing required fields.']);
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
    // Check booking is still pending and unassigned
    $stmt = $pdo->prepare("SELECT id, booking_status, driver_id FROM taxi_bookings WHERE id = ? LIMIT 1");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found.']);
        exit();
    }

    if ($booking['booking_status'] !== 'pending') {
        echo json_encode(['success' => false, 'error' => 'This booking has already been accepted.']);
        exit();
    }

    // Assign driver and update status atomically
    $stmt = $pdo->prepare("
        UPDATE taxi_bookings
        SET driver_id = ?, booking_status = 'accepted', updated_at = NOW()
        WHERE id = ? AND booking_status = 'pending'
    ");
    $stmt->execute([$driver_id, $booking_id]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'error' => 'Booking was grabbed by another driver.']);
        exit();
    }

    // Set driver on-trip
    $pdo->prepare("UPDATE drivers SET status = 'on_trip', last_seen = NOW() WHERE id = ?")
        ->execute([$driver_id]);

    // Fetch full booking details to return
    $stmt = $pdo->prepare("SELECT * FROM taxi_bookings WHERE id = ?");
    $stmt->execute([$booking_id]);
    $full = $stmt->fetch(PDO::FETCH_ASSOC);

    // ─── Push Notification to Passenger ─────────────────────────────────
    try {
        require_once __DIR__ . '/push/send_notification.php';
        // Get driver details
        $drvStmt = $pdo->prepare("SELECT name, vehicle_model, vehicle_plate FROM drivers WHERE id = ?");
        $drvStmt->execute([$driver_id]);
        $drv = $drvStmt->fetch(PDO::FETCH_ASSOC);
        // Get passenger push token
        if (!empty($full['passenger_id'])) {
            $paxStmt = $pdo->prepare("SELECT push_token FROM passengers WHERE id = ? AND push_token IS NOT NULL");
            $paxStmt->execute([$full['passenger_id']]);
            $paxToken = $paxStmt->fetchColumn();
            if ($paxToken) {
                $driverName = $drv['name'] ?? 'Your driver';
                $vehicle    = trim(($drv['vehicle_model'] ?? '') . ' (' . ($drv['vehicle_plate'] ?? '') . ')');
                sendPushNotification(
                    $paxToken,
                    'Driver Assigned!',
                    "$driverName accepted your ride in a $vehicle",
                    ['screen' => 'Confirmation', 'booking_id' => (int)$booking_id]
                );
            }
        }
    } catch (Exception $e) {
        error_log("Push to passenger failed: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'message' => 'Booking accepted successfully.',
        'booking' => $full,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
