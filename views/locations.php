<?php
require_once '../config/database.php';
require_once 'partials/header.php';

$page_title = 'Locations';

// Get all locations
$stmt = $pdo->query("SELECT l.*, 
                     (SELECT COUNT(*) FROM vehicles WHERE location_id = l.id AND status = 'available') as available_vehicles
                     FROM locations l 
                     ORDER BY l.name");
$locations = $stmt->fetchAll();

?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto text-center mb-5">
            <h1 class="display-4 fw-bold mb-4">Our Locations</h1>
            <p class="lead text-muted">Find us at convenient locations across Kenya. Pick up your rental car from any of our branches.</p>
        </div>
    </div>
    
    <div class="row">
        <?php foreach ($locations as $location): ?>
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <h5 class="card-title"><?php echo htmlspecialchars($location['name']); ?></h5>
                        <span class="badge bg-primary"><?php echo $location['available_vehicles']; ?> vehicles</span>
                    </div>
                    
                    <p class="card-text text-muted mb-3">
                        <i class="fas fa-map-marker-alt me-2"></i>
                        <?php echo htmlspecialchars($location['address']); ?>
                    </p>
                    
                    <?php if ($location['map_url']): ?>
                    <div class="mb-3">
                        <iframe src="<?php echo htmlspecialchars($location['map_url']); ?>&output=embed" 
                                width="100%" height="200" style="border:0; border-radius: 8px;" 
                                allowfullscreen="" loading="lazy"></iframe>
                    </div>
                    <?php endif; ?>
                    
                    <div class="d-flex gap-2">
                        <?php if ($location['map_url']): ?>
                        <a href="<?php echo htmlspecialchars($location['map_url']); ?>" 
                           target="_blank" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-map me-1"></i>View Map
                        </a>
                        <?php endif; ?>
                        <a href="vehicles.php?location=<?php echo $location['id']; ?>" 
                           class="btn btn-primary btn-sm">
                            <i class="fas fa-car me-1"></i>View Vehicles
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <?php if (empty($locations)): ?>
    <div class="text-center py-5">
        <i class="fas fa-map-marker-alt fa-3x text-muted mb-3"></i>
        <h5 class="text-muted">No locations available</h5>
        <p class="text-muted">We're expanding our network. Check back soon for new locations!</p>
    </div>
    <?php endif; ?>
    
    <div class="row mt-5">
        <div class="col-lg-8 mx-auto">
            <div class="card bg-light">
                <div class="card-body text-center p-5">
                    <h3 class="mb-4">Need Help Finding Us?</h3>
                    <p class="lead mb-4">Our customer support team is here to help you find the most convenient pickup location.</p>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="contact.php" class="btn btn-primary">
                            <i class="fas fa-phone me-2"></i>Contact Support
                        </a>
                        <a href="vehicles.php" class="btn btn-outline-primary">
                            <i class="fas fa-car me-2"></i>Browse Vehicles
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?> 