<?php
$page_title = 'About Us';
require_once 'partials/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="display-4 fw-bold text-center mb-5">About DriveNow</h1>
            
            <div class="card mb-5">
                <div class="card-body p-5">
                    <h3 class="mb-4">Our Story</h3>
                    <p class="lead">DriveNow was founded with a simple mission: to provide reliable, affordable, and convenient car rental services to everyone in Kenya. Since our inception, we have been committed to making transportation accessible and hassle-free for our customers.</p>
                    
                    <p>What started as a small car rental business has grown into one of Kenya's most trusted car rental services. We pride ourselves on our diverse fleet of well-maintained vehicles, competitive pricing, and exceptional customer service.</p>
                </div>
            </div>
            
            <div class="row mb-5">
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-eye fa-3x text-primary mb-3"></i>
                        <h5>Our Vision</h5>
                        <p>To be the leading car rental service in Kenya, providing exceptional mobility solutions that exceed customer expectations.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-bullseye fa-3x text-primary mb-3"></i>
                        <h5>Our Mission</h5>
                        <p>To provide reliable, affordable, and convenient car rental services while maintaining the highest standards of safety and customer satisfaction.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-heart fa-3x text-primary mb-3"></i>
                        <h5>Our Values</h5>
                        <p>Integrity, reliability, customer focus, innovation, and commitment to excellence in everything we do.</p>
                    </div>
                </div>
            </div>
            
            <div class="card mb-5">
                <div class="card-body p-5">
                    <h3 class="mb-4">Why Choose Us?</h3>
                    <div class="row">
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Wide range of vehicles</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Competitive pricing</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>24/7 customer support</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Easy booking process</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Well-maintained vehicles</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Flexible rental terms</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Multiple pickup locations</li>
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Transparent pricing</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center">
                <h3 class="mb-4">Ready to Experience DriveNow?</h3>
                <a href="vehicles.php" class="btn btn-primary btn-lg me-3">
                    <i class="fas fa-car me-2"></i>Browse Vehicles
                </a>
                <a href="contact.php" class="btn btn-outline-primary btn-lg">
                    <i class="fas fa-phone me-2"></i>Contact Us
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?> 