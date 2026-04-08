<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

// ─── POST: Approve / Suspend driver ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input  = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    $action = trim($input['action'] ?? '');
    $id     = intval($input['id'] ?? 0);

    if (!$id || !in_array($action, ['approve', 'suspend', 'activate'])) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'id and action (approve|suspend|activate) required.']);
        exit();
    }

    try {
        if ($action === 'suspend') {
            $pdo->prepare("UPDATE drivers SET is_active = 0, status = 'offline' WHERE id = ?")->execute([$id]);
        } else {
            $pdo->prepare("UPDATE drivers SET is_active = 1 WHERE id = ?")->execute([$id]);
        }
        echo json_encode(['success' => true, 'message' => "Driver $action" . "d successfully."]);
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit();
}

// ─── GET: List all drivers ─────────────────────────────────────────────────
$status = trim($_GET['status'] ?? '');
$search = trim($_GET['search'] ?? '');

$sql = "SELECT d.*, 
        (SELECT COUNT(*) FROM taxi_bookings WHERE driver_id = d.id AND booking_status = 'completed') AS completed_rides,
        (SELECT COALESCE(SUM(total_amount), 0) FROM taxi_bookings WHERE driver_id = d.id AND booking_status = 'completed') AS total_earnings
        FROM drivers d WHERE 1=1";
$params = [];

if ($status === 'online')    { $sql .= " AND d.status = 'online' AND d.is_active = 1"; }
elseif ($status === 'on_trip') { $sql .= " AND d.status = 'on_trip' AND d.is_active = 1"; }
elseif ($status === 'offline') { $sql .= " AND d.status = 'offline' AND d.is_active = 1"; }
elseif ($status === 'suspended') { $sql .= " AND d.is_active = 0"; }

if ($search) {
    $sql .= " AND (d.name LIKE ? OR d.phone LIKE ? OR d.vehicle_plate LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$sql .= " ORDER BY d.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Remove sensitive fields
    foreach ($drivers as &$d) {
        unset($d['password_hash'], $d['driver_token'], $d['push_token']);
    }

    echo json_encode(['success' => true, 'drivers' => $drivers]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
