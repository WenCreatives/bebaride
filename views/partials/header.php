<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>DriveNow - Car Rental Service</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://images.unsplash.com" crossorigin>
    <link rel="preconnect" href="https://images.pexels.com" crossorigin>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-blue: #1570ef;
            --secondary-blue: #3b82f6;
            --hover-blue: #2563eb;
            --text-dark: #101828;
            --text-gray: #475467;
            --text-light: #667085;
            --border-light: #d0d5dd;
            --white: #ffffff;
            --light-bg: #f9fafb;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            background-color: var(--white);
            margin: 0;
            padding: 0;
            font-weight: 400;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            color: var(--text-dark);
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            font-weight: 600;
            line-height: 1.3;
            color: var(--text-dark);
        }
        
        /* Header Styles - GoTrip inspired */
        .main-header {
            background: var(--white);
            border-bottom: 1px solid var(--border-light);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 0;
        }
        
        .header-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 24px;
        }
        
        .navbar {
            padding: 16px 0;
            background: transparent !important;
            border: none;
            box-shadow: none;
        }
        
        .navbar-brand {
            display: flex;
            align-items: center;
            text-decoration: none;
            margin-right: 48px;
        }
        
        .navbar-brand img {
            height: 44px;
            width: auto;
        }
        
        .navbar-nav {
            display: flex;
            align-items: center;
            gap: 32px;
            margin: 0;
        }
        
        .navbar-nav .nav-item {
            margin: 0;
        }
        
        .navbar-nav .nav-link {
            color: var(--text-dark) !important;
            font-weight: 500;
            font-size: 16px;
            padding: 8px 0 !important;
            transition: color 0.2s ease;
            text-decoration: none;
            border: none;
            background: none;
            position: relative;
        }
        
        .navbar-nav .nav-link:hover {
            color: var(--primary-blue) !important;
        }
        
        .navbar-nav .nav-link.active {
            color: var(--primary-blue) !important;
        }
        
        /* Remove icons from navigation */
        .navbar-nav .nav-link i {
            display: none;
        }
        
        /* Header Actions */
        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-left: auto;
        }
        
        .btn-outline-primary {
            background: transparent;
            border: 1px solid var(--border-light);
            color: var(--text-dark);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-outline-primary:hover {
            border-color: var(--primary-blue);
            color: var(--primary-blue);
            background: rgba(21, 112, 239, 0.04);
        }
        
        .btn-primary {
            background: var(--primary-blue);
            border: 1px solid var(--primary-blue);
            color: var(--white);
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        .btn-primary:hover {
            background: var(--hover-blue);
            border-color: var(--hover-blue);
            color: var(--white);
            transform: translateY(-1px);
        }
        
        /* Mobile Menu */
        .navbar-toggler {
            border: none;
            padding: 8px;
            font-size: 18px;
            color: var(--text-dark);
            background: none;
        }
        
        .navbar-toggler:focus {
            box-shadow: none;
        }
        
        .offcanvas {
            border: none;
            border-radius: 0;
        }
        
        .offcanvas-header {
            padding: 24px;
            border-bottom: 1px solid var(--border-light);
        }
        
        .offcanvas-header img {
            height: 40px;
        }
        
        .offcanvas-body {
            padding: 24px;
        }
        
        .offcanvas-body .nav-link {
            color: var(--text-dark) !important;
            font-size: 16px;
            font-weight: 500;
            padding: 12px 0 !important;
            border-bottom: 1px solid var(--border-light);
            margin-bottom: 8px;
        }
        
        .offcanvas-body .nav-link:last-child {
            border-bottom: none;
        }
        
        .offcanvas-body .btn {
            margin-top: 24px;
            width: 100%;
            justify-content: center;
        }
        
        /* Responsive */
        @media (max-width: 991.98px) {
            .header-container {
                padding: 0 16px;
            }
            
            .navbar {
                padding: 12px 0;
            }
            
            .navbar-brand {
                margin-right: 16px;
            }
            
            .header-actions {
                display: none;
            }
        }
        
        @media (min-width: 992px) {
            .navbar-toggler {
                display: none;
            }
        }
        
        /* Card and general styles matching GoTrip */
        .card {
            border: 1px solid var(--border-light);
            border-radius: 12px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            transition: all 0.2s ease;
            background: var(--white);
        }
        
        .card:hover {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-blue), var(--secondary-blue));
            color: white;
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }
        
        .footer {
            background: var(--text-dark);
            color: white;
            padding: 50px 0 20px;
        }
        
        .footer h5 {
            color: var(--primary-blue);
            margin-bottom: 20px;
        }
        
        .footer a {
            color: var(--text-light);
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer a:hover {
            color: var(--primary-blue);
        }
        
        /* ===== Professional Micro-interactions ===== */
        /* Reveal animations */
        .reveal-init { opacity: 0; transform: translateY(16px); }
        .reveal-visible { opacity: 1; transform: translateY(0); }
        .reveal-init, .reveal-visible { transition: opacity .6s ease, transform .6s ease; will-change: opacity, transform; }
        [data-reveal-delay="1"] { transition-delay: .06s; }
        [data-reveal-delay="2"] { transition-delay: .12s; }
        [data-reveal-delay="3"] { transition-delay: .18s; }
        [data-reveal-delay="4"] { transition-delay: .24s; }
        
        /* Button/link polish */
        .btn, .btn-outline-primary, .btn-primary, a { transition: color .15s ease, background-color .15s ease, transform .15s ease, box-shadow .15s ease; }
        .btn-primary:active { transform: translateY(0); }
        .btn:focus-visible, .btn-primary:focus-visible, .btn-outline-primary:focus-visible, a:focus-visible { outline: 3px solid rgba(21,112,239,.35); outline-offset: 2px; border-radius: 8px; }
        
        /* Card hover gently elevates */
        .card { transition: transform .25s ease, box-shadow .25s ease; }
        .card:hover { transform: translateY(-4px); box-shadow: 0 12px 32px rgba(0,0,0,.12); }
        
        /* Hero subtle live background motion */
        @keyframes heroLivePan { 0% { background-position: 50% 0%; } 100% { background-position: 50% 25%; } }
        .hero-section.hero-live { animation: heroLivePan 28s ease-in-out infinite alternate; will-change: background-position; }
        
        /* Payment Methods Section Styling */
        .payment-methods {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 12px;
        }
        
        .payment-label {
            font-size: 14px;
            font-weight: 500;
            color: var(--text-light);
            white-space: nowrap;
        }
        
        .payment-logos {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .payment-logo {
            transition: all 0.2s ease;
            border-radius: 6px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }
        
        .payment-logo:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        
        .payment-logo svg {
            display: block;
            border-radius: 4px;
        }
        
        /* Footer responsive design for payment methods */
        @media (max-width: 768px) {
            .payment-methods {
                justify-content: center;
                margin-top: 16px;
            }
            
            .payment-label {
                width: 100%;
                text-align: center;
                margin-bottom: 8px;
            }
            
            .payment-logos {
                justify-content: center;
                width: 100%;
            }
        }
        
        /* Footer link styling */
        .footer a.text-decoration-none {
            color: var(--text-light);
            transition: color 0.2s ease;
        }
        
        .footer a.text-decoration-none:hover {
            color: var(--primary-blue);
        }
        
        /* Cookie Consent Banner Styles */
        .cookie-banner {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            border-top: 1px solid var(--border-light);
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15);
            z-index: 10000;
            padding: 20px;
            transform: translateY(100%);
            transition: transform 0.3s ease-in-out;
        }
        
        .cookie-banner.show {
            transform: translateY(0);
        }
        
        .cookie-banner-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }
        
        .cookie-banner-text {
            flex: 1;
            min-width: 280px;
        }
        
        .cookie-banner h6 {
            font-size: 16px;
            font-weight: 600;
            color: var(--text-dark);
            margin: 0 0 4px 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .cookie-banner p {
            font-size: 14px;
            color: var(--text-gray);
            margin: 0;
            line-height: 1.5;
        }
        
        .cookie-banner-buttons {
            display: flex;
            gap: 12px;
            flex-shrink: 0;
        }
        
        .cookie-btn {
            padding: 10px 24px;
            border-radius: 8px;
            font-weight: 500;
            font-size: 14px;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
        }
        
        .cookie-btn-decline {
            background: transparent;
            color: var(--text-gray);
            border: 1px solid var(--border-light);
        }
        
        .cookie-btn-decline:hover {
            background: var(--light-bg);
            color: var(--text-dark);
            border-color: var(--text-gray);
        }
        
        .cookie-btn-accept {
            background: #7c3aed;
            color: white;
            border: 1px solid #7c3aed;
        }
        
        .cookie-btn-accept:hover {
            background: #6d28d9;
            border-color: #6d28d9;
            transform: translateY(-1px);
        }
        
        /* Mobile responsive */
        @media (max-width: 768px) {
            .cookie-banner {
                padding: 16px;
            }
            
            .cookie-banner-content {
                flex-direction: column;
                align-items: stretch;
                gap: 16px;
            }
            
            .cookie-banner-text {
                min-width: auto;
                text-align: center;
            }
            
            .cookie-banner-buttons {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .cookie-btn {
                flex: 1;
                min-width: 120px;
            }
        }
    </style>
</head>
<body>

<!-- Navigation Header - GoTrip Style -->
<header class="main-header">
    <div class="header-container">
        <nav class="navbar navbar-expand-lg">
            <!-- Brand Logo -->
            <a class="navbar-brand" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../index.php' : 'index.php'; ?>">
                <img src="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../images/logos/drivenow_logo.png' : 'images/logos/drivenow_logo.png'; ?>" alt="DriveNow Rentals">
            </a>
            
            <!-- Mobile Menu Toggle -->
            <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
                <i class="fas fa-bars"></i>
            </button>
            
            <!-- Desktop Navigation -->
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../index.php' : 'index.php'; ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../vehicles.php' : 'vehicles.php'; ?>">Vehicles</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../locations.php' : 'locations.php'; ?>">Locations</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../about.php' : 'about.php'; ?>">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../contact.php' : 'contact.php'; ?>">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../mapbox_taxi_booking.php' : 'mapbox_taxi_booking.php'; ?>">Taxi Booking</a>
                    </li>
                </ul>
                
                <!-- Header Actions -->
                <div class="header-actions">
                    <a href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../contact.php' : 'contact.php'; ?>" class="btn-outline-primary">
                        Become An Expert
                    </a>
                    <a href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../vehicles.php' : 'vehicles.php'; ?>" class="btn-primary">
                        <i class="fas fa-car"></i>
                        Rent Now
                    </a>
                </div>
            </div>
        </nav>
    </div>
</header>

<!-- Mobile Offcanvas Menu -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header">
        <img src="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../images/logos/drivenow_logo.png' : 'images/logos/drivenow_logo.png'; ?>" alt="DriveNow Rentals">
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../index.php' : 'index.php'; ?>">Home</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../vehicles.php' : 'vehicles.php'; ?>">Vehicles</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../locations.php' : 'locations.php'; ?>">Locations</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../about.php' : 'about.php'; ?>">About</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../contact.php' : 'contact.php'; ?>">Contact</a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../mapbox_taxi_booking.php' : 'mapbox_taxi_booking.php'; ?>">Taxi Booking</a>
            </li>
        </ul>
        
        <a href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../contact.php' : 'contact.php'; ?>" class="btn-outline-primary">
            Become An Expert
        </a>
        <a href="<?php echo strpos($_SERVER['PHP_SELF'], 'views/') !== false ? '../vehicles.php' : 'vehicles.php'; ?>" class="btn-primary">
            <i class="fas fa-car"></i>
            Rent Now
        </a>
    </div>
</div>

<!-- Cookie Consent Banner -->
<div id="cookieBanner" class="cookie-banner">
    <div class="cookie-banner-content">
        <div class="cookie-banner-text">
            <h6>🍪 We use cookies</h6>
            <p>We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies.</p>
        </div>
        <div class="cookie-banner-buttons">
            <button class="cookie-btn cookie-btn-decline" onclick="handleCookieConsent(false)">Decline</button>
            <button class="cookie-btn cookie-btn-accept" onclick="handleCookieConsent(true)">Accept All</button>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- Cookie Consent Script -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Check if user has already made a choice
    const cookieConsent = localStorage.getItem('cookieConsent');
    
    if (cookieConsent === null) {
        // Show the banner with a slight delay for better UX
        setTimeout(function() {
            const banner = document.getElementById('cookieBanner');
            if (banner) {
                banner.classList.add('show');
            }
        }, 1000);
    }
});

function handleCookieConsent(accepted) {
    // Store the user's choice
    localStorage.setItem('cookieConsent', accepted ? 'accepted' : 'declined');
    localStorage.setItem('cookieConsentDate', new Date().toISOString());
    
    // Hide the banner with animation
    const banner = document.getElementById('cookieBanner');
    if (banner) {
        banner.classList.remove('show');
        
        // Remove the banner from DOM after animation completes
        setTimeout(function() {
            banner.style.display = 'none';
        }, 300);
    }
    
    // Optional: Track analytics or perform other actions based on consent
    if (accepted) {
        console.log('User accepted cookies');
        // Initialize analytics, tracking, etc.
    } else {
        console.log('User declined cookies');
        // Disable non-essential cookies
    }
}

// Optional: Function to reset cookie consent (for testing or user preference changes)
function resetCookieConsent() {
    localStorage.removeItem('cookieConsent');
    localStorage.removeItem('cookieConsentDate');
    location.reload();
}
</script> 