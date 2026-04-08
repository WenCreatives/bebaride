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
$phone = trim($input['phone'] ?? '');
$code  = trim($input['code'] ?? '');

if (!$phone || !$code) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Phone and code are required.']);
    exit();
}

// Normalize phone
$phone = preg_replace('/\s+/', '', $phone);
if (preg_match('/^0(\d{9})$/', $phone, $m))       $phone = '+254' . $m[1];
elseif (preg_match('/^254(\d{9})$/', $phone, $m))  $phone = '+' . $phone;

// Find the latest valid OTP for this phone
$stmt = $pdo->prepare("
    SELECT id, code, expires_at, attempts, used
    FROM otp_codes
    WHERE phone = ? AND used = 0 AND expires_at > NOW()
    ORDER BY created_at DESC LIMIT 1
");
$stmt->execute([$phone]);
$otp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$otp) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'OTP has expired or does not exist. Please request a new one.']);
    exit();
}

// Check attempt limit (max 3 wrong attempts)
if ((int)$otp['attempts'] >= 3) {
    $pdo->prepare("UPDATE otp_codes SET used = 1 WHERE id = ?")->execute([$otp['id']]);
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Too many failed attempts. Please request a new OTP.']);
    exit();
}

// Verify code
if (!hash_equals($otp['code'], $code)) {
    $pdo->prepare("UPDATE otp_codes SET attempts = attempts + 1 WHERE id = ?")->execute([$otp['id']]);
    $remaining = 3 - ((int)$otp['attempts'] + 1);
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => "Incorrect code. $remaining attempt(s) remaining."]);
    exit();
}

// Mark OTP as used
$pdo->prepare("UPDATE otp_codes SET used = 1 WHERE id = ?")->execute([$otp['id']]);

// Find or create passenger
$stmt = $pdo->prepare("SELECT * FROM passengers WHERE phone = ? LIMIT 1");
$stmt->execute([$phone]);
$passenger = $stmt->fetch(PDO::FETCH_ASSOC);

$is_new_user = false;

if (!$passenger) {
    // New passenger — create record
    $is_new_user = true;
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO passengers (phone, auth_token) VALUES (?, ?)")
        ->execute([$phone, $token]);
    $passenger_id = $pdo->lastInsertId();
    $passenger = [
        'id'         => (int)$passenger_id,
        'phone'      => $phone,
        'name'       => null,
        'email'      => null,
        'total_rides'=> 0,
        'auth_token' => $token,
    ];
} else {
    // Existing passenger — refresh token
    $token = bin2hex(random_bytes(32));
    $pdo->prepare("UPDATE passengers SET auth_token = ?, updated_at = NOW() WHERE id = ?")
        ->execute([$token, $passenger['id']]);
    $passenger['auth_token'] = $token;
}

echo json_encode([
    'success'     => true,
    'is_new_user' => $is_new_user,
    'token'       => $token,
    'passenger'   => [
        'id'          => (int)$passenger['id'],
        'name'        => $passenger['name'],
        'phone'       => $passenger['phone'],
        'email'       => $passenger['email'],
        'total_rides' => (int)($passenger['total_rides'] ?? 0),
    ],
]);
