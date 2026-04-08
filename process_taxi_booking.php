<?php
// Start output buffering to prevent headers already sent error
ob_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config/database.php';
require_once 'mail_functions.php';
// Include fast email helper for admin notification
if (file_exists(__DIR__ . '/fast_email_sender.php')) {
    require_once 'fast_email_sender.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    $required = [
        'pickup_location', 'dropoff_location', 'pickup_date', 'pickup_time',
        'passengers', 'customer_name', 'customer_phone', 'customer_email', 'payment_method', 'terms'
        // distance_km, duration_minutes and total_amount will be computed if missing
    ];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required.';
        }
    }
    
    // Validate coordinates
    if (empty($_POST['pickup_lat']) || empty($_POST['pickup_lng']) || 
        empty($_POST['dropoff_lat']) || empty($_POST['dropoff_lng'])) {
        $errors[] = 'Please select valid pickup and dropoff locations on the map.';
    }
    
    if (!filter_var($_POST['customer_email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    }
    
    if (empty($errors)) {
        // Provide safe defaults if client didn't compute these
        $distance_km = isset($_POST['distance_km']) && is_numeric($_POST['distance_km']) ? (float)$_POST['distance_km'] : 10.0;
        $duration_minutes = isset($_POST['duration_minutes']) && is_numeric($_POST['duration_minutes']) ? (float)$_POST['duration_minutes'] : 30.0;
        $_POST['distance_km'] = $distance_km;
        $_POST['duration_minutes'] = $duration_minutes;
        // Compute total if missing or invalid
        if (empty($_POST['total_amount']) || !is_numeric($_POST['total_amount'])) {
            $base_fare = isset($_POST['base_fare']) && is_numeric($_POST['base_fare']) ? (float)$_POST['base_fare'] : 100.0;
            $price_per_km = isset($_POST['price_per_km']) && is_numeric($_POST['price_per_km']) ? (float)$_POST['price_per_km'] : 50.0;
            $_POST['total_amount'] = (int)round($base_fare + ($price_per_km * $distance_km));
        }
        try {
            $stmt = $pdo->prepare("INSERT INTO taxi_bookings 
                (pickup_location, dropoff_location, pickup_lat, pickup_lng, dropoff_lat, dropoff_lng,
                pickup_date, pickup_time, passengers, customer_name, customer_phone, customer_email, 
                instructions, payment_method, distance_km, duration_minutes, total_amount, price_per_km, base_fare)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['pickup_location'],
                $_POST['dropoff_location'],
                $_POST['pickup_lat'],
                $_POST['pickup_lng'],
                $_POST['dropoff_lat'],
                $_POST['dropoff_lng'],
                $_POST['pickup_date'],
                $_POST['pickup_time'],
                $_POST['passengers'],
                $_POST['customer_name'],
                $_POST['customer_phone'],
                $_POST['customer_email'],
                $_POST['instructions'] ?? '',
                $_POST['payment_method'],
                $_POST['distance_km'],
                $_POST['duration_minutes'],
                $_POST['total_amount'],
                $_POST['price_per_km'],
                $_POST['base_fare']
            ]);
            $booking_id = $pdo->lastInsertId();
            
            // Send confirmation email to customer (INSTANT)
            // Send instant email notification
            try {
                // Buffer any potential output from the email sender
                ob_start();
                require_once 'instant_email_sender_clean.php';
                ob_end_clean();
                
                $pickup_location = $_POST['pickup_location'];
                $dropoff_location = $_POST['dropoff_location'];
                $pickup_date = $_POST['pickup_date'];
                $pickup_time = $_POST['pickup_time'];
                $total_amount = $_POST['total_amount'];
                $customer_name = $_POST['customer_name'];
                $customer_email = $_POST['customer_email'];

                // Build professional HTML email like vehicle booking
                ob_start();
                require_once 'mail_functions.php';
                ob_end_clean();
                $subject = 'Taxi Booking Confirmed - DriveNow';
                $body = getProfessionalTaxiEmailTemplate(
                    $customer_name,
                    $booking_id,
                    $pickup_location,
                    $dropoff_location,
                    $pickup_date,
                    $pickup_time,
                    $total_amount,
                    $_POST['distance_km'],
                    $_POST['duration_minutes']
                );
                $email_sent = sendInstantStatusNotification($customer_email, $customer_name, $subject, $body);
                
                if ($email_sent) {
                    error_log("Taxi booking confirmation email sent successfully to: $customer_email");
                } else {
                    error_log("Failed to send taxi booking confirmation email to: $customer_email");
                }
            } catch (Exception $e) {
                error_log("Email sending error for taxi booking: " . $e->getMessage());
            }
            
            // Admin notification. Some servers disable exec(); if so, send synchronously to avoid fatal errors
            $admin_body = "<h2>New Taxi Booking Received</h2><p>Booking ID: $booking_id</p>" . $body;
            try {
                // Try async; if server blocks exec(), fallback to immediate send
                $queued = sendFastEmail('info@drivenow.co.ke', 'Admin', 'New Taxi Booking #' . $booking_id, $admin_body, true);
                if (!$queued) {
                    sendFastEmail('info@drivenow.co.ke', 'Admin', 'New Taxi Booking #' . $booking_id, $admin_body, false);
                }
            } catch (Throwable $e) {
                // Definitive fallback: immediate send
                sendFastEmail('info@drivenow.co.ke', 'Admin', 'New Taxi Booking #' . $booking_id, $admin_body, false);
            }
            
            // Show a beautiful confirmation page
            require_once 'views/partials/header.php';
            ?>
            <div class="container py-5">
                <div class="row justify-content-center">
                    <div class="col-lg-7">
                        <div class="card shadow border-0 text-center" style="border-radius: 18px;">
                            <div class="card-body p-5">
                                <div class="mb-4">
                                    <span class="display-1 text-success"><i class="fas fa-check-circle"></i></span>
                                </div>
                                <h2 class="fw-bold mb-3 text-primary">Thank you for booking with DriveNow!</h2>
                                <p class="lead mb-4">Your taxi booking has been received. We'll contact you soon to confirm your ride.<br>Check your email for a confirmation message.</p>
                                
                                <div class="text-start mx-auto mb-4" style="max-width: 400px;">
                                    <h5 class="mb-3">Booking Summary</h5>
                                    <ul class="list-group list-group-flush">
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-map-marker-alt text-success me-2"></i>Pickup:</span>
                                            <strong><?php echo htmlspecialchars($_POST['pickup_location']); ?></strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-map-marker-alt text-danger me-2"></i>Drop-off:</span>
                                            <strong><?php echo htmlspecialchars($_POST['dropoff_location']); ?></strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-calendar me-2"></i>Date & Time:</span>
                                            <strong><?php echo htmlspecialchars($_POST['pickup_date']) . ' ' . htmlspecialchars($_POST['pickup_time']); ?></strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-route me-2"></i>Distance:</span>
                                            <strong><?php echo htmlspecialchars($_POST['distance_km']); ?> km</strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-clock me-2"></i>Duration:</span>
                                            <strong><?php echo htmlspecialchars($_POST['duration_minutes']); ?> min</strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-users me-2"></i>Passengers:</span>
                                            <strong><?php echo htmlspecialchars($_POST['passengers']); ?></strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between">
                                            <span><i class="fas fa-credit-card me-2"></i>Payment Method:</span>
                                            <strong><?php echo htmlspecialchars(ucfirst($_POST['payment_method'])); ?></strong>
                                        </li>
                                        <li class="list-group-item d-flex justify-content-between bg-light">
                                            <span><i class="fas fa-money-bill me-2"></i>Total Amount:</span>
                                            <strong class="text-success">KES <?php echo number_format($_POST['total_amount']); ?></strong>
                                        </li>
                                    </ul>
                                </div>
                                
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Booking ID:</strong> #<?php echo str_pad($booking_id, 4, '0', STR_PAD_LEFT); ?>
                                </div>
                                
                                <a href="index.php" class="btn btn-primary px-4" style="border-radius:12px;">Back to Home</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php require_once 'views/partials/footer.php';
            exit;
        } catch (Exception $e) {
            $errors[] = 'An error occurred: ' . $e->getMessage();
        }
    }
    if (!empty($errors)) {
        echo '<div class="container py-5"><div class="alert alert-danger"><ul><li>' . implode('</li><li>', $errors) . '</li></ul></div></div>';
    }
}
?> 