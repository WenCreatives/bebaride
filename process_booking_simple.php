<?php
// Start output buffering to prevent headers already sent error
ob_start();

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'config/database.php';

// Buffer any potential output from mail functions
ob_start();
require_once 'mail_functions.php';
ob_end_clean();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Basic validation
    $required = ['vehicle_id', 'name', 'last_name', 'email', 'phone', 'pickup_date', 'return_date', 'payment_method'];
    foreach ($required as $field) {
        if (empty($_POST[$field])) {
            $errors[] = ucfirst(str_replace('_', ' ', $field)) . ' is required';
        }
    }
    
    if (empty($errors)) {
        try {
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
            
            // Get vehicle details
            $stmt = $pdo->prepare("SELECT * FROM vehicles WHERE id = ?");
            $stmt->execute([$_POST['vehicle_id']]);
            $vehicle = $stmt->fetch();
            
            if (!$vehicle) {
                throw new Exception('Vehicle not found');
            }
            
            // Calculate total
            $pickup_date = new DateTime($_POST['pickup_date']);
            $return_date = new DateTime($_POST['return_date']);
            $days = $return_date->diff($pickup_date)->days;
            $total_amount = $days * $vehicle['price_per_day'];
            
            // Get location
            $stmt = $pdo->prepare("SELECT location_id FROM vehicles WHERE id = ?");
            $stmt->execute([$_POST['vehicle_id']]);
            $location_id = $stmt->fetchColumn();
            
            // Create booking (no transaction)
            $stmt = $pdo->prepare("INSERT INTO bookings 
                                  (vehicle_id, location_id, customer_name, customer_email, customer_phone, license_path, 
                                  pickup_date, return_date, total_amount, payment_method)
                                  VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $result = $stmt->execute([
                $_POST['vehicle_id'],
                $location_id,
                $_POST['name'] . ' ' . $_POST['last_name'],
                $_POST['email'],
                $_POST['phone'],
                $license_path,
                $_POST['pickup_date'],
                $_POST['return_date'],
                $total_amount,
                $_POST['payment_method']
            ]);
            
            if (!$result) {
                throw new Exception('Failed to create booking');
            }
            
            $booking_id = $pdo->lastInsertId();
            
            // Send emails
            try {
                sendBookingConfirmation($_POST['email'], $_POST['name'], $booking_id, $vehicle, $_POST['pickup_date'], $_POST['return_date'], $total_amount);
                sendAdminNotification($booking_id, $vehicle, $_POST['pickup_date'], $_POST['return_date'], $_POST['name'], $_POST['email'], $_POST['phone']);
            } catch (Exception $email_error) {
                error_log('Email sending failed: ' . $email_error->getMessage());
            }
            
            // Success
            $_SESSION['success'] = 'Your booking has been confirmed! Check your email for details.';
            header('Location: booking_success.php?id=' . $booking_id);
            exit;
            
        } catch (Exception $e) {
            $errors[] = 'An error occurred: ' . $e->getMessage();
            error_log('Booking error: ' . $e->getMessage());
        }
    }
    
    if (!empty($errors)) {
        echo '<div style="color:red;"><strong>Errors:</strong><ul><li>' . implode('</li><li>', $errors) . '</li></ul></div>';
        exit;
    }
}
?> 