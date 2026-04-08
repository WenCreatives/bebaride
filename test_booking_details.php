<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Bypass authentication for testing
// require_once 'admin/includes/auth_check.php';
require_once 'config/database.php';

$page_title = 'Booking Details - TEST';

// Handle session messages
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (isset($_SESSION['booking_update_success'])) {
    $success = $_SESSION['booking_update_success'];
    unset($_SESSION['booking_update_success']);
}

// Get booking ID
if (!isset($_GET['id'])) {
    echo "No booking ID provided";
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
    echo "Booking not found";
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    echo "<p>Processing status update...</p>";
    $new_status = $_POST['new_status'];
    
    // Simple status update without email
    $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
    $result = $stmt->execute([$new_status, $booking_id]);
    
    if ($result) {
        $success = "Status updated to " . ucfirst($new_status) . " successfully!";
        
        // Refresh booking data
        $booking = getBookingDetails($pdo, $booking_id);
        
        // Store success message in session and redirect
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['booking_update_success'] = $success;
        echo "<p>Redirecting to: test_booking_details.php?id=" . $booking_id . "</p>";
        header('Location: test_booking_details.php?id=' . $booking_id);
        exit();
    } else {
        $error = "Failed to update status.";
    }
}

// Get vehicle images
$stmt = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ? LIMIT 1");
$stmt->execute([$booking['vehicle_id']]);
$vehicle_image = $stmt->fetch();

echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<title>Test Booking Details</title>";
echo "<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>";
echo "</head>";
echo "<body>";
echo "<div class='container mt-4'>";

if (isset($error)) {
    echo "<div class='alert alert-danger'>$error</div>";
}

if (isset($success)) {
    echo "<div class='alert alert-success'>$success</div>";
}

echo "<h2>Booking Details #" . str_pad($booking['id'], 4, '0', STR_PAD_LEFT) . "</h2>";
echo "<p><strong>Customer:</strong> " . htmlspecialchars($booking['customer_name']) . "</p>";
echo "<p><strong>Status:</strong> " . ucfirst($booking['status']) . "</p>";

echo "<form method='POST'>";
echo "<div class='mb-3'>";
echo "<label for='new_status' class='form-label'>Change Status</label>";
echo "<select class='form-select' name='new_status' id='new_status'>";
echo "<option value='pending'" . ($booking['status'] === 'pending' ? ' selected' : '') . ">Pending</option>";
echo "<option value='approved'" . ($booking['status'] === 'approved' ? ' selected' : '') . ">Approved</option>";
echo "<option value='rejected'" . ($booking['status'] === 'rejected' ? ' selected' : '') . ">Rejected</option>";
echo "<option value='completed'" . ($booking['status'] === 'completed' ? ' selected' : '') . ">Completed</option>";
echo "</select>";
echo "</div>";
echo "<button type='submit' name='update_status' class='btn btn-primary'>Update Status</button>";
echo "</form>";

echo "</div>";
echo "</body>";
echo "</html>";
?> 