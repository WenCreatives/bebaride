<?php
require_once 'config/database.php';

$page_title = 'Our Locations';

// Get all locations
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();

include 'views/partials/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Our Locations</h1>
            <p class="lead text-muted mb-5">Find DriveNow car rental locations across Kenya. We're here to serve you!</p>
            
            <div class="row">
                <?php if (empty($locations)): ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            No locations available at the moment. Please check back later.
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($locations as $location): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">
                                        <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                        <?php echo htmlspecialchars($location['name']); ?>
                                    </h5>
                                    
                                    <p class="card-text">
                                        <i class="fas fa-map me-1"></i>
                                        <?php echo htmlspecialchars($location['address']); ?>
                                    </p>
                                    
                                    <?php if (!empty($location['phone'])): ?>
                                        <p class="card-text">
                                            <i class="fas fa-phone me-1"></i>
                                            <a href="tel:<?php echo htmlspecialchars($location['phone']); ?>" 
                                               class="text-decoration-none">
                                                <?php echo htmlspecialchars($location['phone']); ?>
                                            </a>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (!empty($location['email'])): ?>
                                        <p class="card-text">
                                            <i class="fas fa-envelope me-1"></i>
                                            <a href="mailto:<?php echo htmlspecialchars($location['email']); ?>" 
                                               class="text-decoration-none">
                                                <?php echo htmlspecialchars($location['email']); ?>
                                            </a>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <div class="mt-auto">
                                        <div class="d-flex gap-2">
                                            <?php if (!empty($location['latitude']) && !empty($location['longitude'])): ?>
                                                <a href="https://www.openstreetmap.org/?mlat=<?php echo $location['latitude']; ?>&mlon=<?php echo $location['longitude']; ?>&zoom=15" 
                                                   target="_blank" class="btn btn-primary btn-sm">
                                                    <i class="fas fa-map me-1"></i>View on Map
                                                </a>
                                            <?php endif; ?>
                                            
                                            <a href="vehicles.php?location=<?php echo $location['id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-car me-1"></i>View Vehicles
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Map Section -->
            <?php if (!empty($locations)): ?>
                <div class="row mt-5">
                    <div class="col-12">
                        <h2 class="mb-4">Find Us on the Map</h2>
                        <div class="card">
                            <div class="card-body">
                                <div id="map" style="height: 400px; width: 100%;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (!empty($locations)): ?>
<!-- OpenStreetMap with Leaflet.js -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
    function initMap() {
        // Center map on Kenya
        const kenya = [ -1.286389, 36.817223 ];
        const map = L.map("map").setView(kenya, 7);
        
        // Add OpenStreetMap tiles
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 18
        }).addTo(map);

        // Add markers for each location
        <?php foreach ($locations as $location): ?>
            <?php if (!empty($location['latitude']) && !empty($location['longitude'])): ?>
                const marker<?php echo $location['id']; ?> = L.marker([<?php echo $location['latitude']; ?>, <?php echo $location['longitude']; ?>], {
                    title: "<?php echo htmlspecialchars($location['name']); ?>"
                }).addTo(map);

                const popup<?php echo $location['id']; ?> = L.popup({
                    maxWidth: 300
                }).setContent(`
                    <div>
                        <h6><?php echo htmlspecialchars($location['name']); ?></h6>
                        <p><?php echo htmlspecialchars($location['address']); ?></p>
                        <?php if (!empty($location['phone'])): ?>
                            <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($location['phone']); ?></p>
                        <?php endif; ?>
                        <a href="vehicles.php?location=<?php echo $location['id']; ?>" class="btn btn-primary btn-sm">
                            <i class="fas fa-car"></i> View Vehicles
                        </a>
                    </div>
                `);

                marker<?php echo $location['id']; ?>.bindPopup(popup<?php echo $location['id']; ?>);
            <?php endif; ?>
        <?php endforeach; ?>
    }
    
    // Initialize map when page loads
    document.addEventListener('DOMContentLoaded', function() {
        initMap();
    });
</script>
<?php endif; ?>

<?php include 'views/partials/footer.php'; ?> 