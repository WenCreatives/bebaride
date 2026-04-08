<?php
require_once 'config/database.php';
$page_title = 'About Us';
include 'views/partials/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">About DriveNow</h1>
            
            <div class="row">
                <div class="col-lg-8">
                    <p class="lead">DriveNow is Kenya's premier car rental service, providing reliable, affordable, and convenient transportation solutions for all your travel needs.</p>
                    
                    <h3>Our Mission</h3>
                    <p>To provide exceptional car rental services that make transportation accessible, convenient, and affordable for everyone in Kenya.</p>
                    
                    <h3>Why Choose DriveNow?</h3>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Wide selection of well-maintained vehicles</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Competitive pricing with transparent fees</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>24/7 customer support</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Multiple convenient locations</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Easy online booking system</li>
                        <li class="mb-2"><i class="fas fa-check-circle text-success me-2"></i>Flexible rental periods</li>
                    </ul>
                    
                    <h3>Our Fleet</h3>
                    <p>From compact cars for city driving to SUVs for family adventures, we have the perfect vehicle for every occasion. All our vehicles are regularly serviced and maintained to ensure your safety and comfort.</p>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Quick Stats</h5>
                            <ul class="list-unstyled">
                                <li class="mb-2"><strong>Founded:</strong> 2020</li>
                                <li class="mb-2"><strong>Locations:</strong> Multiple cities in Kenya</li>
                                <li class="mb-2"><strong>Fleet Size:</strong> 100+ vehicles</li>
                                <li class="mb-2"><strong>Happy Customers:</strong> 5000+</li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-body">
                            <h5 class="card-title">Contact Us</h5>
                            <p class="card-text">Ready to rent? Get in touch with us today!</p>
                            <a href="contact.php" class="btn btn-primary">Contact Us</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/partials/footer.php'; ?> 