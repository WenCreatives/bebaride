<?php
// Asynchronous email sending script
// This can be called via AJAX or run in background

require_once 'config/database.php';
require_once 'mail_functions.php';

// Get email data from POST or parameters
$email_data = $_POST ?? $_GET;

if (empty($email_data)) {
    http_response_code(400);
    echo json_encode(['error' => 'No email data provided']);
    exit;
}

try {
    $to_email = $email_data['to_email'];
    $to_name = $email_data['to_name'];
    $subject = $email_data['subject'];
    $body = $email_data['body'];
    
    // Send email
    $result = sendSimpleMail($to_email, $to_name, $subject, $body);
    
    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Email sent successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to send email']);
    }
    
} catch (Exception $e) {
    error_log("Async email error: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?> 