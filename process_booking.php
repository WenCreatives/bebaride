<?php
// Start output buffering to prevent headers already sent error
ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
function debug_log($msg) {
    $log_file = __DIR__ . '/debug.log';
    try {
        // Check if directory is writable
        $dir = dirname($log_file);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        // Try to write to log file, suppress errors if permission denied
        @file_put_contents($log_file, date('c') . ' ' . $msg . "\n", FILE_APPEND);
    } catch (Exception $e) {
        // Silently fail if we can't write to log
        // This prevents the permission error from breaking the application
    }
}

session_start();
require_once 'config/database.php';

// Buffer any potential output from mail functions
ob_start();
require_once 'mail_functions.php';
ob_end_clean();

require_once 'includes/rental_validation.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate inputs
    $errors = [];
    
    // Required fields
    $required = ['vehicle_id', 'name', 'last_name', 'email', 'phone', 'pickup_date', 'return_date', 'payment_method'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    // Validate payment method
    if (isset($_POST['payment_method']) && !in_array($_POST['payment_method'], ['mpesa', 'counter'])) {
        $errors[] = 'Invalid payment method';
    }
    
    // Validate email
    if (isset($_POST['email']) && !filter_var($_POST['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Validate dates
    $pickup_date = new DateTime($_POST['pickup_date']);
    $return_date = new DateTime($_POST['return_date']);
    
    if ($return_date <= $pickup_date) {
        $errors[] = 'Return date must be after pickup date';
    }
    
    // Validate license upload
    if (!isset($_FILES['driving_license']) || $_FILES['driving_license']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Driving license upload is required';
    } else {
        $allowed_types = ['image/jpeg', 'image/png', 'application/pdf'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['driving_license']['type'], $allowed_types)) {
            $errors[] = 'License must be JPG, PNG, or PDF';
        }
        
        if ($_FILES['driving_license']['size'] > $max_size) {
            $errors[] = 'License file is too large (max 5MB)';
        }
    }
    
    // Validate selected add-ons
    $selected_addons = $_POST['selected_addons'] ?? [];
    $addon_total = 0;
    $valid_addons = [];
    
    if (!empty($selected_addons)) {
        $placeholders = str_repeat('?,', count($selected_addons) - 1) . '?';
        $stmt = $pdo->prepare("SELECT * FROM addons WHERE id IN ($placeholders) AND is_active = 1");
        $stmt->execute($selected_addons);
        $available_addons = $stmt->fetchAll();
        
        // Check if all selected add-ons are valid
        $valid_addon_ids = array_column($available_addons, 'id');
        foreach ($selected_addons as $addon_id) {
            if (!in_array($addon_id, $valid_addon_ids)) {
                $errors[] = 'Invalid addon selected';
                break;
            }
        }
        
        $valid_addons = $available_addons;
    }
    
    // Check vehicle availability
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ? AND status = 'available'");
        $stmt->execute([$_POST['vehicle_id']]);
        $vehicle = $stmt->fetch();
        
        if (!$vehicle) {
            $errors[] = 'Selected vehicle is not available';
        } else {
            // Check for date conflicts
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings 
                                  WHERE vehicle_id = ? 
                                  AND status IN ('pending', 'confirmed')
                                  AND (
                                      (pickup_date BETWEEN ? AND ?)
                                      OR (return_date BETWEEN ? AND ?)
                                      OR (? <= pickup_date AND ? >= return_date)
                                  )");
            $stmt->execute([
                $_POST['vehicle_id'],
                $_POST['pickup_date'],
                $_POST['return_date'],
                $_POST['pickup_date'],
                $_POST['return_date'],
                $_POST['pickup_date'],
                $_POST['return_date']
            ]);
            
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Vehicle is already booked for the selected dates';
            }
            
            // Validate against vehicle rental settings
            $rental_validation = validateRentalBooking($pdo, $_POST['vehicle_id'], $_POST['pickup_date'], $_POST['return_date']);
            if (!$rental_validation['valid']) {
                $errors[] = $rental_validation['message'];
            }
        }
    }
    
    debug_log('POST data: ' . print_r($_POST, true));
    debug_log('FILES data: ' . print_r($_FILES, true));

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Handle license upload
            $license_dir = 'uploads/licenses/';
            if (!is_dir($license_dir)) {
                mkdir($license_dir, 0755, true);
            }
            
            $license_ext = pathinfo($_FILES['driving_license']['name'], PATHINFO_EXTENSION);
            $license_filename = uniqid('license_') . '.' . $license_ext;
            $license_path = $license_dir . $license_filename;
            
            if (!move_uploaded_file($_FILES['driving_license']['tmp_name'], $license_path)) {
                throw new Exception('Failed to upload license file');
            }
            
            // Calculate total amount including add-ons
            $days = $return_date->diff($pickup_date)->days;
            $base_amount = $days * $vehicle['price_per_day'];
            $addon_total = 0;
            
            // Calculate add-ons total
            foreach ($valid_addons as $addon) {
                if ($addon['price_type'] === 'per_day') {
                    $addon_total += $addon['price_per_day'] * $days;
                } else {
                    $addon_total += $addon['price_per_day'];
                }
            }
            
            $total_amount = $base_amount + $addon_total;
            
            // Fetch location_id for the selected vehicle
            $stmt = $pdo->prepare("SELECT v.location_id, v.make, v.model, l.name as location_name 
                                   FROM vehicles v 
                                   LEFT JOIN locations l ON v.location_id = l.id 
                                   WHERE v.id = ?");
            $stmt->execute([$_POST['vehicle_id']]);
            $vehicle_location = $stmt->fetch();
            
            debug_log('Vehicle location data: ' . print_r($vehicle_location, true));
            
            $location_id = $vehicle_location ? $vehicle_location['location_id'] : null;
            if (!$location_id) {
                $vehicle_info = $vehicle_location ? $vehicle_location['make'] . ' ' . $vehicle_location['model'] : 'Unknown';
                throw new Exception("Vehicle '$vehicle_info' (ID: {$_POST['vehicle_id']}) does not have a location assigned. Please contact the administrator to assign a location to this vehicle.");
            }
            $license_expiry = !empty($_POST['license_expiry']) ? $_POST['license_expiry'] : null;
            // Create booking
            $stmt = $pdo->prepare("INSERT INTO bookings 
                                  (vehicle_id, location_id, customer_name, customer_email, customer_phone, license_path, 
                                  license_expiry, pickup_date, return_date, total_amount, payment_method)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['vehicle_id'],
                $location_id,
                $_POST['name'] . ' ' . $_POST['last_name'],
                $_POST['email'],
                $_POST['phone'],
                $license_path,
                $license_expiry,
                $_POST['pickup_date'],
                $_POST['return_date'],
                $total_amount,
                $_POST['payment_method']
            ]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Save selected add-ons
            foreach ($valid_addons as $addon) {
                $addon_price = $addon['price_type'] === 'per_day' ? $addon['price_per_day'] * $days : $addon['price_per_day'];
                $addon_total_price = $addon['price_type'] === 'per_day' ? $addon['price_per_day'] * $days : $addon['price_per_day'];
                
                $stmt = $pdo->prepare("INSERT INTO booking_addons (booking_id, addon_id, price_per_day, total_price) 
                                       VALUES (?, ?, ?, ?)");
                $stmt->execute([$booking_id, $addon['id'], $addon['price_per_day'], $addon_total_price]);
            }
            
            // Emails will be sent after successful commit
            
            debug_log('License upload path: ' . $license_path);
            debug_log('Booking insert: ' . print_r([$stmt->errorInfo(), $stmt->rowCount()], true));
            debug_log('Sending customer email to: ' . $_POST['email']);
            debug_log('Sending admin email');

            $pdo->commit();
            
            // Send emails AFTER successful commit to avoid transaction issues
            try {
                // Send confirmation email to user (using original system temporarily)
                sendBookingConfirmation($_POST['email'], $_POST['name'], $booking_id, $vehicle, $_POST['pickup_date'], $_POST['return_date'], $total_amount);
                
                // Send notification to admin
                sendAdminNotification($booking_id, $vehicle, $_POST['pickup_date'], $_POST['return_date'], $_POST['name'], $_POST['email'], $_POST['phone']);
                
                debug_log('Emails sent successfully');
            } catch (Exception $email_error) {
                // Log email error but don't fail the booking
                debug_log('Email sending failed: ' . $email_error->getMessage());
                // Continue with booking success even if emails fail
            }
            
            // Redirect to success page
            $_SESSION['success'] = 'Your booking has been confirmed! Check your email for details.';
            header('Location: booking_success.php?id=' . $booking_id);
            exit;
        } catch (Exception $e) {
            // Only rollback if transaction is still active
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'An error occurred: ' . $e->getMessage();
            debug_log('Booking failed: ' . $e->getMessage());
        }
    } else {
        debug_log('Validation errors: ' . print_r($errors, true));
    }
    // Show errors to user and do NOT redirect if there are errors
    if (!empty($errors)) {
        echo '<div style="color:red;"><strong>Errors:</strong><ul><li>' . implode('</li><li>', $errors) . '</li></ul></div>';
        // Optionally, show the form again with previous values (not implemented here)
        exit;
    }
    
    $_SESSION['errors'] = $errors;
    $_SESSION['form_data'] = $_POST;
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
?>