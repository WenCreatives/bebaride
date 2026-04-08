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
require_once '../mail_functions.php';

$page_title = 'Booking Management';

// Handle status update
if (isset($_POST['update_status'])) {
    $booking_id = $_POST['booking_id'];
    $new_status = $_POST['new_status'];
    $status_map = [
        'pending' => 'pending',
        'confirmed' => 'approved',
        'cancelled' => 'rejected'
    ];
    $db_status = isset($status_map[$new_status]) ? $status_map[$new_status] : $new_status;
    
    if (in_array($db_status, ['pending', 'approved', 'rejected', 'completed'])) {
        // Update the booking status
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$db_status, $booking_id]);
        
        if ($result) {
            // Fetch booking and vehicle details for email notifications
            $stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year FROM bookings b JOIN vehicles v ON b.vehicle_id = v.id WHERE b.id = ?");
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
                    
                    if ($db_status === 'approved') {
                        // Send payment instructions INSTANTLY to user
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
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    } elseif ($db_status === 'rejected') {
                        // Send rejection email INSTANTLY to user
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
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    } elseif ($db_status === 'completed') {
                        // Send completion email INSTANTLY to user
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
                        $email_sent = sendInstantStatusNotification($booking['customer_email'], $booking['customer_name'], $subject, $body);
                    }
                } catch (Exception $e) {
                    $email_error = $e->getMessage();
                    // Log error but don't show it to user
                    error_log("Email sending error for booking #$booking_id: " . $email_error);
                }
                
                if ($email_sent) {
                    $success = "Booking status updated successfully! Email notification sent to customer.";
                } else {
                    $success = "Booking status updated successfully! Email notification will be sent shortly.";
                }
            } else {
                $success = "Booking status updated successfully!";
            }
        } else {
            $error = "Failed to update booking status. Please try again.";
        }
    } else {
        $error = "Invalid status value.";
    }
}

// Check for success message from redirect
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $booking_id = $_GET['booking_id'] ?? '';
    $status = $_GET['status'] ?? '';
    $success = "Booking #$booking_id status updated to '$status' successfully!";
}

// Get filter parameters
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';

// Build query with filters
$query = "SELECT b.*, v.make, v.model, v.year, l.name as location_name 
          FROM bookings b 
          JOIN vehicles v ON b.vehicle_id = v.id 
          JOIN locations l ON v.location_id = l.id 
          WHERE 1=1";

$params = [];

if ($status_filter) {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $query .= " AND (b.customer_name LIKE ? OR b.customer_email LIKE ? OR b.customer_phone LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY b.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

include 'includes/header.php';
?>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo $success; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Booking Management</h4>
    <div class="d-flex gap-2">
        <form method="GET" class="d-flex gap-2">
            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Status</option>
                <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            <input type="text" name="search" class="form-control form-control-sm" 
                   placeholder="Search customer..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-search"></i>
            </button>
            <?php if ($status_filter || $search): ?>
            <a href="bookings.php" class="btn btn-secondary btn-sm">
                <i class="fas fa-times"></i> Clear
            </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<div class="stats-card">
    <div class="table-responsive">
        <table class="table table-hover">
            <thead class="table-light">
                <tr>
                    <th>Booking ID</th>
                    <th>Customer</th>
                    <th>Vehicle</th>
                    <th>Dates</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                <tr>
                    <td>
                        <strong>#<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></strong><br>
                        <small class="text-muted"><?php echo date('M j, Y', strtotime($booking['created_at'])); ?></small>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($booking['customer_name']); ?></strong><br>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($booking['customer_email']); ?><br>
                            <?php echo htmlspecialchars($booking['customer_phone']); ?>
                        </small>
                    </td>
                    <td>
                        <strong><?php echo htmlspecialchars($booking['make'] . ' ' . $booking['model']); ?></strong><br>
                        <small class="text-muted">
                            <?php echo htmlspecialchars($booking['year']); ?> • <?php echo htmlspecialchars($booking['location_name']); ?>
                        </small>
                    </td>
                    <td>
                        <strong><?php echo date('M j', strtotime($booking['pickup_date'])); ?> - <?php echo date('M j, Y', strtotime($booking['return_date'])); ?></strong><br>
                        <small class="text-muted">
                            <?php 
                            $days = (strtotime($booking['return_date']) - strtotime($booking['pickup_date'])) / (60 * 60 * 24) + 1;
                            echo $days . ' day' . ($days > 1 ? 's' : '');
                            ?>
                        </small>
                    </td>
                    <td>
                        <strong>KES <?php echo number_format($booking['total_amount']); ?></strong>
                    </td>
                    <td>
                        <span class="badge bg-<?php 
                            echo $booking['status'] === 'approved' ? 'success' : 
                                 ($booking['status'] === 'pending' ? 'warning' : 'danger'); 
                        ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </td>
                    <td>
                        <div class="btn-group" role="group">
                            <a href="booking_details.php?id=<?php echo $booking['id']; ?>" 
                               class="btn btn-sm btn-outline-primary" title="View Details">
                                <i class="fas fa-eye"></i>
                            </a>
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" 
                                        data-bs-toggle="dropdown" title="Change Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $booking['id']; ?>, 'pending')">
                                        <i class="fas fa-clock text-warning me-2"></i>Pending
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $booking['id']; ?>, 'approved')">
                                        <i class="fas fa-check text-success me-2"></i>Confirmed
                                    </a></li>
                                    <li><a class="dropdown-item" href="#" onclick="updateStatus(<?php echo $booking['id']; ?>, 'rejected')">
                                        <i class="fas fa-times text-danger me-2"></i>Cancelled
                                    </a></li>
                                </ul>
                            </div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (empty($bookings)): ?>
<div class="text-center py-5">
    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
    <h5 class="text-muted">No bookings found</h5>
    <p class="text-muted">
        <?php if ($status_filter || $search): ?>
            Try adjusting your filters or search criteria.
        <?php else: ?>
            Bookings will appear here once customers make reservations.
        <?php endif; ?>
    </p>
</div>
<?php endif; ?>

<!-- Status Update Form (Hidden) -->
<form method="POST" id="statusForm" style="display: none;">
    <input type="hidden" name="booking_id" id="statusBookingId">
    <input type="hidden" name="new_status" id="statusNewStatus">
    <input type="hidden" name="update_status" value="1">
</form>

<script>
function updateStatus(bookingId, newStatus) {
    if (confirm(`Are you sure you want to change the booking status to "${newStatus}"?`)) {
        document.getElementById('statusBookingId').value = bookingId;
        document.getElementById('statusNewStatus').value = newStatus;
        document.getElementById('statusForm').submit();
    }
}
</script>

<?php include 'includes/footer.php'; ?> 