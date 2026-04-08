<?php
// Background email queue processor
ini_set('max_execution_time', 60); // 1 minute max
error_reporting(E_ALL);

require_once 'config/database.php';
require_once 'fast_email_sender.php';

// Prevent multiple instances
$lock_file = __DIR__ . '/email_processing.lock';
if (file_exists($lock_file) && (time() - filemtime($lock_file)) < 30) {
    error_log("Email queue processor already running, exiting");
    exit;
}

// Update lock file
file_put_contents($lock_file, time());

try {
    $sender = new FastEmailSender($pdo);
    
    $start_time = time();
    $processed = 0;
    
    // Process emails for up to 45 seconds
    while ((time() - $start_time) < 45) {
        $batch_processed = $sender->processQueue(5); // Process 5 at a time
        
        if ($batch_processed === 0) {
            // No emails to process, wait a bit
            sleep(2);
        } else {
            $processed += $batch_processed;
            error_log("Processed $batch_processed emails in background queue");
        }
    }
    
    error_log("Background email processing completed. Processed: $processed emails");
    
} catch (Exception $e) {
    error_log("Background email processing error: " . $e->getMessage());
} finally {
    // Remove lock file
    if (file_exists($lock_file)) {
        unlink($lock_file);
    }
}
?> 