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
$period    = in_array($_GET['period'] ?? '', ['today','week','month']) ? $_GET['period'] : 'today';

if (!$driver_id || !$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM drivers WHERE id = ? AND driver_token = ? AND is_active = 1");
$stmt->execute([$driver_id, $token]);
if (!$stmt->fetch()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized.']);
    exit();
}

try {
    $date_filter = match($period) {
        'week'  => 'DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)',
        'month' => 'DATE(created_at) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)',
        default => 'DATE(created_at) = CURDATE()',
    };

    // Summary totals
    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) as total_trips,
            COALESCE(SUM(total_amount), 0) as total_earnings,
            COALESCE(AVG(total_amount), 0) as avg_fare,
            COALESCE(SUM(distance_km), 0) as total_km
        FROM taxi_bookings
        WHERE driver_id = ?
          AND booking_status = 'completed'
          AND $date_filter
    ");
    $stmt->execute([$driver_id]);
    $summary = $stmt->fetch(PDO::FETCH_ASSOC);

    // Today's quick stats always (for the home screen)
    $stmt2 = $pdo->prepare("
        SELECT COUNT(*) as today_trips, COALESCE(SUM(total_amount), 0) as today_earnings
        FROM taxi_bookings
        WHERE driver_id = ? AND booking_status = 'completed' AND DATE(created_at) = CURDATE()
    ");
    $stmt2->execute([$driver_id]);
    $today = $stmt2->fetch(PDO::FETCH_ASSOC);

    // Recent trips list
    $stmt3 = $pdo->prepare("
        SELECT id, pickup_location, dropoff_location,
               total_amount, distance_km, duration_minutes,
               payment_method, booking_status, created_at
        FROM taxi_bookings
        WHERE driver_id = ?
          AND booking_status = 'completed'
        ORDER BY created_at DESC
        LIMIT 30
    ");
    $stmt3->execute([$driver_id]);
    $trips = $stmt3->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'         => true,
        'period'          => $period,
        'summary'         => [
            'total_trips'     => (int)$summary['total_trips'],
            'total_earnings'  => (float)$summary['total_earnings'],
            'avg_fare'        => round((float)$summary['avg_fare']),
            'total_km'        => round((float)$summary['total_km'], 1),
        ],
        'today'           => [
            'trips'    => (int)$today['today_trips'],
            'earnings' => (float)$today['today_earnings'],
        ],
        'trips'           => $trips,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
