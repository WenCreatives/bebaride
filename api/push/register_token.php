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

$input     = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$token     = trim($input['token'] ?? '');       // auth token
$pushToken = trim($input['push_token'] ?? '');   // Expo push token
$userType  = trim($input['user_type'] ?? '');    // 'driver' or 'passenger'

if (!$token || !$pushToken || !in_array($userType, ['driver', 'passenger'])) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'token, push_token, and user_type (driver|passenger) are required.']);
    exit();
}

// Validate it looks like an Expo token
if (strpos($pushToken, 'ExponentPushToken') === false) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Invalid Expo push token format.']);
    exit();
}

try {
    if ($userType === 'driver') {
        $stmt = $pdo->prepare("UPDATE drivers SET push_token = ? WHERE driver_token = ? AND is_active = 1");
        $stmt->execute([$pushToken, $token]);
    } else {
        $stmt = $pdo->prepare("UPDATE passengers SET push_token = ? WHERE auth_token = ? AND is_active = 1");
        $stmt->execute([$pushToken, $token]);
    }

    if ($stmt->rowCount() === 0) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Auth token not found or user inactive.']);
        exit();
    }

    echo json_encode(['success' => true, 'message' => 'Push token registered.']);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
