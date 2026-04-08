<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';
require_once 'config/database.php';

/**
 * Ultra-fast email sending with queue support
 */
class FastEmailSender {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Queue email for background sending (non-blocking)
     */
    public function queueEmail($to_email, $to_name, $subject, $body, $priority = 'normal') {
        try {
            // Create email_queue table if not exists
            $this->createQueueTable();
            
            $stmt = $this->pdo->prepare("INSERT INTO email_queue (to_email, to_name, subject, body, priority, status, created_at) VALUES (?, ?, ?, ?, ?, 'pending', NOW())");
            $result = $stmt->execute([$to_email, $to_name, $subject, $body, $priority]);
            
            if ($result) {
                $queue_id = $this->pdo->lastInsertId();
                
                // Trigger background processing immediately
                $this->triggerBackgroundProcessing();
                
                error_log("Email queued successfully for: $to_email, Queue ID: $queue_id");
                return $queue_id;
            }
            return false;
        } catch (Exception $e) {
            error_log("Failed to queue email: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email immediately (blocking)
     */
    public function sendImmediately($to_email, $to_name, $subject, $body) {
        return $this->sendEmail($to_email, $to_name, $subject, $body);
    }
    
    /**
     * Process email queue (called by background script)
     */
    public function processQueue($limit = 10) {
        try {
            // Get pending emails
            $stmt = $this->pdo->prepare("SELECT * FROM email_queue WHERE status = 'pending' ORDER BY priority DESC, created_at ASC LIMIT ?");
            $stmt->execute([$limit]);
            $emails = $stmt->fetchAll();
            
            $processed = 0;
            foreach ($emails as $email) {
                // Mark as processing
                $this->updateEmailStatus($email['id'], 'processing');
                
                $success = $this->sendEmail($email['to_email'], $email['to_name'], $email['subject'], $email['body']);
                
                if ($success) {
                    $this->updateEmailStatus($email['id'], 'sent');
                    $processed++;
                } else {
                    $this->updateEmailStatus($email['id'], 'failed', 'SMTP error');
                }
                
                // Small delay to prevent overwhelming SMTP server
                usleep(100000); // 0.1 second
            }
            
            return $processed;
        } catch (Exception $e) {
            error_log("Queue processing error: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Core email sending function with optimization
     */
    private function sendEmail($to_email, $to_name, $subject, $body) {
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
            $mail->Timeout = 3; // Very aggressive timeout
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
            
            error_log("Email sent successfully to: $to_email, Subject: $subject");
            return true;
        } catch (Exception $e) {
            error_log("Email sending failed to: $to_email, Subject: $subject, Error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update email status in queue
     */
    private function updateEmailStatus($id, $status, $error_message = null) {
        $stmt = $this->pdo->prepare("UPDATE email_queue SET status = ?, error_message = ?, sent_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $error_message, $id]);
    }
    
    /**
     * Create email queue table
     */
    private function createQueueTable() {
        $sql = "CREATE TABLE IF NOT EXISTS `email_queue` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `to_email` varchar(255) NOT NULL,
            `to_name` varchar(255) NOT NULL,
            `subject` varchar(500) NOT NULL,
            `body` longtext NOT NULL,
            `priority` enum('low','normal','high') NOT NULL DEFAULT 'normal',
            `status` enum('pending','processing','sent','failed') NOT NULL DEFAULT 'pending',
            `attempts` int(11) NOT NULL DEFAULT 0,
            `error_message` text DEFAULT NULL,
            `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `sent_at` timestamp NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_status` (`status`),
            KEY `idx_created_at` (`created_at`),
            KEY `idx_priority` (`priority`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        
        $this->pdo->exec($sql);
    }
    
    /**
     * Trigger background processing via exec (non-blocking)
     */
    private function triggerBackgroundProcessing() {
        // Prefer a system temp directory for lock file to avoid permission issues
        $lock_dir = sys_get_temp_dir();
        if (!is_writable($lock_dir)) {
            // Fallback to project dir only if writable
            $lock_dir = __DIR__;
        }
        $lock_file = rtrim($lock_dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'drivenow_email_processing.lock';

        // Only trigger if not already running
        if (!file_exists($lock_file) || (time() - @filemtime($lock_file)) > 60) {
            try {
                // Create/update lock file (ignore failure silently)
                @file_put_contents($lock_file, (string)time());

                // Execute background script without waiting for completion (if exec available)
                if (function_exists('exec')) {
                    if (PHP_OS === 'WINNT') {
                        @exec("start /B php " . __DIR__ . "/process_email_queue.php > nul 2>&1");
                    } else {
                        // Try common PHP binaries; fallback to 'php' in PATH
                        $phpBin = '/usr/bin/php';
                        if (!file_exists($phpBin)) $phpBin = '/usr/local/bin/php';
                        if (!file_exists($phpBin)) $phpBin = '/Applications/XAMPP/xamppfiles/bin/php';
                        if (!file_exists($phpBin)) $phpBin = 'php';
                        @exec("nohup " . $phpBin . " " . __DIR__ . "/process_email_queue.php > /dev/null 2>&1 &");
                    }
                    error_log("Background email processor triggered (lock at $lock_file)");
                } else {
                    // Fallback when exec() is disabled: process a small batch synchronously
                    error_log('exec() disabled on server; processing one email synchronously as fallback');
                    $this->processQueue(1);
                }
            } catch (Exception $e) {
                error_log("Failed to trigger background processor: " . $e->getMessage());
                // Fallback: try to send immediately if background fails
                $this->processQueue(1);
            }
        }
    }
}

// Convenience functions for backward compatibility
function sendFastEmail($to_email, $to_name, $subject, $body, $async = true) {
    global $pdo;
    $sender = new FastEmailSender($pdo);
    
    if ($async) {
        return $sender->queueEmail($to_email, $to_name, $subject, $body, 'high');
    } else {
        return $sender->sendImmediately($to_email, $to_name, $subject, $body);
    }
}

function sendFastBookingConfirmation($to_email, $to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount) {
    global $pdo;
    
    // Generate email content
    require_once 'mail_functions.php';
    $pickup = new DateTime($pickup_date);
    $return = new DateTime($return_date);
    $days = $pickup->diff($return)->days;
    
    $subject = 'Thank you for renting a car - DriveNow';
    $body = getProfessionalEmailTemplate($to_name, $booking_id, $vehicle, $pickup_date, $return_date, $total_amount, $days, 'Counter Payment');
    
    $sender = new FastEmailSender($pdo);
    return $sender->queueEmail($to_email, $to_name, $subject, $body, 'high');
}

function sendFastAdminNotification($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone) {
    global $pdo;
    
    // Generate email content
    require_once 'mail_functions.php';
    $subject = 'New Car Rental Booking Notification #' . $booking_id;
    $body = getAdminNotificationTemplate($booking_id, $vehicle, $pickup_date, $return_date, $customer_name, $customer_email, $customer_phone);
    
    $sender = new FastEmailSender($pdo);
    return $sender->queueEmail('info@drivenow.co.ke', 'Admin', $subject, $body, 'high');
}
?> 