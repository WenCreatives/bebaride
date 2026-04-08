<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../config/database.php';
ob_end_clean();

$driver_id = intval($_GET['driver_id'] ?? 0);
$token     = trim($_GET['token'] ?? '');

if (!$driver_id || !$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit();
}

// Verify token
$stmt = $pdo->prepare("SELECT id, vehicle_type, status FROM drivers WHERE id = ? AND driver_token = ? AND is_active = 1");
$stmt->execute([$driver_id, $token]);
$driver = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$driver) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Invalid or expired session.']);
    exit();
}

// Update last_seen
$pdo->prepare("UPDATE drivers SET last_seen = NOW() WHERE id = ?")->execute([$driver_id]);

try {
    // Get pending (unassigned) bookings matching driver's vehicle type
    $vehicle_type = $driver['vehicle_type'];

    $stmt = $pdo->prepare("
        SELECT
            id, pickup_location, dropoff_location,
            pickup_lat, pickup_lng, dropoff_lat, dropoff_lng,
            pickup_date, pickup_time, passengers,
            customer_name, customer_phone,
            distance_km, duration_minutes, total_amount,
            selected_vehicle, payment_method, booking_status,
            created_at
        FROM taxi_bookings
        WHERE booking_status = 'pending'
          AND (driver_id IS NULL OR driver_id = ?)
          AND (selected_vehicle = ? OR ? IS NULL)
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $stmt->execute([$driver_id, $vehicle_type, $vehicle_type]);
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get the active booking for this specific driver (if they have one)
    $stmt2 = $pdo->prepare("
        SELECT id, pickup_location, dropoff_location,
               pickup_lat, pickup_lng, dropoff_lat, dropoff_lng,
               customer_name, customer_phone,
               distance_km, duration_minutes, total_amount,
               payment_method, booking_status, created_at
        FROM taxi_bookings
        WHERE driver_id = ?
          AND booking_status NOT IN ('completed','cancelled','pending')
        ORDER BY updated_at DESC
        LIMIT 1
    ");
    $stmt2->execute([$driver_id]);
    $active = $stmt2->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'        => true,
        'driver_status'  => $driver['status'],
        'pending'        => $pending,
        'active_booking' => $active ?: null,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
