<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$status = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');
$limit  = min(100, max(10, intval($_GET['limit'] ?? 50)));
$offset = max(0, intval($_GET['offset'] ?? 0));

$sql = "SELECT b.*, 
        d.name AS driver_name, d.phone AS driver_phone, d.vehicle_model, d.vehicle_plate,
        p.name AS passenger_name, p.phone AS passenger_phone
        FROM taxi_bookings b
        LEFT JOIN drivers d ON d.id = b.driver_id
        LEFT JOIN passengers p ON p.id = b.passenger_id
        WHERE 1=1";
$params = [];

if ($status && $status !== 'all') {
    $sql .= " AND b.booking_status = ?";
    $params[] = $status;
}

if ($search) {
    $sql .= " AND (b.customer_name LIKE ? OR b.customer_phone LIKE ? OR b.pickup_location LIKE ? OR b.dropoff_location LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// Count total
$countSql = str_replace("SELECT b.*, \n        d.name AS driver_name, d.phone AS driver_phone, d.vehicle_model, d.vehicle_plate,\n        p.name AS passenger_name, p.phone AS passenger_phone", "SELECT COUNT(*)", $sql);
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$sql .= " ORDER BY b.created_at DESC LIMIT $limit OFFSET $offset";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success'  => true,
        'bookings' => $bookings,
        'total'    => $total,
        'limit'    => $limit,
        'offset'   => $offset,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
