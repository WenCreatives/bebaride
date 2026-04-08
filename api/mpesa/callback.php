<?php
/**
 * M-Pesa Daraja STK Push Callback
 * Safaricom calls this URL after the user accepts/declines the STK push.
 * Must be publicly accessible (HTTPS).
 */
ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

// Log the raw callback for debugging
$rawPayload = file_get_contents('php://input');
error_log("M-Pesa Callback: " . $rawPayload);

$data = json_decode($rawPayload, true);
$body = $data['Body']['stkCallback'] ?? null;

if (!$body) {
    http_response_code(400);
    exit('Invalid callback.');
}

$merchantRequestId  = $body['MerchantRequestID'] ?? '';
$checkoutRequestId  = $body['CheckoutRequestID'] ?? '';
$resultCode         = (int)($body['ResultCode'] ?? -1);
$resultDesc         = $body['ResultDesc'] ?? '';

// Parse metadata items (only present on success)
$mpesaReceipt = '';
$transDate    = '';
$mpesaPhone   = '';
$mpesaAmount  = 0;

if ($resultCode === 0 && !empty($body['CallbackMetadata']['Item'])) {
    foreach ($body['CallbackMetadata']['Item'] as $item) {
        switch ($item['Name']) {
            case 'MpesaReceiptNumber': $mpesaReceipt = $item['Value']; break;
            case 'TransactionDate':    $transDate    = $item['Value']; break;
            case 'PhoneNumber':        $mpesaPhone   = $item['Value']; break;
            case 'Amount':             $mpesaAmount  = $item['Value']; break;
        }
    }
}

$status = ($resultCode === 0) ? 'completed' : 'failed';

try {
    $stmt = $pdo->prepare("
        UPDATE mpesa_transactions
        SET result_code          = ?,
            result_desc          = ?,
            mpesa_receipt_number = ?,
            transaction_date     = ?,
            status               = ?,
            updated_at           = NOW()
        WHERE checkout_request_id = ?
    ");
    $stmt->execute([
        $resultCode,
        $resultDesc,
        $mpesaReceipt,
        $transDate,
        $status,
        $checkoutRequestId,
    ]);

    // If payment was successful, update the booking status
    if ($resultCode === 0) {
        $bookingStmt = $pdo->prepare("
            SELECT booking_id FROM mpesa_transactions WHERE checkout_request_id = ?
        ");
        $bookingStmt->execute([$checkoutRequestId]);
        $bookingId = $bookingStmt->fetchColumn();

        if ($bookingId) {
            $pdo->prepare("UPDATE taxi_bookings SET payment_status = 'paid', updated_at = NOW() WHERE id = ?")
                ->execute([$bookingId]);
        }

        // Send push notification to passenger
        try {
            require_once __DIR__ . '/../push/send_notification.php';
            $paxStmt = $pdo->prepare("SELECT p.push_token FROM passengers p JOIN taxi_bookings b ON b.passenger_id = p.id WHERE b.id = ?");
            $paxStmt->execute([$bookingId]);
            $paxToken = $paxStmt->fetchColumn();
            if ($paxToken) {
                sendPushNotification(
                    $paxToken,
                    'Payment Received!',
                    "KES " . number_format($mpesaAmount) . " received via M-Pesa. Receipt: $mpesaReceipt",
                    ['screen' => 'Confirmation', 'booking_id' => (int)$bookingId]
                );
            }
        } catch (Exception $e) {
            error_log("M-Pesa push error: " . $e->getMessage());
        }
    }

} catch (Exception $e) {
    error_log("M-Pesa callback DB error: " . $e->getMessage());
}

// Safaricom expects a response
echo json_encode(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
