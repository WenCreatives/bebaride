<!-- Footer -->
    <?php $isInViews = strpos($_SERVER['PHP_SELF'], 'views/') !== false; $prefix = $isInViews ? '../' : ''; ?>
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <h5><img src="<?php echo $prefix; ?>images/logos/drivenow_logo.png" alt="DriveNow Rentals Logo" style="height:40px; width:auto;"></h5>
                    <p>Your trusted car rental service in Kenya. We provide reliable, affordable, and convenient car rental solutions for all your transportation needs.</p>
                    <div class="d-flex gap-3">
                        <a href="#"><i class="fab fa-facebook fa-lg"></i></a>
                        <a href="#"><i class="fab fa-twitter fa-lg"></i></a>
                        <a href="#"><i class="fab fa-instagram fa-lg"></i></a>
                        <a href="#"><i class="fab fa-linkedin fa-lg"></i></a>
                    </div>
                </div>
                
                <div class="col-md-2 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo $prefix; ?>index.php">Home</a></li>
                        <li><a href="<?php echo $prefix; ?>vehicles.php">Vehicles</a></li>
                        <li><a href="<?php echo $prefix; ?>locations.php">Locations</a></li>
                        <li><a href="<?php echo $prefix; ?>about.php">About Us</a></li>
                        <li><a href="<?php echo $prefix; ?>contact.php">Contact</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5>Services</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Daily Rentals</a></li>
                        <li><a href="#">Weekly Rentals</a></li>
                        <li><a href="#">Monthly Rentals</a></li>
                        <li><a href="#">Corporate Rentals</a></li>
                        <li><a href="#">Airport Transfers</a></li>
                    </ul>
                </div>
                
                <div class="col-md-3 mb-4">
                    <h5>Contact Info</h5>
                    <ul class="list-unstyled">
                        <li><i class="fas fa-phone me-2"></i>+254 721 459 378</li>
                        <li><i class="fas fa-envelope me-2"></i>info@drivenow.ke</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i>Nairobi, Kenya</li>
                        <li><i class="fas fa-clock me-2"></i>24/7 Support</li>
                    </ul>
                </div>
            </div>
            
            <hr class="my-4">
            
            <!-- Payment Methods Section -->
            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <p class="mb-0">&copy; 2025 DriveNow. All rights reserved. | 
                        <a href="#" class="text-decoration-none me-2">Privacy Policy</a> | 
                        <a href="#" class="text-decoration-none">Terms of Service</a>
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <div class="payment-methods">
                        <span class="payment-label me-3">We Accept:</span>
                        <div class="payment-logos d-inline-flex align-items-center gap-3">
                            <!-- Visa -->
                            <div class="payment-logo">
                                <svg width="40" height="26" viewBox="0 0 40 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="40" height="26" rx="4" fill="white"/>
                                    <rect width="40" height="26" rx="4" stroke="#e5e7eb"/>
                                    <path d="M16.1 18.5L18.3 7.5H21.1L18.9 18.5H16.1ZM28.2 7.8C27.7 7.6 27 7.4 26.1 7.4C23.5 7.4 21.7 8.8 21.7 10.7C21.7 12.1 22.9 12.9 23.8 13.4C24.7 13.9 25 14.2 25 14.7C25 15.4 24.1 15.7 23.3 15.7C22.2 15.7 21.6 15.5 20.7 15.1L20.3 14.9L19.9 17.5C20.5 17.8 21.6 18 22.8 18C25.6 18 27.4 16.6 27.4 14.6C27.4 13.6 26.8 12.8 25.5 12.2C24.7 11.8 24.3 11.5 24.3 11C24.3 10.6 24.7 10.2 25.6 10.2C26.3 10.2 26.9 10.4 27.4 10.6L27.6 10.7L28 8.1C27.5 7.9 26.9 7.8 28.2 7.8ZM33.5 7.5H31.4C30.7 7.5 30.2 7.7 29.9 8.4L26 18.5H28.8L29.4 16.9H32.8L33.1 18.5H35.5L33.5 7.5ZM30.2 14.5L31.5 11L32.1 14.5H30.2ZM13.9 7.5L11.2 15.8L10.9 14.2C10.4 12.5 8.9 10.7 7.2 9.8L9.7 18.5H12.5L16.7 7.5H13.9Z" fill="#1434CB"/>
                                </svg>
                            </div>
                            
                            <!-- Mastercard -->
                            <div class="payment-logo">
                                <svg width="40" height="26" viewBox="0 0 40 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="40" height="26" rx="4" fill="white"/>
                                    <rect width="40" height="26" rx="4" stroke="#e5e7eb"/>
                                    <circle cx="15" cy="13" r="6" fill="#EB001B"/>
                                    <circle cx="25" cy="13" r="6" fill="#F79E1B"/>
                                    <path d="M20 8.5C21.2 9.5 22 11.2 22 13C22 14.8 21.2 16.5 20 17.5C18.8 16.5 18 14.8 18 13C18 11.2 18.8 9.5 20 8.5Z" fill="#FF5F00"/>
                                </svg>
                            </div>
                            
                            <!-- M-Pesa -->
                            <div class="payment-logo">
                                <svg width="40" height="26" viewBox="0 0 40 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="40" height="26" rx="4" fill="white"/>
                                    <rect width="40" height="26" rx="4" stroke="#e5e7eb"/>
                                    <text x="20" y="15" text-anchor="middle" fill="#00A651" font-family="Arial, sans-serif" font-size="10" font-weight="bold">M-PESA</text>
                                </svg>
                            </div>
                            
                            <!-- PayPal -->
                            <div class="payment-logo">
                                <svg width="40" height="26" viewBox="0 0 40 26" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect width="40" height="26" rx="4" fill="white"/>
                                    <rect width="40" height="26" rx="4" stroke="#e5e7eb"/>
                                    <path d="M12 8C12.5 8 15.5 8 15.5 8C17.5 8 19 9.5 19 11.5C19 13.5 17.5 15 15.5 15H14L13.5 18H11.5L12 8ZM22 11C22.5 11 25.5 11 25.5 11C27.5 11 29 12.5 29 14.5C29 16.5 27.5 18 25.5 18H24L23.5 21H21.5L22 11Z" fill="#0070BA"/>
                                    <path d="M22 11C22.5 11 25.5 11 25.5 11C27.5 11 29 12.5 29 14.5C29 16.5 27.5 18 25.5 18H24L23.5 21H21.5L22 11Z" fill="#003087"/>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            var alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                var bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
        
        // ===== On-load & On-scroll reveals (professional, lightweight) =====
        (function(){
            // Respect user preference
            var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (reduceMotion) return;
            
            // Mark items for reveal
            function markReveals(scope){
                var selectors = [
                    '.hero-section h1',
                    '.hero-section p',
                    '.service-tabs',
                    '.search-card',
                    '.card',
                    '.footer .col-md-4, .footer .col-md-2, .footer .col-md-3'
                ];
                selectors.forEach(function(sel){
                    scope.querySelectorAll(sel).forEach(function(el){
                        if(!el.classList.contains('reveal-init') && !el.classList.contains('reveal-visible')){
                            el.classList.add('reveal-init');
                        }
                    });
                });
            }
            
            markReveals(document);
            
            // Stagger hero immediately
            var heroItems = document.querySelectorAll('.hero-section h1, .hero-section p, .service-tabs, .search-card');
            heroItems.forEach(function(el, i){ el.setAttribute('data-reveal-delay', String(i)); });
            requestAnimationFrame(function(){
                heroItems.forEach(function(el){ el.classList.add('reveal-visible'); });
            });
            
            // Intersection Observer for scroll
            var io = new IntersectionObserver(function(entries){
                entries.forEach(function(entry){
                    if(entry.isIntersecting){
                        entry.target.classList.add('reveal-visible');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -10% 0px' });
            
            document.querySelectorAll('.reveal-init').forEach(function(el, idx){
                if(!el.closest('.hero-section')){ io.observe(el); }
            });
        })();
    </script>
</body>
</html> 