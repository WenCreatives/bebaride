<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

$checkoutRequestId = trim($_GET['checkout_request_id'] ?? '');

if (!$checkoutRequestId) {
    http_response_code(422);
    echo json_encode(['success' => false, 'error' => 'checkout_request_id is required.']);
    exit();
}

$stmt = $pdo->prepare("
    SELECT status, mpesa_receipt_number, result_desc, amount, phone
    FROM mpesa_transactions
    WHERE checkout_request_id = ?
    LIMIT 1
");
$stmt->execute([$checkoutRequestId]);
$tx = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tx) {
    echo json_encode(['success' => false, 'error' => 'Transaction not found.']);
    exit();
}

echo json_encode([
    'success'  => true,
    'status'   => $tx['status'],
    'receipt'  => $tx['mpesa_receipt_number'],
    'amount'   => (float)$tx['amount'],
    'phone'    => $tx['phone'],
    'message'  => $tx['result_desc'],
]);
