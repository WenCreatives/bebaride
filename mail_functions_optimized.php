<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendBookingConfirmation($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $payment_method = 'Counter Payment') {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - Optimized for speed
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Thank you for renting a car - DriveNow';
        
        // Calculate number of days
        $pickup = new DateTime($pickup_date);
        $return = new DateTime($return_date);
        $days = $pickup->diff($return)->days;
        
        $mail->Body = getProfessionalEmailTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, $payment_method);
        
        $mail->AltBody = "Thank you for renting a car!\n\n" .
                         "Hi $to_name,\n\n" .
                         "Thanks for renting a car with us. Your booking is on-hold until we confirm that payment has been received.\n\n" .
                         "Car Rental Booking #$booking_id (" . date('Y-m-d') . ")\n\n" .
                         "Vehicle: {$vehicle['make']} {$vehicle['model']}\n" .
                         "From date: " . date('F j, Y', strtotime($pickup_date)) . "\n" .
                         "To date: " . date('F j, Y', strtotime($return_date)) . "\n" .
                         "Total: KES " . number_format($total_amount, 2) . "\n\n" .
                         "We look forward to providing you with your rental car soon.";
        
        $mail->send();
        
        // Log successful email
        error_log("Booking confirmation email sent successfully to: $to_email, Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Booking confirmation email failed to: $to_email, Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function sendAdminNotification($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - Optimized for speed
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress('info@drivenow.co.ke', 'Admin');
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'New Car Rental Booking Notification #' . $booking_id;
        
        $mail->Body = getAdminNotificationTemplate($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone);
        
        $mail->send();
        
        // Log successful email
        error_log("Admin notification email sent successfully for Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Admin notification email failed for Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function sendPaymentInstructions($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - Optimized for speed
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Payment Instructions - Booking #' . $booking_id;
        
        $mail->Body = getPaymentInstructionsTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount);
        
        $mail->AltBody = "Payment Instructions for Booking #$booking_id\n\n" .
                         "Dear $to_name,\n\n" .
                         "Your booking has been approved! Payment options:\n" .
                         "- M-Pesa payment\n" .
                         "- Counter payment at pickup\n\n" .
                         "Booking ID: $booking_id\n" .
                         "Vehicle: {$vehicle['make']} {$vehicle['model']} ({$vehicle['year']})\n" .
                         "Total Amount: KES " . number_format($total_amount, 2) . "\n\n" .
                         "Contact: +254721459378";
        
        $mail->send();
        
        // Log successful email
        error_log("Payment instructions email sent successfully to: $to_email, Booking ID: $booking_id");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Payment instructions email failed to: $to_email, Booking ID: $booking_id, Error: " . $e->getMessage());
        return false;
    }
}

function sendSimpleMail($to_email, $to_name, $subject, $body) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings - Optimized for speed
        $mail->isSMTP();
        $mail->Host = 'mail.drivenow.co.ke';
        $mail->SMTPAuth = true;
        $mail->Username = 'info@drivenow.co.ke';
        $mail->Password = 'h2{whnqrb]i%';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = 465;
        
        // ULTRA-FAST OPTIMIZATION SETTINGS
        $mail->Timeout = 5; // Reduced from 10 to 5 seconds
        $mail->SMTPKeepAlive = false; // Disable keep-alive for faster connection
        $mail->SMTPAutoTLS = false; // Disable auto TLS for speed
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
                'verify_depth' => 0,
                'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
            )
        );
        
        // Connection optimization
        $mail->SMTPDebug = 0; // Disable debug output
        $mail->Debugoutput = 'html';
        
        // Recipients
        $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
        $mail->addAddress($to_email, $to_name);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;
        
        $mail->send();
        
        // Log successful email
        error_log("Email sent successfully to: $to_email, Subject: $subject");
        return true;
    } catch (Exception $e) {
        // Log email error
        error_log("Email sending failed to: $to_email, Subject: $subject, Error: " . $e->getMessage());
        return false;
    }
}

// Include the rest of the template functions
require_once 'mail_functions.php';
?> 