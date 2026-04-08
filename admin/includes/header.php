<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>DriveNow Admin</title>
    <link rel="icon" type="image/png" href="../images/favicon.png">
    <link rel="shortcut icon" type="image/png" href="../images/favicon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #7c3aed;
            --accent-color: #06b6d4;
            --dark-color: #1f2937;
            --light-color: #f8fafc;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            font-weight: 400;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            font-weight: 600;
            line-height: 1.3;
        }
        
        .sidebar, #adminSidebar .offcanvas-body {
            min-height: 100vh;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar .nav-link, #adminSidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 2px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            font-size: 1.1em;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            font-weight: 500;
        }
        
        .sidebar .nav-link:hover, .sidebar .nav-link.active,
        #adminSidebar .nav-link:hover, #adminSidebar .nav-link.active {
            background: rgba(255,255,255,0.1);
            color: white;
            transform: translateX(5px);
        }
        
        .sidebar .nav-link i, #adminSidebar .nav-link i {
            margin-right: 12px;
            font-size: 1.2em;
        }
        
        .sidebar .p-3.text-center, #adminSidebar .offcanvas-header {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: transparent;
            border-bottom: none;
            padding-top: 32px;
            padding-bottom: 8px;
        }
        
        #adminSidebar .offcanvas-header img {
            height: 60px;
            width: auto;
            margin-bottom: 4px;
        }
        
        #adminSidebar .offcanvas-header .btn-close {
            position: absolute;
            right: 16px;
            top: 16px;
        }
        
        #adminSidebar .offcanvas-body {
            padding: 0 !important;
        }
        
        .main-content {
            background: var(--light-color);
            min-height: 100vh;
        }
        
        .topbar {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 15px 0;
        }
        
        .brand-logo {
            font-size: 1.8rem;
            font-weight: bold;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
        }
        /* Hide sidebar and show hamburger on mobile */
        @media (max-width: 991.98px) {
            .sidebar {
                display: none;
            }
            .admin-hamburger {
                display: block !important;
            }
        }
        .admin-hamburger {
            display: none;
            position: absolute;
            top: 20px;
            left: 20px;
            z-index: 1051;
            background: white;
            border: none;
            border-radius: 8px;
            padding: 8px 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }
    </style>
</head>
<body>
    <button class="admin-hamburger" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebar" aria-controls="adminSidebar">
        <i class="fas fa-bars fa-lg"></i>
    </button>
    <div class="container-fluid">
        <div class="row">
            <!-- Offcanvas Sidebar for Mobile -->
            <div class="offcanvas offcanvas-start" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
                <div class="offcanvas-header">
                    <img src="../images/logos/drivenow_logo.png" alt="DriveNow Rentals Logo">
                    <small class="text-white-50">Admin Panel</small>
                    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body p-0">
                    <nav class="nav flex-column p-3">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'vehicles.php' ? 'active' : ''; ?>" href="vehicles.php">
                            <i class="fas fa-car me-2"></i> Vehicles
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'locations.php' ? 'active' : ''; ?>" href="locations.php">
                            <i class="fas fa-map-marker-alt me-2"></i> Locations
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php">
                            <i class="fas fa-calendar-check me-2"></i> Bookings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taxi_bookings.php' ? 'active' : ''; ?>" href="taxi_bookings.php">
                            <i class="fas fa-taxi me-2"></i> Taxi Bookings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taxi_settings.php' ? 'active' : ''; ?>" href="taxi_settings.php">
                            <i class="fas fa-cog me-2"></i> Taxi Settings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'vehicle_rental_settings.php' ? 'active' : ''; ?>" href="vehicle_rental_settings.php">
                            <i class="fas fa-clock me-2"></i> Rental Settings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'addons.php' ? 'active' : ''; ?>" href="addons.php">
                            <i class="fas fa-plus-circle me-2"></i> Add-ons
                        </a>
                        <hr class="text-white-50">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            <!-- Desktop Sidebar -->
            <div class="col-md-2 p-0 d-none d-md-block">
                <div class="sidebar">
                    <div class="p-3 text-center">
                        <img src="../images/logos/drivenow_logo.png" alt="DriveNow Rentals Logo" style="height:60px; width:auto;">
                        <small class="text-white-50">Admin Panel</small>
                    </div>
                    <nav class="nav flex-column p-3">
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                            <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'vehicles.php' ? 'active' : ''; ?>" href="vehicles.php">
                            <i class="fas fa-car me-2"></i> Vehicles
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'locations.php' ? 'active' : ''; ?>" href="locations.php">
                            <i class="fas fa-map-marker-alt me-2"></i> Locations
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' ? 'active' : ''; ?>" href="bookings.php">
                            <i class="fas fa-calendar-check me-2"></i> Bookings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taxi_bookings.php' ? 'active' : ''; ?>" href="taxi_bookings.php">
                            <i class="fas fa-taxi me-2"></i> Taxi Bookings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'taxi_settings.php' ? 'active' : ''; ?>" href="taxi_settings.php">
                            <i class="fas fa-cog me-2"></i> Taxi Settings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'vehicle_rental_settings.php' ? 'active' : ''; ?>" href="vehicle_rental_settings.php">
                            <i class="fas fa-clock me-2"></i> Rental Settings
                        </a>
                        <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'addons.php' ? 'active' : ''; ?>" href="addons.php">
                            <i class="fas fa-plus-circle me-2"></i> Add-ons
                        </a>
                        <hr class="text-white-50">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt me-2"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>
            <div class="col-md-10 p-0">
                <div class="main-content">
                    <div class="topbar">
                        <div class="container-fluid">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><?php echo isset($page_title) ? $page_title : 'Admin Panel'; ?></h5>
                                <div class="d-flex align-items-center">
                                    <span class="me-3">Welcome, <?php echo $_SESSION['admin_username'] ?? 'Admin'; ?></span>
                                    <a href="logout.php" class="btn btn-outline-danger btn-sm">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="container-fluid p-4"> 