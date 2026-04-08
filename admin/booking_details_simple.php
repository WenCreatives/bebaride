<?php
// Start output buffering to prevent headers already sent error
ob_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning to prevent issues
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Booking Details';

// Handle session messages
if (isset($_SESSION['booking_update_success'])) {
    $success = $_SESSION['booking_update_success'];
    unset($_SESSION['booking_update_success']);
}

// Get booking ID
if (!isset($_GET['id'])) {
    ob_clean();
    header('Location: bookings.php');
    exit();
}

$booking_id = $_GET['id'];

// Get booking details
function getBookingDetails($pdo, $booking_id) {
    $stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year, v.type, v.features, v.price_per_day,
                           l.name as location_name, l.address as location_address, l.map_url
                           FROM bookings b 
                           JOIN vehicles v ON b.vehicle_id = v.id 
                           JOIN locations l ON v.location_id = l.id 
                           WHERE b.id = ?");
    $stmt->execute([$booking_id]);
    return $stmt->fetch();
}

$booking = getBookingDetails($pdo, $booking_id);

if (!$booking) {
    ob_clean();
    header('Location: bookings.php');
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    $new_status = $_POST['new_status'];
    
    // Update booking status
    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $stmt->execute([$new_status, $booking_id]);
    
    if ($result) {
        // Refresh booking data
        $booking = getBookingDetails($pdo, $booking_id);
        
        // Send email via AJAX to avoid header issues
        $email_data = null;
        
        try {
            // Buffer any potential output from mail functions
            ob_start();
            require_once '../mail_functions.php';
            ob_end_clean();
            
            if ($new_status === 'approved') {
                $subject = 'Payment Instructions - Booking #' . $booking['id'];
                $body = getPaymentInstructionsTemplate(
                    $booking['customer_name'],
                    $booking['id'],
                    [
                        'make' => $booking['make'],
                        'model' => $booking['model'],
                        'year' => $booking['year']
                    ],
                    $booking['pickup_date'],
                    $booking['return_date'],
                    $booking['total_amount']
                );
                $email_data = [
                    'to_email' => $booking['customer_email'],
                    'to_name' => $booking['customer_name'],
                    'subject' => $subject,
                    'body' => $body
                ];
            } elseif ($new_status === 'rejected') {
                $subject = 'Booking Rejected - DriveNow';
                $body = getRejectionEmailTemplate(
                    $booking['customer_name'],
                    $booking['id'],
                    [
                        'make' => $booking['make'],
                        'model' => $booking['model'],
                        'year' => $booking['year']
                    ]
                );
                $email_data = [
                    'to_email' => $booking['customer_email'],
                    'to_name' => $booking['customer_name'],
                    'subject' => $subject,
                    'body' => $body
                ];
            } elseif ($new_status === 'completed') {
                $subject = 'Booking Completed - DriveNow';
                $body = getCompletionEmailTemplate(
                    $booking['customer_name'],
                    $booking['id'],
                    [
                        'make' => $booking['make'],
                        'model' => $booking['model'],
                        'year' => $booking['year']
                    ]
                );
                $email_data = [
                    'to_email' => $booking['customer_email'],
                    'to_name' => $booking['customer_name'],
                    'subject' => $subject,
                    'body' => $body
                ];
            }
        } catch (Exception $e) {
            error_log("Email preparation error for booking #$booking_id: " . $e->getMessage());
        }
        
        // Store email data for AJAX sending
        if ($email_data) {
            $_SESSION['pending_email_ajax'] = $email_data;
            $success = "Status updated to " . ucfirst($new_status) . " successfully! Email will be sent shortly.";
        } else {
            $success = "Status updated to " . ucfirst($new_status) . " successfully!";
        }
        
        // Redirect without sending email here
        header('Location: booking_details.php?id=' . $booking_id);
        exit();
    } else {
        $error = "Failed to update status.";
    }
}

// Include header after all potential redirects
include 'includes/header.php';
?>

<?php if (isset($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo $error; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<!-- Email sending script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if we have pending email to send
    <?php if (isset($_SESSION['pending_email_ajax'])): ?>
    var emailData = <?php echo json_encode($_SESSION['pending_email_ajax']); ?>;
    
    // Send email via AJAX
    fetch('send_status_email.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(emailData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Email sent successfully');
        } else {
            console.log('Email sending failed:', data.message);
        }
    })
    .catch(error => {
        console.log('Email sending error:', error);
    });
    
    <?php 
    unset($_SESSION['pending_email_ajax']);
    endif; 
    ?>
});
</script>

<!-- Rest of your booking details page content here -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Booking Details #<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></h4>
    <a href="bookings.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Bookings
    </a>
</div>

<!-- Add your existing booking details content here -->
<p>Status: <?php echo ucfirst($booking['status']); ?></p>
<p>Customer: <?php echo htmlspecialchars($booking['customer_name']); ?></p>
<p>Email: <?php echo htmlspecialchars($booking['customer_email']); ?></p>

<!-- Status change form -->
<form method="POST" action="">
    <select name="new_status" class="form-control mb-3">
        <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
        <option value="approved" <?php echo $booking['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
        <option value="rejected" <?php echo $booking['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
        <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
    </select>
    <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
</form>

<?php include 'includes/footer.php'; ?> 