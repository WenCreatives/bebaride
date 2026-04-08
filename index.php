<?php
require_once 'config/database.php';
require_once 'views/partials/header.php';

$page_title = 'Home';

// Get featured vehicles
$stmt = $pdo->query("SELECT v.*, l.name as location_name,
                     (SELECT image_path FROM vehicle_images WHERE vehicle_id = v.id LIMIT 1) as image_path
                     FROM vehicles v 
                     LEFT JOIN locations l ON v.location_id = l.id 
                     WHERE v.status = 'available'
                     ORDER BY v.created_at DESC 
                     LIMIT 6");
$featured_vehicles = $stmt->fetchAll();

// Get locations for dropdown
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();

// Get a random vehicle image for hero background
$stmt = $pdo->query("SELECT image_path FROM vehicle_images ORDER BY RAND() LIMIT 1");
$hero_image = $stmt->fetch();
$hero_bg = $hero_image ? $hero_image['image_path'] : 'https://images.unsplash.com/photo-1449824913935-59a10b8d2000?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=2070&q=80';

?>

<div class="container-fluid">
<!-- Hero Section with Exact GoTrip Design -->
<link rel="preload" as="image" href="https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=2000&q=60"/>
<section class="hero-section hero-live" style="background: linear-gradient(180deg, rgba(20, 30, 48, 0.35) 0%, rgba(36, 42, 56, 0.55) 100%), url('https://images.unsplash.com/photo-1506905925346-21bda4d32df4?auto=format&fit=crop&w=2000&q=60'); background-size: cover; background-position: center; min-height: 92vh; display: flex; align-items: center; position: relative; margin: 0; padding: 0; width: 100%; height: 92vh;">
    <div class="container" style="position: relative; z-index: 2;">
        <div class="row justify-content-center text-center">
            <div class="col-12">
                <h1 class="display-3 fw-bold text-white mb-3" style="font-size: 56px; font-weight: 700; line-height: 1.2; letter-spacing: -0.02em;">Find Next Place To Visit</h1>
                <p class="lead text-white mb-5" style="font-size: 20px; font-weight: 400; opacity: 0.9;">Discover amazing places at exclusive deals</p>
                
                <!-- Service Tabs - GoTrip Style -->
                <div class="d-flex justify-content-center mb-4 flex-wrap">
                    <div class="service-tabs" style="display: inline-flex; gap: 32px; flex-wrap: wrap; justify-content: center;">
                        <a href="#" class="service-tab active" style="color: white; text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">Car Rental</a>
                        <a href="vehicles.php" class="service-tab" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">Vehicle Booking</a>
                        <a href="mapbox_taxi_booking.php" class="service-tab" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">Taxi Booking</a>
                        <a href="vehicles.php?category=luxury" class="service-tab" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">Luxury Cars</a>
                        <a href="vehicles.php?category=suv" class="service-tab" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">SUV Rental</a>
                        <a href="vehicles.php?category=economy" class="service-tab" style="color: rgba(255,255,255,0.8); text-decoration: none; font-size: 16px; font-weight: 500; padding-bottom: 8px; border-bottom: 2px solid transparent; transition: all 0.3s;">Economy Cars</a>
                    </div>
                </div>
                
                <!-- Search Card - Exact GoTrip Style -->
                <div class="search-card" style="background: white; border-radius: 100px; padding: 8px 8px 8px 32px; max-width: 1140px; margin: 40px auto 0; box-shadow: 0 20px 40px rgba(0,0,0,0.15);">
                    <form action="vehicles.php" method="GET" class="d-flex align-items-center" style="gap: 0;">
                        <!-- Location -->
                        <div style="flex: 1; position: relative;">
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #051036; margin-bottom: 4px;">Pick-up Location</label>
                            <select name="location" style="border: none; outline: none; font-size: 14px; color: #697488; width: 100%; background: transparent; padding: 4px 0; cursor: pointer;">
                                <option value="">Select location</option>
                                <?php foreach ($locations as $location): ?>
                                <option value="<?php echo $location['id']; ?>"><?php echo htmlspecialchars($location['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Divider -->
                        <div style="width: 1px; height: 50px; background: #E7E8EC; margin: 0 24px;"></div>
                        
                        <!-- Pick-up - Drop-off Date -->
                        <div style="flex: 1; position: relative;">
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #051036; margin-bottom: 4px;">Pick-up Date</label>
                            <input type="datetime-local" name="pickup_date" value="<?php echo date('Y-m-d\TH:i', strtotime('+1 day')); ?>" style="border: none; outline: none; font-size: 14px; color: #697488; width: 100%; background: transparent; padding: 4px 0;">
                        </div>
                        
                        <!-- Divider -->
                        <div style="width: 1px; height: 50px; background: #E7E8EC; margin: 0 24px;"></div>
                        
                        <!-- Drop-off Date -->
                        <div style="flex: 1; position: relative;">
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #051036; margin-bottom: 4px;">Drop-off Date</label>
                            <input type="datetime-local" name="return_date" value="<?php echo date('Y-m-d\TH:i', strtotime('+3 days')); ?>" style="border: none; outline: none; font-size: 14px; color: #697488; width: 100%; background: transparent; padding: 4px 0;">
                        </div>
                        
                        <!-- Search Button -->
                        <button type="submit" style="background: #3554D1; color: white; border: none; border-radius: 50px; padding: 18px 40px; font-size: 15px; font-weight: 600; display: flex; align-items: center; gap: 8px; margin-left: 24px; cursor: pointer; transition: all 0.3s;">
                            <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M19 19L14.65 14.65M17 9C17 13.4183 13.4183 17 9 17C4.58172 17 1 13.4183 1 9C1 4.58172 4.58172 1 9 1C13.4183 1 17 4.58172 17 9Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            Search
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
/* Full-screen hero styles */
.hero-section {
    position: relative;
    margin: 0 !important;
    padding: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    overflow: hidden;
}

body {
    margin: 0 !important;
    padding: 0 !important;
    overflow-x: hidden;
}

.container-fluid {
    margin: 0 !important;
    padding: 0 !important;
    width: 100% !important;
}

/* GoTrip Hero Styles */
.service-tab:hover {
    color: white !important;
    border-bottom-color: white !important;
}

.service-tab.active {
    border-bottom-color: white !important;
}

.search-card {
    transition: transform 0.3s ease;
}

.search-card:hover {
    transform: translateY(-2px);
}

.search-card button:hover {
    background: #2844BA !important;
    transform: scale(1.02);
}

/* Responsive adjustments */
@media (max-width: 1200px) {
    .search-card {
        margin: 40px 20px 0;
    }
}

@media (max-width: 768px) {
    .hero-section h1 {
        font-size: 36px !important;
    }
    
    .hero-section p {
        font-size: 18px !important;
    }
    
    .service-tabs {
        gap: 16px !important;
    }
    
    .search-card {
        border-radius: 24px !important;
        padding: 20px !important;
    }
    
    .search-card form {
        flex-direction: column;
        gap: 16px !important;
    }
    
    .search-card > form > div[style*="width: 1px"] {
        display: none !important;
    }
    
    .search-card button {
        width: 100%;
        justify-content: center;
        margin-left: 0 !important;
        margin-top: 16px;
    }
}
</style>

<!-- Features Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Why Choose DriveNow?</h2>
                <p class="lead text-muted">We provide exceptional car rental services with a focus on quality, reliability, and customer satisfaction.</p>
            </div>
        </div>
        
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center p-4 border-0 shadow-sm" style="border-radius: 15px;">
                    <div class="card-body">
                        <div class="mb-3" style="color: #4f46e5;">
                            <i class="fas fa-shield-alt fa-4x"></i>
                        </div>
                        <h5 class="card-title fw-bold">Trusted & Secure</h5>
                        <p class="card-text text-muted">All our vehicles are regularly maintained and insured. Your safety is our top priority.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center p-4 border-0 shadow-sm" style="border-radius: 15px;">
                    <div class="card-body">
                        <div class="mb-3" style="color: #4f46e5;">
                            <i class="fas fa-clock fa-4x"></i>
                        </div>
                        <h5 class="card-title fw-bold">24/7 Support</h5>
                        <p class="card-text text-muted">Our customer support team is available round the clock to assist you with any queries or emergencies.</p>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-4">
                <div class="card h-100 text-center p-4 border-0 shadow-sm" style="border-radius: 15px;">
                    <div class="card-body">
                        <div class="mb-3" style="color: #4f46e5;">
                            <i class="fas fa-money-bill-wave fa-4x"></i>
                        </div>
                        <h5 class="card-title fw-bold">Best Prices</h5>
                        <p class="card-text text-muted">Competitive pricing with no hidden fees. Get the best value for your money with transparent pricing.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Featured Vehicles Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Featured Vehicles</h2>
                <p class="lead text-muted">Discover our most popular vehicles available for rent.</p>
            </div>
        </div>
        
        <div class="row">
            <?php foreach ($featured_vehicles as $vehicle): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100 border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
                    <div class="position-relative">
                        <?php if ($vehicle['image_path']): ?>
                            <?php if (strpos($vehicle['image_path'], 'http') === 0): ?>
                                <img src="<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
                                     class="card-img-top" alt="<?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?>"
                                     style="height: 250px; object-fit: cover;">
                            <?php else: ?>
                            <img src="<?php echo htmlspecialchars($vehicle['image_path']); ?>" 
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
                    </div>
                    <div class="card-body p-4">
                        <h5 class="card-title fw-bold"><?php echo htmlspecialchars($vehicle['make'] . ' ' . $vehicle['model']); ?></h5>
                        <p class="card-text text-muted mb-2">
                            <i class="fas fa-calendar me-2"></i><?php echo htmlspecialchars($vehicle['year']); ?>
                            <i class="fas fa-map-marker-alt me-2 ms-3"></i><?php echo htmlspecialchars($vehicle['location_name']); ?>
                        </p>
                        <p class="card-text small text-muted"><?php echo htmlspecialchars(substr($vehicle['features'], 0, 80)); ?>...</p>
                        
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
                        
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div>
                                <span class="h4 text-primary fw-bold mb-0">KES <?php echo number_format($vehicle['price_per_day']); ?></span>
                                <small class="text-muted">/day</small>
                            </div>
                            <a href="views/vehicle_details.php?id=<?php echo $vehicle['id']; ?>" 
                               class="btn btn-primary px-4" style="border-radius: 25px;">
                                <i class="fas fa-eye me-2"></i>View Details
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="text-center mt-5">
            <a href="vehicles.php" class="btn btn-primary btn-lg px-5" style="border-radius: 25px;">
                <i class="fas fa-car me-2"></i>View All Vehicles
            </a>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="py-5" style="background: linear-gradient(135deg, #4f46e5, #7c3aed);">
    <div class="container">
        <div class="row text-center text-white">
            <div class="col-lg-8 mx-auto">
                <h2 class="display-5 fw-bold mb-3">Ready to Hit the Road?</h2>
                <p class="lead mb-4">Book your perfect vehicle today and experience the freedom of driving with DriveNow.</p>
                <a href="vehicles.php" class="btn btn-light btn-lg px-5" style="border-radius: 25px; color: #4f46e5; font-weight: 600;">
                    <i class="fas fa-car me-2"></i>Start Your Journey
                </a>
            </div>
        </div>
    </div>
</section>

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

<script>
// Optional: rotate hero images (disabled to avoid reloading large images)
// const heroImages = [...];
</script>

<script>
</script>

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

.whatsapp-float:hover a {
    transform: scale(1.1);
    transition: transform 0.3s ease;
}

.hero-section {
    position: relative;
}

/* Remove or disable the ::before overlay that blocks buttons */
.hero-section::before {
    display: none !important;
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

<?php include 'views/partials/footer.php'; ?> 