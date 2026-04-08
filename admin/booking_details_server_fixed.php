<?php
// Server-specific booking details with enhanced error handling
// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Start session at the very beginning
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log any errors to a file for debugging
function logError($message) {
    error_log("DriveNow Error: " . $message . " - " . date('Y-m-d H:i:s') . "\n", 3, 'debug_errors.log');
}

try {
    require_once 'includes/auth_check.php';
} catch (Exception $e) {
    logError("Auth check failed: " . $e->getMessage());
    die("Authentication failed. Please log in again.");
}

try {
    require_once '../config/database.php';
} catch (Exception $e) {
    logError("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please contact administrator.");
}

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
    try {
        $stmt = $pdo->prepare("SELECT b.*, v.make, v.model, v.year, v.type, v.features, v.price_per_day,
                               l.name as location_name, l.address as location_address, l.map_url
                               FROM bookings b 
                               JOIN vehicles v ON b.vehicle_id = v.id 
                               JOIN locations l ON v.location_id = l.id 
                               WHERE b.id = ?");
        $stmt->execute([$booking_id]);
        return $stmt->fetch();
    } catch (Exception $e) {
        logError("Failed to get booking details: " . $e->getMessage());
        return false;
    }
}

$booking = getBookingDetails($pdo, $booking_id);

if (!$booking) {
    logError("Booking not found: ID " . $booking_id);
    header('Location: bookings.php');
    exit();
}

// Handle status update
if (isset($_POST['update_status'])) {
    try {
        $new_status = $_POST['new_status'];
        
        // Validate status
        $valid_statuses = ['pending', 'approved', 'rejected', 'completed'];
        if (!in_array($new_status, $valid_statuses)) {
            throw new Exception("Invalid status: " . $new_status);
        }
        
        // Simple status update without email
        $stmt = $pdo->prepare("UPDATE bookings SET status = ?, updated_at = NOW() WHERE id = ?");
        $result = $stmt->execute([$new_status, $booking_id]);
        
        if ($result) {
            $success = "Status updated to " . ucfirst($new_status) . " successfully!";
            
            // Refresh booking data
            $booking = getBookingDetails($pdo, $booking_id);
            
            // Store success message in session and redirect
            $_SESSION['booking_update_success'] = $success;
            
            // Clear any output buffers before redirect
            while (ob_get_level()) {
                ob_end_clean();
            }
            
            header('Location: booking_details.php?id=' . $booking_id);
            exit();
        } else {
            throw new Exception("Database update failed");
        }
    } catch (Exception $e) {
        logError("Status update failed: " . $e->getMessage());
        $error = "Failed to update status: " . $e->getMessage();
    }
}

// Get vehicle images
try {
    $stmt = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ? LIMIT 1");
    $stmt->execute([$booking['vehicle_id']]);
    $vehicle_image = $stmt->fetch();
} catch (Exception $e) {
    logError("Failed to get vehicle image: " . $e->getMessage());
    $vehicle_image = false;
}

// Include header after all potential redirects and errors
try {
    include 'includes/header.php';
} catch (Exception $e) {
    logError("Header include failed: " . $e->getMessage());
    die("Failed to load page header. Please contact administrator.");
}
?>

<?php if (isset($error)): ?>
<div class="alert alert-danger alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($error); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<?php if (isset($success)): ?>
<div class="alert alert-success alert-dismissible fade show" role="alert">
    <?php echo htmlspecialchars($success); ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4>Booking Details #<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></h4>
    <a href="bookings.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Bookings
    </a>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="stats-card p-4 mb-4">
            <h5>Customer Information</h5>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['customer_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['customer_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($booking['customer_phone']); ?></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Booking Date:</strong> <?php echo date('M j, Y g:i A', strtotime($booking['created_at'])); ?></p>
                    <p><strong>Status:</strong> 
                        <span class="badge bg-<?php 
                            echo $booking['status'] === 'approved' ? 'success' : 
                                 ($booking['status'] === 'pending' ? 'warning' : 
                                 ($booking['status'] === 'rejected' ? 'danger' : 
                                 ($booking['status'] === 'completed' ? 'info' : 'secondary'))); 
                        ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
        
        <div class="stats-card p-4 mb-4">
            <h5>Vehicle Information</h5>
            <div class="row">
                <div class="col-md-3">
                    <?php if ($vehicle_image): ?>
                        <?php if (strpos($vehicle_image['image_path'], 'http') === 0): ?>
                            <img src="<?php echo htmlspecialchars($vehicle_image['image_path']); ?>" 
                                 alt="Vehicle" class="img-fluid rounded">
                        <?php else: ?>
                        <img src="../<?php echo htmlspecialchars($vehicle_image['image_path']); ?>" 
                             alt="Vehicle" class="img-fluid rounded">
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center rounded" 
                             style="height: 150px;">
                            <i class="fas fa-car fa-3x text-muted"></i>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-9">
                    <h6><?php echo htmlspecialchars($booking['make'] . ' ' . $booking['model']); ?></h6>
                    <p><strong>Year:</strong> <?php echo htmlspecialchars($booking['year']); ?></p>
                    <p><strong>Type:</strong> <?php echo htmlspecialchars(ucfirst($booking['type'])); ?></p>
                    <p><strong>Features:</strong> <?php echo htmlspecialchars($booking['features']); ?></p>
                    <p><strong>Price per Day:</strong> KES <?php echo number_format($booking['price_per_day']); ?></p>
                </div>
            </div>
        </div>
        
        <div class="stats-card p-4 mb-4">
            <h5>Booking Details</h5>
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Start Date:</strong> <?php echo date('M j, Y', strtotime($booking['pickup_date'])); ?></p>
                    <p><strong>End Date:</strong> <?php echo date('M j, Y', strtotime($booking['return_date'])); ?></p>
                    <p><strong>Duration:</strong> 
                        <?php 
                        $days = (strtotime($booking['return_date']) - strtotime($booking['pickup_date'])) / (60 * 60 * 24) + 1;
                        echo $days . ' day' . ($days > 1 ? 's' : '');
                        ?>
                    </p>
                </div>
                <div class="col-md-6">
                    <p><strong>Pickup Location:</strong> <?php echo htmlspecialchars($booking['location_name']); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($booking['location_address']); ?></p>
                    <p><strong>Total Amount:</strong> <span class="h5 text-success">KES <?php echo number_format($booking['total_amount']); ?></span></p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="stats-card p-4 mb-4">
            <h5>Actions</h5>
            <form method="POST">
                <div class="mb-3">
                    <label for="new_status" class="form-label">Change Status</label>
                    <select class="form-select" name="new_status" id="new_status">
                        <option value="pending" <?php echo $booking['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="approved" <?php echo $booking['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                        <option value="rejected" <?php echo $booking['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                        <option value="completed" <?php echo $booking['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    </select>
                </div>
                <button type="submit" name="update_status" class="btn btn-primary w-100">
                    <i class="fas fa-save me-2"></i>Update Status
                </button>
            </form>
        </div>
        
        <div class="stats-card p-4">
            <h5>Driving License</h5>
            <?php if ($booking['license_path']): ?>
                <div class="text-center">
                    <img src="../<?php echo htmlspecialchars($booking['license_path']); ?>" 
                         alt="Driving License" class="img-fluid rounded mb-3" style="max-height: 200px;">
                    <div class="d-grid gap-2">
                        <a href="../<?php echo htmlspecialchars($booking['license_path']); ?>" 
                           target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-eye me-2"></i>View Full Size
                        </a>
                        <a href="../<?php echo htmlspecialchars($booking['license_path']); ?>" 
                           download class="btn btn-outline-success">
                            <i class="fas fa-download me-2"></i>Download
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="text-center text-muted">
                    <i class="fas fa-id-card fa-3x mb-3"></i>
                    <p>No license uploaded</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php 
try {
    include 'includes/footer.php';
} catch (Exception $e) {
    logError("Footer include failed: " . $e->getMessage());
    echo "</body></html>";
}
?> 