<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

/**
 * Secure instant email sender for critical user notifications
 * This bypasses the queue for immediate delivery with proper security
 */
class InstantEmailSender {
    
    /**
     * Send email immediately with ultra-fast settings and security
     */
    public static function sendInstant($to_email, $to_name, $subject, $body) {
        $mail = new PHPMailer(true);
        
        try {
            // Load secure configuration
            $config = self::getSecureConfig();
            
            // Server settings - Ultra-optimized for instant delivery
            $mail->isSMTP();
            $mail->Host = $config['host'];
            $mail->SMTPAuth = true;
            $mail->Username = $config['username'];
            $mail->Password = $config['password'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = $config['port'];
            
            // INSTANT DELIVERY OPTIMIZATION
            $mail->Timeout = $config['timeout'];
            $mail->SMTPKeepAlive = false;
            $mail->SMTPAutoTLS = false;
            
            // SECURE SSL CONFIGURATION
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => $config['verify_ssl'],
                    'verify_peer_name' => $config['verify_ssl'],
                    'allow_self_signed' => !$config['verify_ssl'],
                    'verify_depth' => $config['verify_ssl'] ? 3 : 0,
                    'ciphers' => 'ALL:!ADH:!LOW:!EXP:!MD5:@STRENGTH'
                )
            );
            
            // Connection optimization
            $mail->SMTPDebug = 0;
            $mail->Debugoutput = 'html';
            
            // Recipients
            $mail->setFrom($config['username'], 'DriveNow');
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
    
    /**
     * Get secure SMTP configuration
     */
    private static function getSecureConfig() {
        // Try to load from secure config file (outside web root)
        $secure_config_path = dirname(__DIR__) . '/smtp_config.php';
        
        if (file_exists($secure_config_path)) {
            return include $secure_config_path;
        }
        
        // Fallback to environment variables
        return [
            'host' => $_ENV['SMTP_HOST'] ?? 'mail.drivenow.co.ke',
            'username' => $_ENV['SMTP_USERNAME'] ?? 'info@drivenow.co.ke',
            'password' => $_ENV['SMTP_PASSWORD'] ?? 'h2{whnqrb]i%',
            'port' => $_ENV['SMTP_PORT'] ?? 465,
            'encryption' => $_ENV['SMTP_ENCRYPTION'] ?? 'ssl',
            'timeout' => $_ENV['SMTP_TIMEOUT'] ?? 2,
            'verify_ssl' => ($_ENV['SMTP_VERIFY_SSL'] ?? 'true') === 'true',
        ];
    }
}

/**
 * Send booking confirmation instantly to users
 */
function sendInstantBookingConfirmation($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    // Generate email content
    require_once 'mail_functions.php';
    $pickup = new DateTime($pickup_date);
    $return = new DateTime($return_date);
    $days = $pickup->diff($return)->days;
    
    $subject = 'Booking Confirmed - DriveNow #' . $booking_id;
    $body = getProfessionalEmailTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, 'Counter Payment');
    
    return InstantEmailSender::sendInstant($to_email, $to_name, $subject, $body);
}

/**
 * Send status change notification instantly to users
 */
function sendInstantStatusNotification($to_email, $to_name, $subject, $body) {
    return InstantEmailSender::sendInstant($to_email, $to_name, $subject, $body);
}
?> 