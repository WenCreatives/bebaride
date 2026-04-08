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

$input      = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token      = trim($input['token'] ?? '');
$bookingId  = intval($input['booking_id'] ?? 0);
$rating     = intval($input['rating'] ?? 0);
$comment    = trim($input['comment'] ?? '');

if (!$token || !$bookingId || $rating < 1 || $rating > 5) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'token, booking_id, and rating (1-5) are required.']);
    exit();
}

// Verify passenger
$stmt = $pdo->prepare("SELECT id FROM passengers WHERE auth_token = ? AND is_active = 1");
$stmt->execute([$token]);
$passenger = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$passenger) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}

// Verify booking belongs to this passenger and is completed
$stmt = $pdo->prepare("SELECT id, driver_id, booking_status, passenger_id FROM taxi_bookings WHERE id = ?");
$stmt->execute([$bookingId]);
$booking = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$booking || (int)$booking['passenger_id'] !== (int)$passenger['id']) {
    echo json_encode(['success' => false, 'error' => 'Booking not found or does not belong to you.']);
    exit();
}

if ($booking['booking_status'] !== 'completed') {
    echo json_encode(['success' => false, 'error' => 'You can only rate completed rides.']);
    exit();
}

if (!$booking['driver_id']) {
    echo json_encode(['success' => false, 'error' => 'No driver assigned to this ride.']);
    exit();
}

try {
    // Check if already rated
    $check = $pdo->prepare("SELECT id FROM ratings WHERE booking_id = ?");
    $check->execute([$bookingId]);
    if ($check->fetch()) {
        echo json_encode(['success' => false, 'error' => 'You have already rated this ride.']);
        exit();
    }

    // Insert rating
    $stmt = $pdo->prepare("INSERT INTO ratings (booking_id, passenger_id, driver_id, rating, comment) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$bookingId, $passenger['id'], $booking['driver_id'], $rating, $comment ?: null]);

    // Recalculate driver's average rating
    $avgStmt = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM ratings WHERE driver_id = ?");
    $avgStmt->execute([$booking['driver_id']]);
    $stats = $avgStmt->fetch(PDO::FETCH_ASSOC);

    $pdo->prepare("UPDATE drivers SET average_rating = ?, total_ratings = ? WHERE id = ?")
        ->execute([round($stats['avg_rating'], 2), (int)$stats['total'], $booking['driver_id']]);

    echo json_encode([
        'success'        => true,
        'message'        => 'Thank you for your rating!',
        'driver_avg'     => round($stats['avg_rating'], 2),
        'driver_total'   => (int)$stats['total'],
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
