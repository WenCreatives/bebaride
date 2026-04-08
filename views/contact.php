<?php
$page_title = 'Contact Us';
require_once 'partials/header.php';
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <h1 class="display-4 fw-bold text-center mb-5">Contact Us</h1>
            
            <div class="row mb-5">
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-phone fa-3x text-primary mb-3"></i>
                        <h5>Phone</h5>
                        <p>+254 721 459 378<br>+254 711 234 567</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-envelope fa-3x text-primary mb-3"></i>
                        <h5>Email</h5>
                        <p>info@drivenow.ke<br>support@drivenow.ke</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 text-center p-4">
                        <i class="fas fa-map-marker-alt fa-3x text-primary mb-3"></i>
                        <h5>Address</h5>
                        <p>Nairobi CBD<br>Kenya</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-body p-5">
                    <h3 class="mb-4">Send us a Message</h3>
                    <form>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Full Name</label>
                                    <input type="text" class="form-control" id="name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="phone">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="subject" class="form-label">Subject</label>
                                    <input type="text" class="form-control" id="subject" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" rows="5" required></textarea>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fas fa-paper-plane me-2"></i>Send Message
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="mt-5">
                <h3 class="mb-4">Business Hours</h3>
                <div class="row">
                    <div class="col-md-6">
                        <ul class="list-unstyled">
                            <li class="mb-2"><strong>Monday - Friday:</strong> 8:00 AM - 6:00 PM</li>
                            <li class="mb-2"><strong>Saturday:</strong> 9:00 AM - 4:00 PM</li>
                            <li class="mb-2"><strong>Sunday:</strong> 10:00 AM - 2:00 PM</li>
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Emergency Support:</strong> 24/7 available for existing bookings</p>
                        <p><strong>Emergency Hotline:</strong> +254 722 345 678</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?> 