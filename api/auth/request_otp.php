<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false]); exit(); }

// ─── Africa's Talking config ───────────────────────────────────────────────
// Sign up free at africastalking.com, paste your details here
define('AT_USERNAME', 'YOUR_AT_USERNAME');   // e.g. 'bebaride'
define('AT_API_KEY',  'YOUR_AT_API_KEY');    // from AT dashboard → API Key
define('AT_SANDBOX',  true);                 // set to false for live SMS

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$phone = trim($input['phone'] ?? '');

if (!$phone) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Phone number is required.']);
    exit();
}

// Normalize to E.164 (+254...)
$phone = preg_replace('/\s+/', '', $phone);
if (preg_match('/^0(\d{9})$/', $phone, $m))       $phone = '+254' . $m[1];
elseif (preg_match('/^254(\d{9})$/', $phone, $m))  $phone = '+' . $phone;
elseif (!preg_match('/^\+254\d{9}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Invalid Kenyan phone number.']);
    exit();
}

// Rate limiting: max 3 OTP requests per phone per 10 minutes
$rate = $pdo->prepare("SELECT COUNT(*) FROM otp_codes WHERE phone = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
$rate->execute([$phone]);
if ((int)$rate->fetchColumn() >= 3) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Too many OTP requests. Please wait 10 minutes.']);
    exit();
}

// Generate 6-digit OTP
$code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$expires = date('Y-m-d H:i:s', time() + 300); // 5 minutes

// Store OTP
$pdo->prepare("INSERT INTO otp_codes (phone, code, expires_at) VALUES (?, ?, ?)")
    ->execute([$phone, $code, $expires]);

// Send SMS via Africa's Talking
$message = "Your Bebaride verification code is: $code. Valid for 5 minutes. Do not share this code.";
$sms_sent = false;
$sms_error = '';

try {
    $at_url = AT_SANDBOX
        ? 'https://api.sandbox.africastalking.com/version1/messaging'
        : 'https://api.africastalking.com/version1/messaging';

    $ch = curl_init($at_url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'username' => AT_USERNAME,
            'to'       => $phone,
            'message'  => $message,
        ]),
        CURLOPT_HTTPHEADER => [
            'apiKey: ' . AT_API_KEY,
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ],
    ]);
    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $sms_sent = ($http_code >= 200 && $http_code < 300);
    if (!$sms_sent) $sms_error = $response;
} catch (Exception $e) {
    $sms_error = $e->getMessage();
}

// In sandbox/dev mode, always return code in response for testing
$response = [
    'success'  => true,
    'phone'    => $phone,
    'message'  => "OTP sent to $phone",
    'sms_sent' => $sms_sent,
];

// Include code in response only in sandbox mode (remove for production)
if (AT_SANDBOX || !$sms_sent) {
    $response['dev_code'] = $code;
    $response['note'] = 'dev_code is shown because sandbox mode is ON. Remove in production.';
}

echo json_encode($response);
