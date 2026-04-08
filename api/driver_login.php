<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit();
}

define('DRIVER_SECRET', 'BEBARIDE_SECRET_2024');

ob_start();
require_once __DIR__ . '/../config/database.php';
ob_end_clean();

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;

$phone    = trim($input['phone'] ?? '');
$password = trim($input['password'] ?? '');

if (!$phone || !$password) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Phone and password are required.']);
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT * FROM drivers WHERE phone = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$phone]);
    $driver = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$driver) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Driver not found or account inactive.']);
        exit();
    }

    $expected_hash = hash('sha256', $password . DRIVER_SECRET);
    if (!hash_equals($driver['password_hash'], $expected_hash)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Incorrect password.']);
        exit();
    }

    // Generate session token
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE drivers SET driver_token = ?, last_seen = NOW() WHERE id = ?")
        ->execute([$token, $driver['id']]);

    echo json_encode([
        'success'       => true,
        'driver_id'     => (int)$driver['id'],
        'name'          => $driver['name'],
        'phone'         => $driver['phone'],
        'email'         => $driver['email'],
        'vehicle_type'  => $driver['vehicle_type'],
        'vehicle_plate' => $driver['vehicle_plate'],
        'vehicle_model' => $driver['vehicle_model'],
        'status'        => $driver['status'],
        'token'         => $token,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Server error.', 'details' => $e->getMessage()]);
}
