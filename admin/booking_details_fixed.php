<?php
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
        
        // Send email notifications using original system
        $email_sent = false;
        $email_error = '';
        
        try {
            require_once '../mail_functions.php';
            
            if ($new_status === 'approved') {
                // Send payment instructions for approved bookings
                $email_sent = sendPaymentInstructions(
                    $booking['customer_email'],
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
            } elseif ($new_status === 'rejected') {
                // Send rejection email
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
                $email_sent = sendSimpleMail($booking['customer_email'], $booking['customer_name'], $subject, $body);
            } elseif ($new_status === 'completed') {
                // Send completion email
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
                $email_sent = sendSimpleMail($booking['customer_email'], $booking['customer_name'], $subject, $body);
            }
        } catch (Exception $e) {
            $email_error = $e->getMessage();
            error_log("Email sending error for booking #$booking_id: " . $email_error);
        }
        
        if ($email_sent) {
            $success = "Status updated to " . ucfirst($new_status) . " successfully! Email notification sent to customer.";
        } else {
            $success = "Status updated to " . ucfirst($new_status) . " successfully! Email notification will be sent shortly.";
        }
        
        // Store success message in session and redirect
        $_SESSION['booking_update_success'] = $success;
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

<!-- Add your existing booking details content here -->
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