<?php
// Start output buffering to prevent any output issues
ob_start();

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

/**
 * Clean instant email sender for critical user notifications
 * This bypasses the queue for immediate delivery without any output
 */
class InstantEmailSender {
    
    /**
     * Send email immediately with ultra-fast settings
     */
    public static function sendInstant($to_email, $to_name, $subject, $body) {
        $mail = new PHPMailer(true);
        
        try {
            // Server settings - Ultra-optimized for instant delivery
            $mail->isSMTP();
            $mail->Host = 'mail.drivenow.co.ke';
            $mail->SMTPAuth = true;
            $mail->Username = 'info@drivenow.co.ke';
            $mail->Password = 'h2{whnqrb]i%';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;
            
            // INSTANT DELIVERY OPTIMIZATION
            $mail->Timeout = 2; // Ultra-aggressive 2-second timeout
            $mail->SMTPKeepAlive = false;
            $mail->SMTPAutoTLS = false;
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
            $mail->SMTPDebug = 0;
            $mail->Debugoutput = 'html';
            
            // Recipients
            $mail->setFrom('info@drivenow.co.ke', 'DriveNow');
            $mail->addAddress($to_email, $to_name);
            
            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $body;
            
            $mail->send();
            
            error_log("INSTANT email sent successfully to: $to_email, Subject: $subject");
            return true;
        } catch (Exception $e) {
            error_log("INSTANT email failed to: $to_email, Subject: $subject, Error: " . $e->getMessage());
            return false;
        }
    }
}

/**
 * Send status change notification instantly to users (NO OUTPUT VERSION)
 */
function sendInstantStatusNotification($to_email, $to_name, $subject, $body) {
    return InstantEmailSender::sendInstant($to_email, $to_name, $subject, $body);
}

/**
 * Send booking confirmation instantly to users (with template generation)
 */
function sendInstantBookingConfirmation($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    // Generate email content - suppress any output
    ob_start();
    require_once 'mail_functions.php';
    ob_end_clean();
    
    $pickup = new DateTime($pickup_date);
    $return = new DateTime($return_date);
    $days = $pickup->diff($return)->days;
    
    $subject = 'Booking Confirmed - DriveNow #' . $booking_id;
    $body = getProfessionalEmailTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, 'Counter Payment');
    
    return InstantEmailSender::sendInstant($to_email, $to_name, $subject, $body);
}

// Clean up output buffer
ob_end_clean();
?> 