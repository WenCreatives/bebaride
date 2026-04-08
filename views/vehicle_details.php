<?php
require_once '../config/database.php';
require_once '../includes/rental_validation.php';
require_once 'partials/header.php';
$page_title = 'Vehicle Details';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo '<div class="alert alert-danger">Vehicle not found.</div>';
    include 'partials/footer.php';
    exit;
}

$vehicle_id = $_GET['id'];

// Get the base vehicle information (using the first instance)
$stmt = $pdo->prepare("SELECT v.*, l.name AS location_name, l.address 
                       FROM vehicles v 
                       LEFT JOIN locations l ON v.location_id = l.id 
                       WHERE v.id = ? 
                       LIMIT 1");
$stmt->execute([$vehicle_id]);
$vehicle = $stmt->fetch();

// Get all locations where this vehicle is available
$stmt = $pdo->prepare("SELECT DISTINCT l.id, l.name, l.address
                       FROM vehicles v 
                       LEFT JOIN locations l ON v.location_id = l.id 
                       WHERE v.make = ? AND v.model = ? AND v.year = ? AND v.type = ? 
                       AND v.status = 'available'");
$stmt->execute([$vehicle['make'], $vehicle['model'], $vehicle['year'], $vehicle['type']]);
$available_locations = $stmt->fetchAll();

if (!$vehicle) {
    echo '<div class="alert alert-danger">Vehicle not found.</div>';
    include 'partials/footer.php';
    exit;
}

$images = $pdo->prepare("SELECT image_path FROM vehicle_images WHERE vehicle_id = ?");
$images->execute([$vehicle_id]);
$vehicle_images = $images->fetchAll(PDO::FETCH_COLUMN);

$success = $error = '';
if (isset($_GET['success'])) $success = 'Your booking was successful! Check your email for confirmation.';
if (isset($_GET['error'])) $error = htmlspecialchars($_GET['error']);
?>

<style>
.vehicle-details-container {
    background: #ffffff;
    border-radius: 20px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    overflow: hidden;
    margin: 40px 0;
}

.main-image {
    width: 100%;
    height: 400px;
    object-fit: cover;
    border-radius: 15px;
}

.thumbnail-gallery {
    display: flex;
    gap: 10px;
    margin-top: 15px;
}

.thumbnail {
    width: 80px;
    height: 60px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    border: 2px solid transparent;
    transition: all 0.3s ease;
}

.thumbnail.active {
    border-color: #1570ef;
}

.thumbnail:hover {
    transform: scale(1.05);
}

.booking-card {
    background: #ffffff;
    border-radius: 15px;
    padding: 25px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    border: 1px solid #e0e0e0;
}

.price-display {
    font-size: 24px;
    font-weight: 700;
    color: #1570ef;
    margin-bottom: 20px;
}

.rating-section {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 20px;
}

.star-icon {
    color: #ffc107;
    font-size: 18px;
}

.discount-badge {
    background: #1570ef;
    color: white;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    transform: rotate(-15deg);
    position: absolute;
    top: 15px;
    right: 15px;
}

.booking-form {
    background: #f8f9fa;
    border-radius: 12px;
    padding: 20px;
    margin-bottom: 20px;
}

.form-field {
    margin-bottom: 15px;
}

.form-field label {
    font-size: 14px;
    font-weight: 600;
    color: #333;
    margin-bottom: 5px;
    display: block;
}

.form-field input,
.form-field select {
    width: 100%;
    padding: 12px 15px;
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    font-size: 14px;
    transition: border-color 0.3s ease;
}

.form-field input:focus,
.form-field select:focus {
    outline: none;
    border-color: #1570ef;
}

.book-now-btn {
    background: #1570ef;
    color: white;
    border: none;
    padding: 15px 30px;
    border-radius: 25px;
    font-size: 16px;
    font-weight: 600;
    width: 100%;
    cursor: pointer;
    transition: all 0.3s ease;
}

.book-now-btn:hover {
    background: #0f5cd9;
    transform: translateY(-2px);
}

.user-profile {
    background: #ffffff;
    border-radius: 12px;
    padding: 20px;
    text-align: center;
    border: 1px solid #e0e0e0;
}

.user-avatar {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    margin: 0 auto 10px;
    background: #1570ef;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    font-weight: 600;
}

.benefits-section {
    background: #f8f9fa;
    padding: 20px;
    border-radius: 12px;
    margin-top: 20px;
}

.benefit-item {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
}

.benefit-icon {
    color: #28a745;
    font-size: 16px;
}

.rental-benefits-section {
    margin-top: 20px;
    padding: 20px;
    background: #f8f9fa;
    border-radius: 12px;
}

.benefits-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
}

.benefits-grid .benefit-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 0;
    font-size: 14px;
    font-weight: 500;
    color: #333;
}

.benefits-grid .benefit-icon {
    color: #28a745;
    font-size: 16px;
    flex-shrink: 0;
}

.about-car-section {
    margin-top: 20px;
    padding: 20px;
    background: white;
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.about-car-title {
    color: #333;
    margin-bottom: 15px;
    font-size: 18px;
    font-weight: 600;
}

.about-car-content p {
    color: #666;
    line-height: 1.6;
    margin-bottom: 12px;
}

.about-car-content p:last-child {
    margin-bottom: 0;
}

.vehicle-specs {
    display: flex;
    gap: 15px;
    margin: 20px 0;
    flex-wrap: wrap;
}

.spec-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 8px;
    min-width: 60px;
}

.spec-icon {
    font-size: 18px;
    color: #1570ef;
}

.spec-value {
    font-size: 12px;
    font-weight: 600;
    color: #333;
}

.spec-label {
    font-size: 10px;
    color: #666;
    text-align: center;
}

@media (max-width: 768px) {
    .vehicle-details-container {
        margin: 20px 0;
    }
    
    .main-image {
        height: 250px;
    }
    
    .thumbnail {
        width: 60px;
        height: 45px;
    }
}
</style>

<div class="container-fluid">
    <div class="vehicle-details-container">
        <div class="row g-0">
            <!-- Left Section: Vehicle Images -->
            <div class="col-lg-7 p-4">
                <div class="position-relative">
                    <?php if (count($vehicle_images) > 0): ?>
                        <!-- Main Image -->
                        <img id="mainImage" src="<?= strpos($vehicle_images[0], 'http') === 0 ? $vehicle_images[0] : '../' . $vehicle_images[0] ?>" 
                             class="main-image" alt="<?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?>">
                        
                        <!-- Discount Badge -->
                        <div class="discount-badge">-10%</div>
                        
                        <!-- Thumbnail Gallery -->
                        <div class="thumbnail-gallery">
                            <?php foreach ($vehicle_images as $i => $img): ?>
                                <img src="<?= strpos($img, 'http') === 0 ? $img : '../' . $img ?>" 
                                     class="thumbnail <?= $i === 0 ? 'active' : '' ?>" 
                                     onclick="changeMainImage(this, '<?= strpos($img, 'http') === 0 ? $img : '../' . $img ?>')"
                                     alt="Vehicle image <?= $i + 1 ?>">
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <img src="https://via.placeholder.com/600x400?text=No+Image" class="main-image" alt="No image">
                    <?php endif; ?>
                </div>
                
                <!-- Rental Benefits Section -->
                <?php
                // Get rental benefits from database
                $benefits_stmt = $pdo->prepare("SELECT * FROM rental_benefits WHERE is_active = 1 ORDER BY sort_order, name");
                $benefits_stmt->execute();
                $rental_benefits = $benefits_stmt->fetchAll();
                ?>
                
                <?php if (!empty($rental_benefits)): ?>
                <div class="rental-benefits-section">
                    <div class="benefits-grid">
                        <?php foreach ($rental_benefits as $benefit): ?>
                            <div class="benefit-item">
                                <i class="<?= htmlspecialchars($benefit['icon']) ?> benefit-icon"></i>
                                <span><?= htmlspecialchars($benefit['name']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- About This Car Section -->
                <div class="about-car-section">
                    <h4 class="about-car-title">About this car</h4>
                    <div class="about-car-content">
                        <p>
                            The <?= htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']) ?> is a reliable and comfortable vehicle perfect for your travel needs. 
                            This <?= htmlspecialchars($vehicle['type']) ?> features <?= $vehicle['seats'] ?> seats and <?= htmlspecialchars($vehicle['transmission']) ?> transmission, 
                            making it ideal for both city driving and longer journeys.
                        </p>
                        <p>
                            <?= htmlspecialchars($vehicle['description'] ?? 'This vehicle comes equipped with modern amenities including air conditioning, power steering, and safety features to ensure a comfortable and secure driving experience.') ?>
                        </p>
                        <?php if (!empty($vehicle['features'])): ?>
                            <p><strong>Key Features:</strong> <?= htmlspecialchars($vehicle['features']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Right Section: Booking Information -->
            <div class="col-lg-5 p-4">
                <!-- Price and Rating -->
                <div class="d-flex justify-content-between align-items-start mb-3">
                    <div class="price-display">
                        From: KES <?= number_format($vehicle['price_per_day'], 2) ?>/day
                    </div>
                    <div class="rating-section">
                        <i class="fas fa-star star-icon"></i>
                        <span>0 (No Review)</span>
                    </div>
                </div>
                
                <!-- Multiple Locations Badge -->
                <?php if (count($available_locations) > 1): ?>
                    <div class="alert alert-info mb-3" style="border-radius: 10px; border: none; background: #e3f2fd; color: #1976d2;">
                        <i class="fas fa-map-marker-alt me-2"></i>
                        Available in <?= count($available_locations) ?> locations
                    </div>
                <?php endif; ?>
                
                <!-- Vehicle Specifications -->
                <div class="vehicle-specs">
                    <div class="spec-item">
                        <i class="fas fa-users spec-icon"></i>
                        <span class="spec-value"><?= $vehicle['seats'] ?></span>
                        <span class="spec-label">Seats</span>
                    </div>
                    <div class="spec-item">
                        <i class="fas fa-cog spec-icon"></i>
                        <span class="spec-value"><?= strtoupper(substr($vehicle['transmission'], 0, 1)) ?></span>
                        <span class="spec-label">Trans</span>
                    </div>
                    <div class="spec-item">
                        <i class="fas fa-suitcase spec-icon"></i>
                        <span class="spec-value">4</span>
                        <span class="spec-label">Bags</span>
                    </div>
                    <div class="spec-item">
                        <i class="fas fa-car spec-icon"></i>
                        <span class="spec-value">4</span>
                        <span class="spec-label">Doors</span>
                    </div>
                </div>
                
                <!-- Booking Form -->
                <div class="booking-card">
                    <form action="../booking_form.php" method="get">
                        <input type="hidden" name="vehicle_id" value="<?= $vehicle['id'] ?>">
                        
                        <div class="form-field">
                            <label>Location</label>
                            <select name="location" class="form-control" required>
                                <option value="">Select location</option>
                                <?php foreach ($available_locations as $location): ?>
                                    <option value="<?= $location['id'] ?>" <?= ($location['id'] == $vehicle['location_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($location['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($available_locations) > 1): ?>
                                <small class="text-muted">This vehicle is available in <?= count($available_locations) ?> locations</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-field">
                            <label>Pick-up</label>
                            <input type="date" name="pickup_date" class="form-control" required>
                        </div>
                        
                        <div class="form-field">
                            <label>Drop-off</label>
                            <input type="date" name="return_date" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="book-now-btn">
                            Book now
                        </button>
                    </form>
                </div>
                
                <!-- User Profile -->
                <div class="user-profile">
                    <div class="user-avatar">
                        D
                    </div>
                    <div class="fw-bold">DriveNow</div>
                    <div class="text-muted small">Member Since 2022</div>
                </div>
            </div>
        </div>
    </div>
</div>



<script>
function changeMainImage(thumbnail, imageSrc) {
    // Update main image
    document.getElementById('mainImage').src = imageSrc;
    
    // Update active thumbnail
    document.querySelectorAll('.thumbnail').forEach(thumb => {
        thumb.classList.remove('active');
    });
    thumbnail.classList.add('active');
}

// Add date validation
document.addEventListener('DOMContentLoaded', function() {
    const pickupDate = document.querySelector('input[name="pickup_date"]');
    const returnDate = document.querySelector('input[name="return_date"]');
    
    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    pickupDate.min = today;
    returnDate.min = today;
    
    // Update return date minimum when pickup date changes
    pickupDate.addEventListener('change', function() {
        returnDate.min = this.value;
        if (returnDate.value && returnDate.value <= this.value) {
            returnDate.value = '';
        }
    });
});
</script> 