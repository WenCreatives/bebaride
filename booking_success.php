<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config/database.php';
require_once 'views/partials/header.php';

$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$booking_id) {
    header('Location: views/vehicles.php');
    exit;
}

// Get booking details
$stmt = $pdo->prepare("
    SELECT b.*, v.make, v.model, v.type, v.price_per_day, l.name as location_name
    FROM bookings b
    LEFT JOIN vehicles v ON b.vehicle_id = v.id
    LEFT JOIN locations l ON b.location_id = l.id
    WHERE b.id = ?
");
$stmt->execute([$booking_id]);
$booking = $stmt->fetch();

if (!$booking) {
    echo '<div style="text-align: center; padding: 50px; font-family: Arial, sans-serif;">';
    echo '<h1 style="color: #e74c3c;">Booking Not Found</h1>';
    echo '<p style="color: #666; font-size: 18px;">The booking you are looking for could not be found.</p>';
    echo '<p style="color: #666;">Booking ID: ' . $booking_id . '</p>';
    echo '<a href="views/vehicles.php" style="display: inline-block; background: #1570ef; color: white; padding: 12px 25px; text-decoration: none; border-radius: 8px; margin-top: 20px;">Browse Vehicles</a>';
    echo '</div>';
    exit;
}
?>



<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- Success Message -->
            <div class="text-center mb-5">
                <div class="mb-4">
                    <i class="fas fa-check-circle text-success" style="font-size: 4rem;"></i>
                </div>
                <h1 class="text-success mb-3">Booking Confirmed!</h1>
                <p class="lead text-muted">Thank you for choosing DriveNow. Your booking has been successfully confirmed.</p>
            </div>

            <!-- Booking Details Card -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Booking Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <!-- Left Column - Booking Information -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Booking Information</h6>
                            <div class="mb-2">
                                <strong>Booking ID:</strong> #<?= $booking['id'] ?>
                            </div>
                            <div class="mb-2">
                                <strong>Guest Name:</strong> <?= htmlspecialchars($booking['customer_name']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Email:</strong> <?= htmlspecialchars($booking['customer_email']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Phone:</strong> <?= htmlspecialchars($booking['customer_phone']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Status:</strong> 
                                <span class="badge bg-warning"><?= ucfirst($booking['status']) ?></span>
                            </div>
                        </div>
                        
                        <!-- Right Column - Vehicle Information -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Vehicle Information</h6>
                            <div class="mb-2">
                                <strong>Vehicle:</strong> <?= htmlspecialchars($booking['make'] . ' ' . $booking['model']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Type:</strong> <?= htmlspecialchars($booking['type']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Location:</strong> <?= htmlspecialchars($booking['location_name']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Pickup Date:</strong> <?= date('M j, Y', strtotime($booking['pickup_date'])) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Return Date:</strong> <?= date('M j, Y', strtotime($booking['return_date'])) ?>
                            </div>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <div class="row">
                        <!-- Payment Information -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Payment Information</h6>
                            <div class="mb-2">
                                <strong>Payment Method:</strong> <?= ucfirst($booking['payment_method']) ?>
                            </div>
                            <div class="mb-2">
                                <strong>Total Amount:</strong> 
                                <span class="text-success fw-bold">KES <?= number_format($booking['total_amount']) ?></span>
                            </div>
                        </div>
                        
                        <!-- Next Steps -->
                        <div class="col-md-6">
                            <h6 class="text-primary mb-3">Next Steps</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="fas fa-envelope text-primary me-2"></i>
                                    Check your email for confirmation
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-phone text-primary me-2"></i>
                                    We'll call you to confirm pickup details
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-id-card text-primary me-2"></i>
                                    Bring your driving license on pickup day
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="text-center mb-4">
                <a href="views/home.php" class="btn btn-primary me-3">
                    <i class="fas fa-home me-1"></i>Back to Home
                </a>
                <a href="views/vehicles.php" class="btn btn-outline-primary">
                    <i class="fas fa-car me-1"></i>Browse More Vehicles
                </a>
            </div>

            <!-- Need Help Section -->
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <h6>Need Help?</h6>
                    <p class="mb-2">Contact our customer support team:</p>
                    <p>
                        <i class="fas fa-phone text-primary me-2"></i>+254721459378
                        <span class="mx-3">|</span>
                        <i class="fas fa-envelope text-primary me-2"></i>info@drivenow.co.ke
                    </p>
                    <a href="https://wa.me/254721459378" class="btn btn-success btn-sm" target="_blank">
                        <i class="fab fa-whatsapp me-1"></i>WhatsApp Us
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/partials/footer.php'; ?> 