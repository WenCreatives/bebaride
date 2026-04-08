<?php
// Allow CORS for mobile app requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed.']);
    exit();
}

ob_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../mail_functions.php';
require_once __DIR__ . '/../fast_email_sender.php';
ob_end_clean();

// Accept JSON body or form data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Required fields validation
$required = [
    'pickup_location', 'dropoff_location',
    'pickup_lat', 'pickup_lng', 'dropoff_lat', 'dropoff_lng',
    'pickup_date', 'pickup_time', 'passengers',
    'customer_name', 'customer_phone', 'customer_email',
    'payment_method', 'selected_vehicle',
];

$errors = [];
foreach ($required as $field) {
    if (empty($input[$field])) {
        $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
    }
}

if (!empty($input['customer_email']) && !filter_var($input['customer_email'], FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Invalid email format.';
}

if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit();
}

// Compute pricing if missing
$distance_km     = isset($input['distance_km']) && is_numeric($input['distance_km']) ? (float)$input['distance_km'] : 10.0;
$duration_minutes = isset($input['duration_minutes']) && is_numeric($input['duration_minutes']) ? (float)$input['duration_minutes'] : 30.0;
$base_fare       = isset($input['base_fare']) && is_numeric($input['base_fare']) ? (float)$input['base_fare'] : 100.0;
$price_per_km    = isset($input['price_per_km']) && is_numeric($input['price_per_km']) ? (float)$input['price_per_km'] : 50.0;
$total_amount    = isset($input['total_amount']) && is_numeric($input['total_amount'])
    ? (int)$input['total_amount']
    : (int)round($base_fare + ($price_per_km * $distance_km));

try {
    $stmt = $pdo->prepare("INSERT INTO taxi_bookings
        (pickup_location, dropoff_location, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng,
         pickup_date, pickup_time, passengers, customer_name, customer_phone, customer_email,
         instructions, payment_method, distance_km, duration_minutes, total_amount,
         price_per_km, base_fare)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $input['pickup_location'],
        $input['dropoff_location'],
        $input['pickup_lat'],
        $input['pickup_lng'],
        $input['dropoff_lat'],
        $input['dropoff_lng'],
        $input['pickup_date'],
        $input['pickup_time'],
        $input['passengers'],
        $input['customer_name'],
        $input['customer_phone'],
        $input['customer_email'],
        $input['instructions'] ?? '',
        $input['payment_method'],
        $distance_km,
        $duration_minutes,
        $total_amount,
        $price_per_km,
        $base_fare,
    ]);

    $booking_id = $pdo->lastInsertId();

    // Send customer confirmation email
    try {
        require_once __DIR__ . '/../instant_email_sender_clean.php';
        $subject = 'Taxi Booking Confirmed - Bebaride';
        $body = getProfessionalTaxiEmailTemplate(
            $input['customer_name'],
            $booking_id,
            $input['pickup_location'],
            $input['dropoff_location'],
            $input['pickup_date'],
            $input['pickup_time'],
            $total_amount,
            $distance_km,
            $duration_minutes
        );
        sendInstantStatusNotification($input['customer_email'], $input['customer_name'], $subject, $body);
    } catch (Exception $e) {
        error_log("Bebaride app: email error for booking #$booking_id: " . $e->getMessage());
    }

    // Send admin notification
    try {
        $admin_body = "<h2>New Bebaride App Booking</h2><p>Booking ID: $booking_id</p><p>Customer: {$input['customer_name']} | {$input['customer_phone']}</p><p>Route: {$input['pickup_location']} → {$input['dropoff_location']}</p><p>Total: KES " . number_format($total_amount) . "</p>";
        sendFastEmail('info@drivenow.co.ke', 'Admin', 'New Bebaride Booking #' . $booking_id, $admin_body, false);
    } catch (Exception $e) {
        error_log("Bebaride app: admin email error: " . $e->getMessage());
    }

    // ─── Push Notification to ALL online drivers ─────────────────────────
    try {
        require_once __DIR__ . '/push/send_notification.php';
        $driversStmt = $pdo->query("SELECT push_token FROM drivers WHERE status = 'online' AND is_active = 1 AND push_token IS NOT NULL AND push_token != ''");
        $driverTokens = $driversStmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($driverTokens)) {
            $pushTitle = 'New Ride Request!';
            $pushBody  = $input['pickup_location'] . ' → ' . $input['dropoff_location'] . ' — KES ' . number_format($total_amount);
            sendPushToMultiple($driverTokens, $pushTitle, $pushBody, [
                'screen'     => 'IncomingBooking',
                'booking_id' => (int)$booking_id,
            ]);
        }
    } catch (Exception $e) {
        error_log("Push to drivers failed: " . $e->getMessage());
    }

    echo json_encode([
        'success' => true,
        'booking_id' => (int)$booking_id,
        'booking_ref' => 'BB' . str_pad($booking_id, 4, '0', STR_PAD_LEFT),
        'total_amount' => $total_amount,
        'message' => 'Booking confirmed! Check your email for details.',
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred while saving your booking.',
        'details' => $e->getMessage(),
    ]);
}
