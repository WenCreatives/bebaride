<?php
require_once 'config/database.php';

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
            COUNT(DISTINCT l.id) as location_count,
            MIN(v.id) as vehicle_id,
            (SELECT image_path FROM vehicle_images WHERE vehicle_id = MIN(v.id) LIMIT 1) as image_path
          FROM vehicles v 
          LEFT JOIN locations l ON v.location_id = l.id 
          WHERE v.status = 'available'";

$params = [];

if (!empty($location_filter)) {
    $query .= " AND v.location_id = :location";
    $params['location'] = $location_filter;
}

if (!empty($type_filter)) {
    $query .= " AND v.type = :type";
    $params['type'] = $type_filter;
}

if (!empty($search_filter)) {
    $query .= " AND (v.make LIKE :search OR v.model LIKE :search OR v.type LIKE :search)";
    $params['search'] = '%' . $search_filter . '%';
}

if (!empty($min_price)) {
    $query .= " AND v.price_per_day >= :min_price";
    $params['min_price'] = $min_price;
}

if (!empty($max_price)) {
    $query .= " AND v.price_per_day <= :max_price";
    $params['max_price'] = $max_price;
}

$query .= " GROUP BY v.make, v.model, v.year, v.type, v.price_per_day, v.seats, v.transmission, v.fuel_type, v.features, v.description
            ORDER BY MIN(v.created_at) DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$vehicles = $stmt->fetchAll();

// Get locations for filter dropdown
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();

// Get vehicle types for filter
$stmt = $pdo->query("SELECT DISTINCT type FROM vehicles ORDER BY type");
$vehicle_types = $stmt->fetchAll();

include 'views/partials/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Our Vehicle Fleet</h1>
            
            <!-- Filters -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label">Location</label>
                            <select name="location" class="form-select">
                                <option value="">All Locations</option>
                                <?php foreach ($locations as $location): ?>
                                    <option value="<?php echo $location['id']; ?>" 
                                            <?php echo $location_filter == $location['id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($location['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="form-label">Vehicle Type</label>
                            <select name="type" class="form-select">
                                <option value="">All Types</option>
                                <?php foreach ($vehicle_types as $type): ?>
                                    <option value="<?php echo $type['type']; ?>" 
                                            <?php echo $type_filter == $type['type'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($type['type']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Min Price (KES)</label>
                            <input type="number" name="min_price" class="form-control" 
                                   value="<?php echo htmlspecialchars($min_price); ?>" placeholder="0">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Max Price (KES)</label>
                            <input type="number" name="max_price" class="form-control" 
                                   value="<?php echo htmlspecialchars($max_price); ?>" placeholder="10000">
                        </div>
                        
                        <div class="col-md-2">
                            <label class="form-label">Search</label>
                            <input type="text" name="search" class="form-control" 
                                   value="<?php echo htmlspecialchars($search_filter); ?>" placeholder="Make, Model...">
                        </div>
                        
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-filter me-1"></i>Apply Filters
                            </button>
                            <a href="vehicles.php" class="btn btn-outline-secondary">
                                <i class="fas fa-times me-1"></i>Clear Filters
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Results -->
            <div class="row">
                <?php if (empty($vehicles)): ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            No vehicles found matching your criteria. Please try different filters.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <?php if ($vehicle['image_path']): ?>
                                    <?php if (strpos($vehicle['image_path'], 'http') === 0): ?>
                                        <img src="<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
                                             class="card-img-top" style="height: 200px; object-fit: cover;"
                                             alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>">
                                    <?php else: ?>
                                    <img src="<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
                                         class="card-img-top" style="height: 200px; object-fit: cover;"
                                         alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>">
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="card-img-top d-flex align-items-center justify-content-center bg-light" 
                                         style="height: 200px;">
                                        <i class="fas fa-car fa-3x text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="card-body d-flex flex-column">
                                    <h5 class="card-title"><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></h5>
                                    <p class="card-text text-muted">
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($vehicle['type']); ?>
                                        <br>
                                        <i class="fas fa-map-marker-alt me-1"></i><?php echo htmlspecialchars($vehicle['location_names']); ?>
                                        <?php if ($vehicle['location_count'] > 1): ?>
                                            <span class="badge bg-info ms-1"><?php echo $vehicle['location_count']; ?> locations</span>
                                        <?php endif; ?>
                                        <br>
                                        <i class="fas fa-users me-1"></i><?php echo $vehicle['seats']; ?> Seats
                                        <br>
                                        <i class="fas fa-cog me-1"></i><?php echo htmlspecialchars($vehicle['transmission']); ?>
                                    </p>
                                    
                                    <!-- Professional Reviews Section -->
                                    <?php 
                                    // Sample review data - in production, this would come from database
                                    $sample_reviews = [
                                        ['rating' => 4.2, 'count' => 69],
                                        ['rating' => 4.6, 'count' => 83], 
                                        ['rating' => 5.0, 'count' => 75],
                                        ['rating' => 4.5, 'count' => 92],
                                        ['rating' => 4.8, 'count' => 56],
                                        ['rating' => 4.3, 'count' => 41]
                                    ];
                                    $review_data = $sample_reviews[array_rand($sample_reviews)];
                                    $rating = $review_data['rating'];
                                    $review_count = $review_data['count'];
                                    $full_stars = floor($rating);
                                    $half_star = ($rating - $full_stars) >= 0.5;
                                    ?>
                                    <div class="vehicle-reviews mb-3">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="star-rating">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php if ($i <= $full_stars): ?>
                                                        <i class="fas fa-star text-warning"></i>
                                                    <?php elseif ($i == $full_stars + 1 && $half_star): ?>
                                                        <i class="fas fa-star-half-alt text-warning"></i>
                                                    <?php else: ?>
                                                        <i class="far fa-star text-muted"></i>
                                                    <?php endif; ?>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="rating-score fw-bold text-dark"><?php echo number_format($rating, 1); ?></span>
                                            <span class="review-count text-muted small">(<?php echo $review_count; ?> reviews)</span>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-auto">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <strong class="text-primary fs-5">KES <?php echo number_format($vehicle['price_per_day']); ?>/day</strong>
                                        </div>
                                        <a href="views/vehicle_details.php?id=<?php echo $vehicle['vehicle_id']; ?>" 
                                           class="btn btn-primary w-100">
                                            <i class="fas fa-calendar-check me-1"></i>Book Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Pagination could be added here for large datasets -->
            <div class="row mt-4">
                <div class="col-12 text-center">
                    <p class="text-muted">Showing <?php echo count($vehicles); ?> vehicle(s)</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Professional Reviews Section Styling */
.vehicle-reviews {
    border-top: 1px solid #e5e7eb;
    padding-top: 12px;
    margin-top: 16px;
}

.star-rating {
    display: flex;
    gap: 2px;
}

.star-rating i {
    font-size: 14px;
    transition: all 0.2s ease;
}

.star-rating .fa-star {
    color: #fbbf24 !important;
}

.star-rating .fa-star-half-alt {
    color: #fbbf24 !important;
}

.star-rating .fa-star.text-muted {
    color: #d1d5db !important;
    opacity: 0.6;
}

.rating-score {
    font-size: 14px;
    color: #1f2937;
    margin-left: 4px;
}

.review-count {
    font-size: 13px;
    color: #6b7280;
    margin-left: 2px;
}

.vehicle-reviews:hover .star-rating i {
    transform: scale(1.1);
}

/* Enhanced card hover effects */
.card:hover .vehicle-reviews .star-rating i {
    color: #f59e0b !important;
}

.card:hover .vehicle-reviews .rating-score {
    color: #1f2937;
}

/* Review section responsive design */
@media (max-width: 768px) {
    .vehicle-reviews {
        text-align: center;
    }
    
    .star-rating {
        justify-content: center;
    }
}
</style>

<?php include 'views/partials/footer.php'; ?> 