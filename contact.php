<?php
require_once 'config/database.php';
$page_title = 'Contact Us';
include 'views/partials/header.php';
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Contact DriveNow</h1>
            <p class="lead text-muted mb-5">Get in touch with us for any inquiries, bookings, or support. We're here to help!</p>
            
            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Send us a Message</h5>
                            <form>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="name" class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="name" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="email" class="form-label">Email Address</label>
                                        <input type="email" class="form-control" id="email" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label for="phone" class="form-label">Phone Number</label>
                                        <input type="tel" class="form-control" id="phone">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label for="subject" class="form-label">Subject</label>
                                        <select class="form-select" id="subject">
                                            <option value="">Select a subject</option>
                                            <option value="booking">Booking Inquiry</option>
                                            <option value="support">Customer Support</option>
                                            <option value="feedback">Feedback</option>
                                            <option value="other">Other</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="message" class="form-label">Message</label>
                                    <textarea class="form-control" id="message" rows="5" required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane me-1"></i>Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Get in Touch</h5>
                            
                            <div class="mb-3">
                                <h6><i class="fas fa-phone text-primary me-2"></i>Phone</h6>
                                <p class="mb-0">+254721459378</p>
                                <p class="text-muted small">24/7 Customer Support</p>
                            </div>
                            
                            <div class="mb-3">
                                <h6><i class="fas fa-envelope text-primary me-2"></i>Email</h6>
                                <p class="mb-0">info@drivenow.co.ke</p>
                                <p class="text-muted small">We'll respond within 24 hours</p>
                            </div>
                            
                            <div class="mb-3">
                                <h6><i class="fas fa-map-marker-alt text-primary me-2"></i>Head Office</h6>
                                <p class="mb-0">123 Kenyatta Avenue<br>Nairobi, Kenya</p>
                            </div>
                            
                            <div class="mb-3">
                                <h6><i class="fas fa-clock text-primary me-2"></i>Business Hours</h6>
                                <p class="mb-0">Monday - Friday: 8:00 AM - 6:00 PM</p>
                                <p class="mb-0">Saturday: 9:00 AM - 4:00 PM</p>
                                <p class="mb-0">Sunday: 10:00 AM - 2:00 PM</p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-body">
                            <h5 class="card-title">Quick Actions</h5>
                            <div class="d-grid gap-2">
                                <a href="vehicles.php" class="btn btn-primary">
                                    <i class="fas fa-car me-1"></i>Browse Vehicles
                                </a>
                                <a href="locations.php" class="btn btn-outline-primary">
                                    <i class="fas fa-map-marker-alt me-1"></i>Find Locations
                                </a>
                                <a href="https://wa.me/254721459378" class="btn btn-success" target="_blank">
                                    <i class="fab fa-whatsapp me-1"></i>WhatsApp Us
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'views/partials/footer.php'; ?> 