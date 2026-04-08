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

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token = trim($input['token'] ?? '');
$name  = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');

if (!$token) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentication required.']);
    exit();
}

if (!$name) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Name is required.']);
    exit();
}

if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Invalid email format.']);
    exit();
}

$stmt = $pdo->prepare("SELECT id FROM passengers WHERE auth_token = ? AND is_active = 1");
$stmt->execute([$token]);
$passenger = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$passenger) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Session not found. Please log in again.']);
    exit();
}

$pdo->prepare("UPDATE passengers SET name = ?, email = ?, updated_at = NOW() WHERE id = ?")
    ->execute([$name, $email ?: null, $passenger['id']]);

$stmt = $pdo->prepare("SELECT id, name, phone, email, total_rides FROM passengers WHERE id = ?");
$stmt->execute([$passenger['id']]);
$updated = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
    'success'   => true,
    'passenger' => $updated,
]);
