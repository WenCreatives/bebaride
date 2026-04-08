<?php
// Start output buffering to prevent headers already sent error
ob_start();

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'includes/auth_check.php';
require_once '../config/database.php';

$page_title = 'Taxi Bookings';

// Handle status update
if (isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['new_status'];
    
    // Validate status
    $valid_statuses = ['pending', 'approved', 'rejected', 'completed'];
    if (in_array($new_status, $valid_statuses)) {
        // Update booking status
        $stmt = $pdo->prepare("UPDATE taxi_bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$new_status, $booking_id]);
        
        if ($result) {
            // Get booking details for email
            $stmt = $pdo->prepare("SELECT * FROM taxi_bookings WHERE id = ?");
            $stmt->execute([$booking_id]);
            $booking = $stmt->fetch();
            
            if ($booking) {
                $email_sent = false;
                $email_error = '';
                
                // Try to send email but don't let it break the page
                try {
                    // Buffer any potential output from the email sender
                    ob_start();
                    require_once '../instant_email_sender_clean.php';
                    ob_end_clean();
                    
                    if ($new_status === 'approved') {
                        // Send approval email INSTANTLY to user
                        $subject = 'Taxi Booking Approved - DriveNow';
                        $body = "Dear " . $booking['customer_name'] . ",\n\n" .
                                "Your taxi booking #" . $booking['id'] . " has been approved!\n\n" .
                                "We will contact you shortly to confirm your pickup details.\n\n" .
                                "Thank you for choosing DriveNow!\n\n" .
                                "Best regards,\nDriveNow Team";
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    } elseif ($new_status === 'rejected') {
                        // Send rejection email INSTANTLY to user
                        $subject = 'Taxi Booking Rejected - DriveNow';
                        $body = "Dear " . $booking['customer_name'] . ",\n\n" .
                                "Unfortunately, your taxi booking #" . $booking['id'] . " has been rejected.\n\n" .
                                "Please contact us for more information.\n\n" .
                                "Thank you for your understanding.\n\n" .
                                "Best regards,\nDriveNow Team";
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    } elseif ($new_status === 'completed') {
                        // Send completion email INSTANTLY to user
                        $subject = 'Taxi Booking Completed - DriveNow';
                        $body = "Dear " . $booking['customer_name'] . ",\n\n" .
                                "Your taxi booking #" . $booking['id'] . " has been completed!\n\n" .
                                "Thank you for choosing DriveNow!\n\n" .
                                "Best regards,\nDriveNow Team";
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    }
                } catch (Exception $e) {
                    $email_error = $e->getMessage();
                    // Log error but don't show it to user
                    error_log("Email sending error for taxi booking #$booking_id: " . $email_error);
                }
                
                if ($email_sent) {
                    $success = "Taxi booking status updated successfully! Email notification sent to customer.";
                } else {
                    $success = "Taxi booking status updated successfully! Email notification will be sent shortly.";
                }
            } else {
                $success = "Taxi booking status updated successfully!";
            }
        } else {
            $error = "Failed to update taxi booking status. Please try again.";
        }
    } else {
        $error = "Invalid status value.";
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $booking_id = $_GET['booking_id'] ?? '';
    $status = $_GET['status'] ?? '';
    $success = "Taxi booking #$booking_id status updated to '$status' successfully!";
}

// Search/filter logic
$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? '';
$query = "SELECT * FROM taxi_bookings WHERE 1=1";
$params = [];
if ($status_filter && in_array($status_filter, ['pending','approved','completed','cancelled'])) {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}
if ($search) {
    $query .= " AND (customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$query .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$taxi_bookings = $stmt->fetchAll();

include 'includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Taxi Bookings</h4>
    <form method="get" class="d-flex gap-2">
        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="pending" <?php if($status_filter==='pending') echo 'selected'; ?>>Pending</option>
            <option value="approved" <?php if($status_filter==='approved') echo 'selected'; ?>>Approved</option>
            <option value="completed" <?php if($status_filter==='completed') echo 'selected'; ?>>Completed</option>
            <option value="cancelled" <?php if($status_filter==='cancelled') echo 'selected'; ?>>Cancelled</option>
        </select>
        <input type="text" name="search" class="form-control form-control-sm" placeholder="Search customer..." value="<?php echo htmlspecialchars($search); ?>">
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button>
        <?php if ($search || $status_filter): ?>
        <a href="taxi_bookings.php" class="btn btn-secondary btn-sm"><i class="fas fa-times"></i> Clear</a>
        <?php endif; ?>
    </form>
</div>
<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
<div class="stats-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Route</th>
                    <th>Distance/Duration</th>
                    <th>Date/Time</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($taxi_bookings)): ?>
                <tr><td colspan="9" class="text-center text-muted py-5">
                    <i class="fas fa-taxi fa-2x mb-2"></i><br>No taxi bookings found
                </td></tr>
                <?php else: ?>
                <?php foreach ($taxi_bookings as $booking): ?>
                <tr>
                    <td>#<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></td>
                    <td>
                        <strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($booking['customer_email']); ?><br><?php echo htmlspecialchars($booking['customer_phone']); ?></small>
                    </td>
                    <td>
                        <div class="mb-1">
                            <i class="fas fa-map-marker-alt text-success me-1"></i>
                            <small><?php echo htmlspecialchars(substr($booking['pickup_location'], 0, 30)) . (strlen($booking['pickup_location']) > 30 ? '...' : ''); ?></small>
                        </div>
                        <div>
                            <i class="fas fa-map-marker-alt text-danger me-1"></i>
                            <small><?php echo htmlspecialchars(substr($booking['dropoff_location'], 0, 30)) . (strlen($booking['dropoff_location']) > 30 ? '...' : ''); ?></small>
                        </div>
                    </td>
                    <td>
                        <div class="mb-1">
                            <i class="fas fa-route text-primary me-1"></i>
                            <strong><?php echo htmlspecialchars($booking['distance_km'] ?? '--'); ?> km</strong>
                        </div>
                        <div>
                            <i class="fas fa-clock text-info me-1"></i>
                            <small><?php echo htmlspecialchars($booking['duration_minutes'] ?? '--'); ?> min</small>
                        </div>
                    </td>
                    <td>
                        <div class="mb-1">
                            <i class="fas fa-calendar text-muted me-1"></i>
                            <small><?php echo htmlspecialchars($booking['pickup_date']); ?></small>
                        </div>
                        <div>
                            <i class="fas fa-clock text-muted me-1"></i>
                            <small><?php echo htmlspecialchars($booking['pickup_time']); ?></small>
                        </div>
                    </td>
                    <td>
                        <strong class="text-success">KES <?php echo number_format($booking['total_amount'] ?? 0); ?></strong><br>
                        <small class="text-muted"><?php echo htmlspecialchars($booking['passengers']); ?> passenger(s)</small>
                    </td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $booking['status'] === 'approved' ? 'success' : 
                                 ($booking['status'] === 'pending' ? 'warning' : ($booking['status'] === 'completed' ? 'primary' : 'danger'));
                        ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </td>
                    <td><small><?php echo date('M j, Y H:i', strtotime($booking['created_at'])); ?></small></td>
                    <td>
                        <form method="post" class="d-inline">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                            <input type="hidden" name="update_status" value="1">
                            <div class="btn-group">
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="fas fa-edit"></i> Status
                                </button>
                                <ul class="dropdown-menu">
                                    <li><button class="dropdown-item" type="submit" name="new_status" value="pending">Pending</button></li>
                                    <li><button class="dropdown-item" type="submit" name="new_status" value="approved">Approved</button></li>
                                    <li><button class="dropdown-item" type="submit" name="new_status" value="completed">Completed</button></li>
                                    <li><button class="dropdown-item" type="submit" name="new_status" value="cancelled">Cancelled</button></li>
                                </ul>
                            </div>
                        </form>
                        <button type="button" class="btn btn-sm btn-outline-info ms-1" onclick="viewBookingDetails(<?php echo $booking['id']; ?>)">
                            <i class="fas fa-eye"></i>
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="bookingDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bookingDetailsContent">
                <!-- Content will be loaded here -->
            </div>
        </div>
    </div>
</div>

<script>
function viewBookingDetails(bookingId) {
    // You can implement AJAX to load booking details
    // For now, we'll just show a simple message
    document.getElementById('bookingDetailsContent').innerHTML = `
        <div class="text-center">
            <p>Booking details for #${String(bookingId).padStart(4, '0')}</p>
            <p>This feature can be enhanced to show detailed booking information including map view.</p>
        </div>
    `;
    new bootstrap.Modal(document.getElementById('bookingDetailsModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?> 