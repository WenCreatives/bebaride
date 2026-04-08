<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo json_encode(['success' => false]); exit(); }

// ─── M-Pesa Daraja Configuration ──────────────────────────────────────────
// Get these from https://developer.safaricom.co.ke
define('MPESA_ENVIRONMENT', 'sandbox');  // 'sandbox' or 'live'
define('MPESA_CONSUMER_KEY',    'YOUR_CONSUMER_KEY');
define('MPESA_CONSUMER_SECRET', 'YOUR_CONSUMER_SECRET');
define('MPESA_SHORTCODE',       '174379');          // Sandbox default
define('MPESA_PASSKEY',         'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919'); // Sandbox default
define('MPESA_CALLBACK_URL',    'https://YOUR_DOMAIN.com/api/mpesa/callback.php'); // Must be publicly accessible

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$input     = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$phone     = trim($input['phone'] ?? '');
$amount    = intval($input['amount'] ?? 0);
$bookingId = intval($input['booking_id'] ?? 0);

if (!$phone || $amount <= 0 || !$bookingId) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Phone, amount, and booking_id are required.']);
    exit();
}

// Normalize phone to 254xxxxxxxxx
$phone = preg_replace('/\s+/', '', $phone);
if (preg_match('/^0(\d{9})$/', $phone, $m))         $phone = '254' . $m[1];
elseif (preg_match('/^\+254(\d{9})$/', $phone, $m))  $phone = '254' . $m[1];
elseif (!preg_match('/^254\d{9}$/', $phone)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'Invalid phone number format.']);
    exit();
}

// ─── Step 1: Get OAuth Token ───────────────────────────────────────────────
$oauthUrl = MPESA_ENVIRONMENT === 'sandbox'
    ? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
    : 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';

$ch = curl_init($oauthUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    CURLOPT_USERPWD        => MPESA_CONSUMER_KEY . ':' . MPESA_CONSUMER_SECRET,
    CURLOPT_TIMEOUT        => 15,
]);
$oauthResult = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($oauthResult['access_token'])) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not authenticate with M-Pesa.', 'debug' => $oauthResult]);
    exit();
}

$accessToken = $oauthResult['access_token'];

// ─── Step 2: Initiate STK Push ─────────────────────────────────────────────
$timestamp = date('YmdHis');
$password  = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);

$stkUrl = MPESA_ENVIRONMENT === 'sandbox'
    ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
    : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';

$stkPayload = [
    'BusinessShortCode' => MPESA_SHORTCODE,
    'Password'          => $password,
    'Timestamp'         => $timestamp,
    'TransactionType'   => 'CustomerPayBillOnline',
    'Amount'            => $amount,
    'PartyA'            => $phone,
    'PartyB'            => MPESA_SHORTCODE,
    'PhoneNumber'       => $phone,
    'CallBackURL'       => MPESA_CALLBACK_URL,
    'AccountReference'  => 'Bebaride-' . $bookingId,
    'TransactionDesc'   => 'Bebaride Ride Payment',
];

$ch = curl_init($stkUrl);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => json_encode($stkPayload),
    CURLOPT_HTTPHEADER     => [
        'Authorization: Bearer ' . $accessToken,
        'Content-Type: application/json',
    ],
    CURLOPT_TIMEOUT => 30,
]);
$stkResult = json_decode(curl_exec($ch), true);
$httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if (empty($stkResult['CheckoutRequestID'])) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $stkResult['errorMessage'] ?? 'STK Push failed.',
        'debug'   => $stkResult,
    ]);
    exit();
}

// ─── Step 3: Save transaction to DB ────────────────────────────────────────
try {
    $stmt = $pdo->prepare("
        INSERT INTO mpesa_transactions (booking_id, phone, amount, merchant_request_id, checkout_request_id)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $bookingId,
        $phone,
        $amount,
        $stkResult['MerchantRequestID'],
        $stkResult['CheckoutRequestID'],
    ]);
} catch (Exception $e) {
    error_log("M-Pesa transaction save error: " . $e->getMessage());
}

echo json_encode([
    'success'             => true,
    'message'             => 'STK Push sent! Check your phone.',
    'checkout_request_id' => $stkResult['CheckoutRequestID'],
    'merchant_request_id' => $stkResult['MerchantRequestID'],
]);
