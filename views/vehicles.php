<?php
require_once '../config/database.php';
require_once 'partials/header.php';

$page_title = 'Our Vehicles';

// Get filter parameters
$location_filter = $_GET['location'] ?? '';
$type_filter = $_GET['type'] ?? '';
$search_filter = $_GET['search'] ?? '';
$min_price = $_GET['min_price'] ?? '';
$max_price = $_GET['max_price'] ?? '';

// Build query with filters - Group by vehicle characteristics to avoid duplicates
$query = "SELECT 
            v.make, v.model, v.year, v.type, v.price_per_day, v.seats, v.transmission, v.fuel_type, v.features, v.description,
            GROUP_CONCAT(DISTINCT l.name ORDER BY l.name SEPARATOR ', ') as location_names,
            GROUP_CONCAT(DISTINCT l.address ORDER BY l.name SEPARATOR ', ') as location_addresses,
            COUNT(DISTINCT l.id) as location_count,
            MIN(v.id) as vehicle_id,
            (SELECT image_path FROM vehicle_images WHERE vehicle_id = MIN(v.id) LIMIT 1) as image_path
          FROM vehicles v 
          LEFT JOIN locations l ON v.location_id = l.id 
          WHERE v.status = 'available'";

$params = [];

if ($location_filter) {
    $query .= " AND v.location_id = ?";
    $params[] = $location_filter;
}

if ($search_filter) {
    $query .= " AND (v.make LIKE ? OR v.model LIKE ? OR v.features LIKE ?)";
    $search_term = "%$search_filter%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($type_filter) {
    $query .= " AND v.type = ?";
    $params[] = $type_filter;
}

if ($min_price) {
    $query .= " AND v.price_per_day >= ?";
    $params[] = $min_price;
}

if ($max_price) {
    $query .= " AND v.price_per_day <= ?";
    $params[] = $max_price;
}

$query .= " GROUP BY v.make, v.model, v.year, v.type, v.price_per_day, v.seats, v.transmission, v.fuel_type, v.features, v.description
            ORDER BY MIN(v.created_at) DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

// Get locations for filter
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();

?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto text-center mb-5">
            <h1 class="display-4 fw-bold mb-4">Our Vehicle Fleet</h1>
            <p class="lead text-muted">Choose from our diverse range of well-maintained vehicles for your perfect journey.</p>
        </div>
    </div>
    
    <!-- Search and Filter Section -->
    <div class="card mb-4 border-0 shadow-sm" style="border-radius: 15px;">
        <div class="card-body p-4">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label for="location" class="form-label fw-semibold">Location</label>
                    <select class="form-select" id="location" name="location">
                        <option value="">All Locations</option>
                        <?php foreach ($locations as $location): ?>
                        <option value="<?php echo $location['id']; ?>" <?php echo $location_filter == $location['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($location['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="type" class="form-label fw-semibold">Vehicle Type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">All Types</option>
                        <option value="economy" <?php echo $type_filter === 'economy' ? 'selected' : ''; ?>>Economy</option>
                        <option value="compact" <?php echo $type_filter === 'compact' ? 'selected' : ''; ?>>Compact</option>
                        <option value="suv" <?php echo $type_filter === 'suv' ? 'selected' : ''; ?>>SUV</option>
                        <option value="luxury" <?php echo $type_filter === 'luxury' ? 'selected' : ''; ?>>Luxury</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label for="price_min" class="form-label fw-semibold">Min Price</label>
                    <input type="number" class="form-control" id="price_min" name="price_min" 
                           placeholder="KES" value="<?php echo htmlspecialchars($min_price); ?>">
                </div>
                
                <div class="col-md-2">
                    <label for="price_max" class="form-label fw-semibold">Max Price</label>
                    <input type="number" class="form-control" id="price_max" name="price_max" 
                           placeholder="KES" value="<?php echo htmlspecialchars($max_price); ?>">
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search me-2"></i>Filter
                        </button>
                    </div>
                </div>
            </form>
            
            <?php if ($pickup_date || $return_date): ?>
            <div class="mt-3 p-3 bg-light rounded">
                <h6 class="mb-2"><i class="fas fa-calendar me-2"></i>Rental Period:</h6>
                <div class="row">
                    <?php if ($pickup_date): ?>
                    <div class="col-md-6">
                        <small class="text-muted">Pick-up: <?php echo date('M j, Y g:i A', strtotime($pickup_date)); ?></small>
                    </div>
                    <?php endif; ?>
                    <?php if ($return_date): ?>
                    <div class="col-md-6">
                        <small class="text-muted">Return: <?php echo date('M j, Y g:i A', strtotime($return_date)); ?></small>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Results Summary -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h5 class="mb-0">
            <?php echo count($vehicles); ?> vehicle<?php echo count($vehicles) !== 1 ? 's' : ''; ?> found
            <?php if ($location_filter): ?>
                <?php 
                $selected_location = array_filter($locations, function($loc) use ($location_filter) {
                    return $loc['id'] == $location_filter;
                });
                if ($selected_location) {
                    $selected_location = reset($selected_location);
                    echo ' in ' . htmlspecialchars($selected_location['name']);
                }
                ?>
            <?php endif; ?>
        </h5>
        
        <?php if ($location_filter || $search_filter || $type_filter || $min_price || $max_price): ?>
        <a href="vehicles.php" class="btn btn-outline-secondary btn-sm">
            <i class="fas fa-times me-1"></i>Clear Filters
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Vehicle Grid -->
    <div class="row">
        <?php if (empty($vehicles)): ?>
        <div class="col-12">
            <div class="text-center py-5">
                <i class="fas fa-car fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No vehicles found</h5>
                <p class="text-muted">Try adjusting your search criteria or <a href="vehicles.php">browse all vehicles</a>.</p>
            </div>
        </div>
        <?php else: ?>
            <?php foreach ($vehicles as $vehicle): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="position-relative">
                        <?php if ($vehicle['image_path']): ?>
                            <?php if (strpos($vehicle['image_path'], 'http') === 0): ?>
                                <img src="<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>"
                                     style="height: 250px; object-fit: cover;">
                            <?php else: ?>
                            <img src="../<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
                                 class="card-img-top" alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>"
                                 style="height: 250px; object-fit: cover;">
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="card-img-top bg-light d-flex align-items-center justify-content-center" 
                                 style="height: 250px; background: linear-gradient(135deg, #f8fafc, #e2e8f0);">
                                <i class="fas fa-car fa-4x text-muted"></i>
                            </div>
                        <?php endif; ?>
                        <div class="position-absolute top-0 end-0 m-3">
                            <span class="badge bg-success px-3 py-2" style="border-radius: 20px;">Available</span>
                        </div>
                        <div class="position-absolute top-0 start-0 m-3">
                            <span class="badge bg-primary px-3 py-2" style="border-radius: 20px;">
                                <?php echo ucfirst($vehicle['type']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        <h5 class="card-title fw-bold"><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></h5>
                        <p class="card-text text-muted mb-2">
                            <i class="fas fa-calendar me-2"></i><?php echo htmlspecialchars($vehicle['year']); ?>
                            <i class="fas fa-map-marker-alt me-2 ms-3"></i><?php echo htmlspecialchars($vehicle['location_names']); ?>
                            <?php if ($vehicle['location_count'] > 1): ?>
                                <span class="badge bg-info ms-1"><?php echo $vehicle['location_count']; ?> locations</span>
                            <?php endif; ?>
                        </p>
                        <p class="card-text small text-muted mb-3"><?php echo htmlspecialchars(substr($vehicle['features'], 0, 80)); ?>...</p>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="h4 text-primary fw-bold mb-0">KES <?php echo number_format($vehicle['price_per_day']); ?></span>
                                <small class="text-muted">/day</small>
                            </div>
                            <a href="vehicle_details.php?id=<?php echo $vehicle['vehicle_id']; ?><?php echo $pickup_date ? '&pickup_date=' . urlencode($pickup_date) : ''; ?><?php echo $return_date ? '&return_date=' . urlencode($return_date) : ''; ?>" 
                               class="btn btn-primary px-4" style="border-radius: 25px;">
                                <i class="fas fa-calendar-check me-2"></i>Book Now
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    
    <!-- Call to Action -->
    <div class="row mt-5">
        <div class="col-lg-8 mx-auto">
            <div class="card bg-primary text-white text-center border-0" style="border-radius: 20px;">
                <div class="card-body p-5">
                    <h3 class="mb-3">Need Help Choosing?</h3>
                    <p class="lead mb-4">Our team is here to help you find the perfect vehicle for your needs.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="contact.php" class="btn btn-light btn-lg px-4" style="border-radius: 25px;">
                            <i class="fas fa-phone me-2"></i>Contact Us
                        </a>
                        <a href="https://wa.me/254721459378?text=Hello! I need help choosing a vehicle." 
                           target="_blank" class="btn btn-success btn-lg px-4" style="border-radius: 25px;">
                            <i class="fab fa-whatsapp me-2"></i>WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- WhatsApp Floating Button -->
<div class="whatsapp-float" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000;">
    <a href="https://wa.me/254721459378?text=Hello! I need assistance with car rental." 
       target="_blank" 
       class="btn btn-success rounded-circle shadow-lg d-flex align-items-center justify-content-center"
       style="width: 60px; height: 60px; background: #25D366; border: none; animation: pulse 2s infinite;"
       title="Chat with us on WhatsApp">
        <i class="fab fa-whatsapp fa-2x"></i>
    </a>
</div>

<style>
@keyframes pulse {
    0% {
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
    }
    70% {
        transform: scale(1.05);
        box-shadow: 0 0 0 10px rgba(37, 211, 102, 0);
    }
    100% {
        transform: scale(1);
        box-shadow: 0 0 0 0 rgba(37, 211, 102, 0);
    }
}

.whatsapp-float:hover a {
    transform: scale(1.1);
    transition: transform 0.3s ease;
}

.card {
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 30px rgba(0,0,0,0.15) !important;
}

.btn {
    transition: all 0.3s ease;
}

.btn:hover {
    transform: translateY(-2px);
}
</style>

<?php include 'partials/footer.php'; ?> 