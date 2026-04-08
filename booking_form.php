<?php
require_once 'config/database.php';
require_once 'views/partials/header.php';

// Get vehicle details from URL parameters
$vehicle_id = isset($_GET['vehicle_id']) ? (int)$_GET['vehicle_id'] : 0;
$pickup_date = isset($_GET['pickup_date']) ? $_GET['pickup_date'] : '';
$return_date = isset($_GET['return_date']) ? $_GET['return_date'] : '';
$location_id = isset($_GET['location']) ? (int)$_GET['location'] : 0;

// Validate vehicle_id
if (!$vehicle_id) {
    header('Location: views/vehicles.php');
    exit;
}

// Get vehicle details
$stmt = $pdo->prepare("SELECT v.*, l.name AS location_name, l.address FROM vehicles v LEFT JOIN locations l ON v.location_id = l.id WHERE v.id = ? LIMIT 1");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch();

// Get the selected location details
$location_stmt = $pdo->prepare("SELECT * FROM locations WHERE id = ?");
$location_stmt->execute([$location_id]);
$selected_location = $location_stmt->fetch();

// Validate that the selected location exists
if (!$selected_location) {
    // If no location was selected or invalid location, use the vehicle's default location
    $selected_location = ['name' => $vehicle['location_name'], 'address' => $vehicle['address']];
}

if (!$vehicle) {
    header('Location: views/vehicles.php');
    exit;
}

// Calculate rental days
$days = 0;
if ($pickup_date && $return_date) {
    $pickup = new DateTime($pickup_date);
    $return = new DateTime($return_date);
    $interval = $pickup->diff($return);
    $days = $interval->days;
}

// Calculate total price
$total_price = $vehicle['price_per_day'] * $days;

// Get vehicle images
$images = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ?");
$images->execute([$vehicle_id]);
$vehicle_images = $images->fetchAll(PDO::FETCH_COLUMN);

// Get add-ons
$addons_stmt = $pdo->prepare("SELECT * FROM vehicle_addons WHERE is_active = 1");
$addons_stmt->execute();
$available_addons = $addons_stmt->fetchAll();
?>

<style>
.booking-container {
    max-width: 1200px;
    margin: 20px auto;
    padding: 0 15px;
}

@media (min-width: 768px) {
    .booking-container {
        margin: 40px auto;
        padding: 0 20px;
    }
}

.booking-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 30px;
    margin-top: 30px;
}

@media (min-width: 768px) {
    .booking-grid {
        grid-template-columns: 1fr 1fr;
        gap: 40px;
    }
}

.booking-form {
    background: #ffffff;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    border: 1px solid #e0e0e0;
}

.booking-form h3 {
    color: #333;
    margin-bottom: 20px;
    font-size: 20px;
    font-weight: 700;
}

@media (min-width: 768px) {
    .booking-form {
        padding: 30px;
    }
    
    .booking-form h3 {
        margin-bottom: 25px;
        font-size: 24px;
    }
}

.booking-summary {
    background: #ffffff;
    border-radius: 15px;
    padding: 20px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    border: 1px solid #e0e0e0;
    height: fit-content;
}

.booking-summary h3 {
    color: #333;
    margin-bottom: 20px;
    font-size: 20px;
    font-weight: 700;
}

@media (min-width: 768px) {
    .booking-summary {
        padding: 30px;
    }
    
    .booking-summary h3 {
        margin-bottom: 25px;
        font-size: 24px;
    }
}

.form-section {
    margin-bottom: 20px;
}

.form-section h3 {
    color: #333;
    margin-bottom: 12px;
    font-size: 16px;
    font-weight: 600;
}

@media (min-width: 768px) {
    .form-section {
        margin-bottom: 25px;
    }
    
    .form-section h3 {
        margin-bottom: 15px;
        font-size: 18px;
    }
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: #555;
}

.form-group input,
.form-group select,
.form-group textarea {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease;
}

@media (min-width: 768px) {
    .form-group input,
    .form-group select,
    .form-group textarea {
        padding: 12px 15px;
        font-size: 14px;
    }
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #1570ef;
    box-shadow: 0 0 0 3px rgba(21, 112, 239, 0.1);
}

.required {
    color: #e74c3c;
}

.vehicle-card {
    background: #f8f9fa;
    border-radius: 10px;
    padding: 15px;
    margin-bottom: 20px;
}

.vehicle-image {
    width: 60px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    margin-bottom: 10px;
    float: left;
    margin-right: 10px;
}

@media (min-width: 768px) {
    .vehicle-card {
        padding: 20px;
    }
    
    .vehicle-image {
        width: 80px;
        height: 80px;
        margin-bottom: 15px;
        margin-right: 15px;
    }
}

.vehicle-details h4 {
    color: #333;
    margin-bottom: 15px;
    font-weight: 600;
}

.vehicle-details .detail-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
    font-size: 14px;
}

.vehicle-details .detail-label {
    color: #666;
    font-weight: 500;
}

.vehicle-details .detail-value {
    color: #333;
    font-weight: 600;
}

.price-breakdown {
    border-top: 1px solid #eee;
    padding-top: 20px;
    margin-top: 20px;
}

.price-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}

.price-total {
    font-size: 20px;
    font-weight: 700;
    color: #1570ef;
    border-top: 2px solid #eee;
    padding-top: 10px;
    margin-top: 10px;
}

.submit-btn {
    background: #1570ef;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    width: 100%;
    transition: background-color 0.3s ease;
    min-height: 48px;
}

@media (min-width: 768px) {
    .submit-btn {
        padding: 15px 30px;
        font-size: 16px;
    }
}

.submit-btn:hover {
    background: #0d5bb8;
}

.addon-item {
    display: flex;
    align-items: center;
    margin-bottom: 10px;
    padding: 10px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.addon-item input[type="checkbox"] {
    margin-right: 10px;
    width: auto;
}

.addon-details {
    flex: 1;
}

.addon-name {
    font-weight: 500;
    margin-bottom: 5px;
}

.addon-price {
    color: #1570ef;
    font-weight: 600;
}

.addon-description {
    color: #666;
    font-size: 12px;
}

.rental-benefits {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.rental-benefits h4 {
    color: #333;
    margin-bottom: 15px;
    font-size: 16px;
    font-weight: 600;
}

.benefits-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.benefit-item {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 14px;
    color: #333;
}

.benefit-item i {
    font-size: 16px;
    flex-shrink: 0;
}

.benefit-item span {
    font-weight: 500;
}

@media (max-width: 768px) {
    .benefits-list {
        gap: 6px;
    }
    
    .benefit-item {
        font-size: 13px;
    }
    
    .benefit-item i {
        font-size: 14px;
    }
}
</style>

<div class="booking-container">
    <h1 style="font-size: 24px; margin-bottom: 20px; text-align: center;">Complete Your Booking</h1>
    
    <div class="booking-grid">
        <!-- Booking Summary -->
        <div class="booking-summary">
            <h3>Your Booking</h3>
            
            <div class="vehicle-card">
                <?php if (!empty($vehicle_images)): ?>
                    <img src="<?= htmlspecialchars($vehicle_images[0]) ?>" alt="<?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?>" class="vehicle-image">
                <?php endif; ?>
                
                <div class="vehicle-details">
                    <h4><?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?></h4>
                    <div class="detail-row">
                        <span class="detail-label">Car type:</span>
                        <span class="detail-value">Convertibles, Coupes, Hatchbacks, Minivans, Sedan, SUVs, Trucks, Wagons</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Address Rent Car:</span>
                        <span class="detail-value"><?= htmlspecialchars($selected_location['name'] ?? $vehicle['location_name'] ?? 'DriveNow Location') ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Date:</span>
                        <span class="detail-value"><?= date('d/m/Y, 12:00 AM', strtotime($pickup_date)) ?> - <?= date('d/m/Y, 11:59 PM', strtotime($return_date)) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Number of Date:</span>
                        <span class="detail-value"><?= $days ?></span>
                    </div>
                </div>
            </div>
            
            <div class="price-breakdown">
                <div class="price-row">
                    <span>Daily Rate:</span>
                    <span>KES <?= number_format($vehicle['price_per_day']) ?></span>
                </div>
                <div class="price-row">
                    <span>Duration:</span>
                    <span><?= $days ?> day(s)</span>
                </div>
                <div class="price-row">
                    <span>Subtotal:</span>
                    <span>KES <?= number_format($total_price) ?></span>
                </div>
                
                <div class="price-total">
                    <div class="price-row">
                        <span>Total:</span>
                        <span>KES <?= number_format($total_price) ?></span>
                    </div>
                </div>
            </div>
            
            <!-- Rental Benefits -->
            <?php
            // Get rental benefits from database
            $benefits_stmt = $pdo->prepare("SELECT * FROM rental_benefits WHERE is_active = 1 ORDER BY sort_order, name");
            $benefits_stmt->execute();
            $rental_benefits = $benefits_stmt->fetchAll();
            ?>
            
            <?php if (!empty($rental_benefits)): ?>
            <div class="rental-benefits">
                <h4>Rental Benefits</h4>
                <div class="benefits-list">
                    <?php foreach ($rental_benefits as $benefit): ?>
                        <div class="benefit-item">
                            <i class="<?= htmlspecialchars($benefit['icon']) ?> text-success"></i>
                            <span><?= htmlspecialchars($benefit['name']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Booking Form -->
        <div class="booking-form">
            <h3>Booking Submission</h3>
            <form action="process_booking.php" method="post" enctype="multipart/form-data">
                <input type="hidden" name="vehicle_id" value="<?= $vehicle_id ?>">
                <input type="hidden" name="pickup_date" value="<?= htmlspecialchars($pickup_date) ?>">
                <input type="hidden" name="return_date" value="<?= htmlspecialchars($return_date) ?>">
                <input type="hidden" name="location" value="<?= $location_id ?>">
                
                <!-- Personal Information -->
                <div class="form-section">
                    <h3>Personal Information</h3>
                    
                    <div class="form-group">
                        <label for="name">First Name <span class="required">*</span></label>
                        <input type="text" id="name" name="name" required placeholder="First Name">
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name <span class="required">*</span></label>
                        <input type="text" id="last_name" name="last_name" required placeholder="Last Name">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email <span class="required">*</span></label>
                        <input type="email" id="email" name="email" required placeholder="email@domain.com">
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone <span class="required">*</span></label>
                        <input type="tel" id="phone" name="phone" required placeholder="Your Phone">
                    </div>
                </div>
                
                <!-- Vehicle Add-ons -->
                <?php if (!empty($available_addons)): ?>
                <div class="form-section">
                    <h3>Additional Services</h3>
                    <?php foreach ($available_addons as $addon): ?>
                        <div class="addon-item">
                            <input type="checkbox" id="addon_<?= $addon['id'] ?>" name="addons[]" value="<?= $addon['id'] ?>">
                            <div class="addon-details">
                                <div class="addon-name"><?= htmlspecialchars($addon['name']) ?></div>
                                <div class="addon-price">
                                    KES <?= number_format($addon['price_per_day']) ?>/day
                                </div>
                                <div class="addon-description"><?= htmlspecialchars($addon['description']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                
                <!-- Payment Method -->
                <div class="form-section">
                    <h3>Payment Method</h3>
                    
                    <div class="form-group">
                        <label for="payment_method">Select Payment Method <span class="required">*</span></label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Choose payment method</option>
                            <option value="mpesa">M-Pesa</option>
                            <option value="counter">Counter Payment</option>
                        </select>
                    </div>
                </div>
                
                <!-- Driving License Upload -->
                <div class="form-section">
                    <h3>Driving License</h3>
                    
                    <div class="form-group">
                        <label for="driving_license">Upload Driving License <span class="required">*</span></label>
                        <input type="file" id="driving_license" name="driving_license" accept="image/*,.pdf" required>
                        <small style="color: #666;">Upload a clear image or PDF of your driving license</small>
                    </div>
                </div>
                
                <!-- Special Requirements -->
                <div class="form-section">
                    <h3>Special Requirements</h3>
                    
                    <div class="form-group">
                        <label for="special_requirements">Special Requirements</label>
                        <textarea id="special_requirements" name="special_requirements" rows="4" placeholder="Any special requirements or requests..."></textarea>
                    </div>
                </div>
                
                <button type="submit" class="submit-btn">Complete Booking</button>
            </form>
        </div>
    </div>
</div>

<?php include 'views/partials/footer.php'; ?>

<script>
// Improve booking form button responsiveness and prevent multiple submissions
document.addEventListener('DOMContentLoaded', function() {
    const bookingForm = document.querySelector('form[action="process_booking.php"]');
    const submitButton = document.querySelector('.submit-btn');
    
    if (bookingForm && submitButton) {
        bookingForm.addEventListener('submit', function(e) {
            // Prevent multiple submissions
            if (submitButton.disabled) {
                e.preventDefault();
                return;
            }
            
            // Validate required fields
            const requiredFields = bookingForm.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = '#dc3545';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Please fill in all required fields.');
                return;
            }
            
            // Disable button and show loading state
            submitButton.disabled = true;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
            submitButton.style.opacity = '0.7';
            
            // Re-enable button after 5 seconds as fallback
            setTimeout(function() {
                submitButton.disabled = false;
                submitButton.innerHTML = 'Complete Booking';
                submitButton.style.opacity = '1';
            }, 5000);
        });
    }
    
    // Improve all button responsiveness
    const allButtons = document.querySelectorAll('.btn, .submit-btn');
    allButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // Add visual feedback
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = 'scale(1)';
            }, 150);
        });
    });
    
    // File upload feedback
    const fileInput = document.getElementById('driving_license');
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            const fileName = this.files[0]?.name;
            if (fileName) {
                // Show selected file name
                const label = this.parentNode.querySelector('label');
                if (label) {
                    label.textContent = `Upload Driving License * (${fileName})`;
                }
            }
        });
    }
});
</script>