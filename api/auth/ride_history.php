<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$token = trim($_GET['token'] ?? '');

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit();
}

// Verify token
$stmt = $pdo->prepare("SELECT id, name, phone, email, total_rides FROM passengers WHERE auth_token = ? AND is_active = 1");
$stmt->execute([$token]);
$passenger = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$passenger) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Session expired. Please log in again.']);
    exit();
}

// Fetch ride history
$stmt = $pdo->prepare("
    SELECT
        id,
        CONCAT('BB', LPAD(id, 4, '0')) AS booking_ref,
        pickup_location,
        dropoff_location,
        pickup_date,
        pickup_time,
        total_amount,
        distance_km,
        duration_minutes,
        payment_method,
        booking_status,
        selected_vehicle,
        created_at
    FROM taxi_bookings
    WHERE passenger_id = ?
    ORDER BY created_at DESC
    LIMIT 50
");
$stmt->execute([$passenger['id']]);
$rides = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success'   => true,
    'passenger' => $passenger,
    'rides'     => $rides,
    'total'     => count($rides),
]);
