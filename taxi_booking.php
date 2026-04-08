<?php
// Redirect legacy taxi booking page to the Mapbox version
header('Location: mapbox_taxi_booking.php', true, 302);
exit;

// Get taxi settings
$stmt = $pdo->query("SELECT * FROM taxi_settings ORDER BY id DESC LIMIT 1");
$taxi_settings = $stmt->fetch();

// Default values if no settings exist
$price_per_km = $taxi_settings ? $taxi_settings['price_per_km'] : 50;
$base_fare = $taxi_settings ? $taxi_settings['base_fare'] : 100;
$waiting_time_rate = $taxi_settings ? $taxi_settings['waiting_time_rate'] : 2;

// Get locations for dropdown
$stmt = $pdo->query("SELECT * FROM locations ORDER BY name");
$locations = $stmt->fetchAll();
?>

<div class="container-fluid">
<!-- Hero Section with GetTransfer-inspired Taxi Booking Design -->
<section class="hero-section" style="background: linear-gradient(180deg, rgba(20, 30, 48, 0.4) 0%, rgba(36, 42, 56, 0.6) 100%), url('https://images.pexels.com/photos/409701/pexels-photo-409701.jpeg?auto=compress&cs=tinysrgb&w=2070'); background-size: cover; background-position: center; background-repeat: no-repeat; min-height: 100vh; display: flex; align-items: center; position: relative; margin: 0; padding: 0; width: 100vw; height: 100vh; left: 0; right: 0;">
    <div class="container" style="position: relative; z-index: 2;">
        <div class="row justify-content-center text-center">
            <div class="col-12">
                <h1 class="display-3 fw-bold text-white mb-3" style="font-size: 56px; font-weight: 700; line-height: 1.2; letter-spacing: -0.02em;">Go anywhere with DriveNow Taxi's</h1>
                
                <!-- Service Toggle - GetTransfer Style -->
                <div class="d-flex justify-content-center mb-4">
                    <div class="service-toggle" style="background: rgba(255,255,255,0.1); border-radius: 50px; padding: 4px; display: inline-flex; gap: 0;">
                        <button class="toggle-btn active" id="ride-toggle" style="background: #1570ef; color: white; border: none; border-radius: 50px; padding: 12px 24px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px; cursor: pointer; transition: all 0.3s;">
                            <i class="fas fa-map-marker-alt"></i>
                            RIDE
                        </button>
                        <button class="toggle-btn" id="hour-toggle" style="background: transparent; color: rgba(255,255,255,0.8); border: none; border-radius: 50px; padding: 12px 24px; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px; cursor: pointer; transition: all 0.3s;">
                            <i class="fas fa-clock"></i>
                            PER HOUR
                        </button>
                    </div>
                </div>
                
                <!-- Booking Form - Minimal GetTransfer Style -->
                <div class="booking-form" style="background: white; border-radius: 16px; padding: 24px; max-width: 500px; margin: 40px auto 0; box-shadow: 0 12px 24px rgba(0,0,0,0.12);">
                    <form action="process_taxi_booking.php" method="POST" id="taxi-booking-form">
                        <!-- Hidden fields for coordinates and pricing -->
                        <input type="hidden" name="pickup_lat" id="pickup_lat">
                        <input type="hidden" name="pickup_lng" id="pickup_lng">
                        <input type="hidden" name="dropoff_lat" id="dropoff_lat">
                        <input type="hidden" name="dropoff_lng" id="dropoff_lng">
                        <input type="hidden" name="distance_km" id="distance_km">
                        <input type="hidden" name="duration_minutes" id="duration_minutes">
                        <input type="hidden" name="total_amount" id="total_amount">
                        <input type="hidden" name="price_per_km" value="<?php echo $price_per_km; ?>">
                        <input type="hidden" name="base_fare" value="<?php echo $base_fare; ?>">
                        
                        <!-- From Field -->
                        <div class="mb-3">
                            <div style="position: relative;">
                                <input type="text" name="pickup_location" id="pickup_location" placeholder="From: address, airport, hotel" 
                                       style="width: 100%; padding: 14px 50px 14px 16px; border: 2px solid #e7e8ec; border-radius: 10px; font-size: 15px; outline: none; transition: border-color 0.3s;" required autocomplete="off">
                                <button type="button" id="current-location-btn" style="position: absolute; right: 50px; top: 50%; transform: translateY(-50%); width: 22px; height: 22px; background: #28a745; border: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s;" title="Use current location">
                                    <i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>
                                </button>
                                <div style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); width: 22px; height: 22px; background: #1570ef; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-map-marker-alt" style="color: white; font-size: 11px;"></i>
                                </div>
                                <div id="pickup-suggestions" class="suggestions-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #e7e8ec; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 1000; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                            <div style="margin-top: 8px; font-size: 12px; color: #6c757d;">
                                <i class="fas fa-info-circle"></i> 
                                <span id="location-status">Click the crosshairs button to use your current location</span>
                                <br>
                                <small style="color: #dc3545; display: none;" id="location-error-help">
                                    <i class="fas fa-exclamation-triangle"></i> 
                                    <strong>HTTPS Required:</strong> Geolocation only works on HTTPS. 
                                    <a href="#" onclick="switchToHttps()" style="color: #1570ef; text-decoration: underline;">Switch to HTTPS</a>
                                </small>
                                <br>
                                <small style="color: #6c757d;">
                                    <a href="https://localhost/DriveNow/test_geolocation.php" target="_blank" style="color: #1570ef; text-decoration: underline;">Test Geolocation</a> | 
                                    <a href="#" onclick="setManualLocation()" style="color: #1570ef; text-decoration: underline;">Set Manual Location</a> |
                                    <a href="https://localhost/DriveNow/location_fix_guide.html" target="_blank" style="color: #1570ef; text-decoration: underline;">Fix Location Issues</a>
                                </small>
                            </div>
                        </div>
                        
                        <!-- To Field -->
                        <div class="mb-4">
                            <div style="position: relative;">
                                <input type="text" name="dropoff_location" id="dropoff_location" placeholder="To: address, airport, hotel" 
                                       style="width: 100%; padding: 14px 50px 14px 16px; border: 2px solid #e7e8ec; border-radius: 10px; font-size: 15px; outline: none; transition: border-color 0.3s;" required autocomplete="off">
                                <div style="position: absolute; right: 16px; top: 50%; transform: translateY(-50%); width: 22px; height: 22px; background: #1570ef; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-map-marker-alt" style="color: white; font-size: 11px;"></i>
                                </div>
                                <div id="dropoff-suggestions" class="suggestions-dropdown" style="display: none; position: absolute; top: 100%; left: 0; right: 0; background: white; border: 1px solid #e7e8ec; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15); z-index: 1000; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                        </div>
                        
                        <!-- Vehicle Categories and Pricing Display -->
                        <div id="vehicle-pricing" style="display: none; margin-top: 30px;">
                            <h3 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 18px; font-weight: 600; color: #051036; margin-bottom: 25px; text-align: center;">Available Vehicles</h3>
                            
                            <div class="row g-2">
                                <!-- Economy -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('economy')">
                                        <img src="images/fleet/economy.png" alt="Economy" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">Economy</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 3</span>
                                                <span><i class="fas fa-suitcase"></i> 3</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 500</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Compact -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('compact')">
                                        <img src="images/fleet/compact.png" alt="Compact" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">Compact</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 3</span>
                                                <span><i class="fas fa-suitcase"></i> 3</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 600</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Standard -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('standard')">
                                        <img src="images/fleet/standard.png" alt="Standard" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">Standard</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 4</span>
                                                <span><i class="fas fa-suitcase"></i> 4</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 700</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- SUV -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('suv')">
                                        <img src="images/fleet/suv.png" alt="SUV" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">SUV</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 6</span>
                                                <span><i class="fas fa-suitcase"></i> 5</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 1000</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- VAN Full-size -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('van-fullsize')">
                                        <img src="images/fleet/van-fullsize.png" alt="VAN Full-size" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">VAN Full-size</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 8</span>
                                                <span><i class="fas fa-suitcase"></i> 6</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 1200</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Luxury -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('luxury')">
                                        <img src="images/fleet/luxury.png" alt="Luxury" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">Luxury</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 4</span>
                                                <span><i class="fas fa-suitcase"></i> 4</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 1500</p>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- MiniBus -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('minibus')">
                                        <img src="images/fleet/minibus.png" alt="MiniBus" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">MiniBus</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 16</span>
                                                <span><i class="fas fa-suitcase"></i> 16</span>
                                            </div>
                                        </div>
                                        <div style="text-align: right; margin-left: 8px;">
                                            <p style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 12px; color: #28a745; font-weight: 600; margin: 0; white-space: nowrap;">from<br>KES 2500</p>
                                        </div>
                                    </div>
                                </div>
                                

                            </div>
                            
                            <!-- Book Now Button -->
                            <div style="text-align: center; margin-top: 30px;">
                                <button type="button" id="book-now-btn" style="background: #1570ef; color: white; border: none; border-radius: 12px; padding: 18px 40px; font-size: 18px; font-weight: 600; cursor: pointer; transition: all 0.3s; display: none;">
                                    BOOK NOW
                                </button>
                            </div>
                        </div>
                        
                        <!-- Submit Button -->
                        <button type="button" id="see-prices-btn" style="background: #1570ef; color: white; border: none; border-radius: 10px; padding: 16px 32px; font-size: 16px; font-weight: 600; width: 100%; cursor: pointer; transition: all 0.3s;">
                            SEE PRICES
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Our Fleet Section -->
<section class="fleet-section" style="padding: 80px 0; background: white;">
    <div class="container">
        <div class="text-center mb-5">
            <h2 style="font-size: 36px; font-weight: 700; color: #051036; margin-bottom: 10px;">Our fleet</h2>
            <div style="width: 60px; height: 4px; background: #1570ef; margin: 0 auto;"></div>
        </div>
        
        <div class="row">
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/economy.png" alt="Economy" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Economy</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/compact.png" alt="Compact" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Compact</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/mid-suvs.png" alt="Mid-SUVs" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Mid-SUVs</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/standard.png" alt="Standard" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Standard</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/van-fullsize.png" alt="VAN Full-size" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">VAN Full-size</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/suv.png" alt="SUV" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">SUV</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/luxury.png" alt="Luxury" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Luxury</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/safari-van.png" alt="Safari Van" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Safari Van</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/minibus.png" alt="MiniBus" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">MiniBus</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/landcruiser-safari.png" alt="LandCruiser Safari" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">LandCruiser Safari</h5>
                </div>
            </div>
            
            <div class="col-md-2 col-4 mb-4">
                <div class="fleet-item text-center">
                    <div style="width: 80px; height: 80px; background: #f8f9fa; border-radius: 12px; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px;">
                        <img src="images/fleet/fullsize-bus.png" alt="Full-size Bus" style="width: 60px; height: 40px; object-fit: contain;">
                    </div>
                    <h5 style="font-size: 14px; font-weight: 600; color: #051036; margin: 0;">Full-size Bus</h5>
                </div>
            </div>
        </div>
    </div>
</section>

</div>

<style>
/* Input focus styles */
input:focus, select:focus, textarea:focus {
    border-color: #1570ef !important;
    box-shadow: 0 0 0 3px rgba(21, 112, 239, 0.1);
}

/* Toggle button styles */
.toggle-btn:hover {
    background: rgba(21, 112, 239, 0.8) !important;
    color: white !important;
    transform: scale(1.02);
}

.toggle-btn.active {
    background: #1570ef !important;
    color: white !important;
}

/* Vehicle card styles */
.vehicle-card:hover {
    background-color: #e9f4ff !important;
    border-color: #1570ef !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(21, 112, 239, 0.15) !important;
}

.vehicle-card.selected {
    background-color: #e9f4ff !important;
    border-color: #1570ef !important;
    border-width: 2px !important;
}

/* Button hover effects */
#see-prices-btn:hover, #book-now-btn:hover {
    background: #0d5cbf !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(21, 112, 239, 0.3);
}

/* Suggestion dropdown styles */
.suggestions-dropdown .suggestion-item {
    padding: 12px 16px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background-color 0.2s;
}

.suggestions-dropdown .suggestion-item:hover {
    background-color: #f8f9fa;
}

.suggestions-dropdown .suggestion-item:last-child {
    border-bottom: none;
}

/* Current location button styles */
#current-location-btn:hover {
    background: #218838 !important;
    transform: translateY(-50%) scale(1.1) !important;
}

#current-location-btn:active {
    transform: translateY(-50%) scale(0.95) !important;
}

#current-location-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .hero-section h1 {
        font-size: 36px !important;
    }
    
    .booking-form {
        margin: 20px 15px !important;
        padding: 20px !important;
    }
    
    .service-toggle {
        flex-direction: column;
        gap: 8px;
    }
}
</style>

<script>
// Toggle button functionality
document.addEventListener('DOMContentLoaded', function() {
    // Toggle button functionality
    document.getElementById('ride-toggle').addEventListener('click', function() {
        document.getElementById('ride-toggle').classList.add('active');
        document.getElementById('hour-toggle').classList.remove('active');
    });
    
    document.getElementById('hour-toggle').addEventListener('click', function() {
        document.getElementById('hour-toggle').classList.add('active');
        document.getElementById('ride-toggle').classList.remove('active');
    });

    // Location autocomplete functionality
    const pickupInput = document.getElementById('pickup_location');
    const dropoffInput = document.getElementById('dropoff_location');
    const pickupSuggestions = document.getElementById('pickup-suggestions');
    const dropoffSuggestions = document.getElementById('dropoff-suggestions');

    // Sample locations for Kenya (you can expand this list)
    const kenyaLocations = [
        'Nairobi, Kenya',
        'Nairobi County, Kenya',
        'Nairobi Jomo Kenyatta International Airport, Kenya',
        'Nairobi Wilson Airport, Kenya',
        'Nairobi Westlands, Kenya',
        'Nairobi CBD, Kenya',
        'Nairobi Karen, Kenya',
        'Nairobi Kilimani, Kenya',
        'Nairobi Lavington, Kenya',
        'Nairobi Westlands, Kenya',
        'Nairobi Parklands, Kenya',
        'Nairobi Hurlingham, Kenya',
        'Nairobi Yaya Centre, Kenya',
        'Nairobi Two Rivers Mall, Kenya',
        'Nairobi Sarit Centre, Kenya',
        'Nairobi Junction Mall, Kenya',
        'Nairobi Village Market, Kenya',
        'Nairobi The Hub, Kenya',
        'Nairobi Galleria Mall, Kenya',
        'Nairobi ABC Place, Kenya',
        'Mombasa, Kenya',
        'Mombasa County, Kenya',
        'Mombasa Moi International Airport, Kenya',
        'Kisumu, Kenya',
        'Kisumu County, Kenya',
        'Kisumu Airport, Kenya',
        'Nakuru, Kenya',
        'Nakuru County, Kenya',
        'Nakuru City International Airport, Kenya',
        'Eldoret, Kenya',
        'Eldoret County, Kenya',
        'Eldoret Airport, Kenya',
        'Thika, Kenya',
        'Thika County, Kenya',
        'Nyeri, Kenya',
        'Nyeri County, Kenya',
        'Kakamega, Kenya',
        'Kakamega County, Kenya',
        'Kericho, Kenya',
        'Kericho County, Kenya',
        'Kisii, Kenya',
        'Kisii County, Kenya',
        'Machakos, Kenya',
        'Machakos County, Kenya',
        'Kiambu, Kenya',
        'Kiambu County, Kenya',
        'Murang\'a, Kenya',
        'Murang\'a County, Kenya',
        'Nyeri, Kenya',
        'Nyeri County, Kenya',
        'Embu, Kenya',
        'Embu County, Kenya',
        'Meru, Kenya',
        'Meru County, Kenya',
        'Isiolo, Kenya',
        'Isiolo County, Kenya',
        'Garissa, Kenya',
        'Garissa County, Kenya',
        'Wajir, Kenya',
        'Wajir County, Kenya',
        'Mandera, Kenya',
        'Mandera County, Kenya',
        'Marsabit, Kenya',
        'Marsabit County, Kenya',
        'Isiolo, Kenya',
        'Isiolo County, Kenya',
        'Lamu, Kenya',
        'Lamu County, Kenya',
        'Tana River, Kenya',
        'Tana River County, Kenya',
        'Kilifi, Kenya',
        'Kilifi County, Kenya',
        'Kwale, Kenya',
        'Kwale County, Kenya',
        'Taita Taveta, Kenya',
        'Taita Taveta County, Kenya',
        'Tana River, Kenya',
        'Tana River County, Kenya',
        'Garissa, Kenya',
        'Garissa County, Kenya',
        'Wajir, Kenya',
        'Wajir County, Kenya',
        'Mandera, Kenya',
        'Mandera County, Kenya',
        'Marsabit, Kenya',
        'Marsabit County, Kenya',
        'Isiolo, Kenya',
        'Isiolo County, Kenya',
        'Meru, Kenya',
        'Meru County, Kenya',
        'Tharaka Nithi, Kenya',
        'Tharaka Nithi County, Kenya',
        'Embu, Kenya',
        'Embu County, Kenya',
        'Kitui, Kenya',
        'Kitui County, Kenya',
        'Machakos, Kenya',
        'Machakos County, Kenya',
        'Makueni, Kenya',
        'Makueni County, Kenya',
        'Nyandarua, Kenya',
        'Nyandarua County, Kenya',
        'Nyeri, Kenya',
        'Nyeri County, Kenya',
        'Kirinyaga, Kenya',
        'Kirinyaga County, Kenya',
        'Murang\'a, Kenya',
        'Murang\'a County, Kenya',
        'Kiambu, Kenya',
        'Kiambu County, Kenya',
        'Turkana, Kenya',
        'Turkana County, Kenya',
        'West Pokot, Kenya',
        'West Pokot County, Kenya',
        'Samburu, Kenya',
        'Samburu County, Kenya',
        'Trans Nzoia, Kenya',
        'Trans Nzoia County, Kenya',
        'Uasin Gishu, Kenya',
        'Uasin Gishu County, Kenya',
        'Elgeyo Marakwet, Kenya',
        'Elgeyo Marakwet County, Kenya',
        'Nandi, Kenya',
        'Nandi County, Kenya',
        'Baringo, Kenya',
        'Baringo County, Kenya',
        'Laikipia, Kenya',
        'Laikipia County, Kenya',
        'Nakuru, Kenya',
        'Nakuru County, Kenya',
        'Narok, Kenya',
        'Narok County, Kenya',
        'Kajiado, Kenya',
        'Kajiado County, Kenya',
        'Kericho, Kenya',
        'Kericho County, Kenya',
        'Bomet, Kenya',
        'Bomet County, Kenya',
        'Kakamega, Kenya',
        'Kakamega County, Kenya',
        'Vihiga, Kenya',
        'Vihiga County, Kenya',
        'Bungoma, Kenya',
        'Bungoma County, Kenya',
        'Busia, Kenya',
        'Busia County, Kenya',
        'Siaya, Kenya',
        'Siaya County, Kenya',
        'Kisumu, Kenya',
        'Kisumu County, Kenya',
        'Homa Bay, Kenya',
        'Homa Bay County, Kenya',
        'Migori, Kenya',
        'Migori County, Kenya',
        'Kisii, Kenya',
        'Kisii County, Kenya',
        'Nyamira, Kenya',
        'Nyamira County, Kenya'
    ];

    function showSuggestions(input, suggestionsDiv, locations) {
        const query = input.value.toLowerCase();
        if (query.length < 2) {
            suggestionsDiv.style.display = 'none';
            return;
        }

        const filtered = locations.filter(location => 
            location.toLowerCase().includes(query)
        ).slice(0, 8); // Limit to 8 suggestions

        if (filtered.length === 0) {
            suggestionsDiv.style.display = 'none';
            return;
        }

        suggestionsDiv.innerHTML = filtered.map(location => `
            <div class="suggestion-item" style="padding: 12px 16px; cursor: pointer; border-bottom: 1px solid #f0f0f0; transition: background-color 0.2s;" 
                 onmouseover="this.style.backgroundColor='#f8f9fa'" 
                 onmouseout="this.style.backgroundColor='white'"
                 onclick="selectLocation('${location}', '${input.id}')">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-map-marker-alt" style="color: #1570ef; font-size: 14px;"></i>
                    <span style="font-size: 14px; color: #333;">${location}</span>
                </div>
            </div>
        `).join('');

        suggestionsDiv.style.display = 'block';
    }

    function selectLocation(location, inputId) {
        document.getElementById(inputId).value = location;
        document.getElementById(inputId === 'pickup_location' ? 'pickup-suggestions' : 'dropoff-suggestions').style.display = 'none';
    }

    // Add event listeners for pickup input
    pickupInput.addEventListener('input', function() {
        showSuggestions(this, pickupSuggestions, kenyaLocations);
    });

    pickupInput.addEventListener('focus', function() {
        if (this.value.length >= 2) {
            showSuggestions(this, pickupSuggestions, kenyaLocations);
        }
    });

    // Add event listeners for dropoff input
    dropoffInput.addEventListener('input', function() {
        showSuggestions(this, dropoffSuggestions, kenyaLocations);
    });

    dropoffInput.addEventListener('focus', function() {
        if (this.value.length >= 2) {
            showSuggestions(this, dropoffSuggestions, kenyaLocations);
        }
    });

    // Hide suggestions when clicking outside
    document.addEventListener('click', function(e) {
        if (!pickupInput.contains(e.target) && !pickupSuggestions.contains(e.target)) {
            pickupSuggestions.style.display = 'none';
        }
        if (!dropoffInput.contains(e.target) && !dropoffSuggestions.contains(e.target)) {
            dropoffSuggestions.style.display = 'none';
        }
    });

    // Make selectLocation function global
    window.selectLocation = selectLocation;

    // Vehicle pricing functionality
    const seePricesBtn = document.getElementById('see-prices-btn');
    const vehiclePricing = document.getElementById('vehicle-pricing');
    const bookNowBtn = document.getElementById('book-now-btn');
    let selectedVehicle = null;

    // Show pricing when SEE PRICES is clicked
    seePricesBtn.addEventListener('click', function() {
        const pickupLocation = document.getElementById('pickup_location').value;
        const dropoffLocation = document.getElementById('dropoff_location').value;
        
        if (!pickupLocation || !dropoffLocation) {
            alert('Please enter both pickup and dropoff locations');
            return;
        }
        
        // Show vehicle pricing
        vehiclePricing.style.display = 'block';
        seePricesBtn.style.display = 'none';
        
        // Scroll to pricing section
        vehiclePricing.scrollIntoView({ behavior: 'smooth' });
    });

    // Vehicle selection function
    function selectVehicle(vehicleType) {
        // Remove previous selection
        document.querySelectorAll('.vehicle-card').forEach(card => {
            card.classList.remove('selected');
        });
        
        // Highlight selected vehicle
        const selectedCard = event.currentTarget;
        selectedCard.classList.add('selected');
        
        selectedVehicle = vehicleType;
        bookNowBtn.style.display = 'inline-block';
        
        // Store selected vehicle in session
        sessionStorage.setItem('selectedVehicle', vehicleType);
        
        // Scroll to book now button
        bookNowBtn.scrollIntoView({ behavior: 'smooth' });
    }

    // Book now functionality
    bookNowBtn.addEventListener('click', function() {
        if (!selectedVehicle) {
            alert('Please select a vehicle first');
            return;
        }
        
        const pickupLocation = document.getElementById('pickup_location').value;
        const dropoffLocation = document.getElementById('dropoff_location').value;
        
        // Redirect to booking form with selected vehicle
        window.location.href = `booking_form.php?vehicle=${selectedVehicle}&from=${encodeURIComponent(pickupLocation)}&to=${encodeURIComponent(dropoffLocation)}`;
    });

    // Make selectVehicle function global
    window.selectVehicle = selectVehicle;
    
    // Geolocation functionality
    const currentLocationBtn = document.getElementById('current-location-btn');
    const pickupLocationInput = document.getElementById('pickup_location');
    
    currentLocationBtn.addEventListener('click', function() {
        // Show loading state
        currentLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#6c757d';
        currentLocationBtn.disabled = true;
        
        // Update status message
        const statusElement = document.getElementById('location-status');
        statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Detecting your location...';
        statusElement.style.color = '#6c757d';
        
        // Debug: Check if we're on HTTPS
        console.log('Protocol:', window.location.protocol);
        console.log('Is HTTPS:', window.location.protocol === 'https:');
        console.log('User Agent:', navigator.userAgent);
        console.log('Browser:', getBrowserInfo());
        
        if (navigator.geolocation) {
            console.log('Geolocation API available');
            console.log('Starting high accuracy geolocation...');
            
            // Check if we're on localhost (which might have different rules)
            const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
            console.log('Is localhost:', isLocalhost);
            
            // Try with high accuracy first
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const latitude = position.coords.latitude;
                    const longitude = position.coords.longitude;
                    
                    console.log('Geolocation success!', {
                        latitude: latitude,
                        longitude: longitude,
                        accuracy: position.coords.accuracy,
                        timestamp: new Date(position.timestamp)
                    });
                    
                    // Update status
                    statusElement.innerHTML = '<i class="fas fa-map-marker-alt"></i> Getting address from coordinates...';
                    
                    // Store coordinates for backend
                    document.getElementById('pickup_lat').value = latitude;
                    document.getElementById('pickup_lng').value = longitude;
                    
                    // Reverse geocoding to get address
                    reverseGeocode(latitude, longitude);
                },
                function(error) {
                    console.error('High accuracy geolocation failed:', error);
                    console.log('Error details:', {
                        code: error.code,
                        message: error.message,
                        PERMISSION_DENIED: error.PERMISSION_DENIED,
                        POSITION_UNAVAILABLE: error.POSITION_UNAVAILABLE,
                        TIMEOUT: error.TIMEOUT
                    });
                    
                    // Update status for fallback attempt
                    statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Trying alternative location method...';
                    
                    console.log('Trying fallback with low accuracy...');
                    
                    // Try with lower accuracy as fallback
                    navigator.geolocation.getCurrentPosition(
                        function(position) {
                            const latitude = position.coords.latitude;
                            const longitude = position.coords.longitude;
                            
                            // Update status
                            statusElement.innerHTML = '<i class="fas fa-map-marker-alt"></i> Getting address from coordinates...';
                            
                            // Store coordinates for backend
                            document.getElementById('pickup_lat').value = latitude;
                            document.getElementById('pickup_lng').value = longitude;
                            
                            // Reverse geocoding to get address
                            reverseGeocode(latitude, longitude);
                        },
                        function(fallbackError) {
                            console.error('Fallback geolocation also failed:', fallbackError);
                            showLocationError(fallbackError, statusElement);
                        },
                        {
                            enableHighAccuracy: false,
                            timeout: 30000, // Even longer timeout for fallback
                            maximumAge: 600000 // 10 minutes cache
                        }
                    );
                },
                {
                    enableHighAccuracy: true,
                    timeout: 25000, // Increased timeout
                    maximumAge: 300000 // 5 minutes cache
                }
            );
        } else {
            console.log('Geolocation not supported by browser');
            showLocationError({ code: 0, message: 'Geolocation not supported' }, statusElement);
        }
        
        // Alternative: Try using a different approach for localhost
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            console.log('On localhost - trying alternative approach...');
            // For localhost, we might need to use a different method
            // or just rely on manual input
        }
    });
    
    function reverseGeocode(lat, lng) {
        // Using Nominatim for reverse geocoding
        const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.display_name) {
                    // Extract a readable address
                    const address = data.display_name.split(',').slice(0, 3).join(',');
                    pickupLocationInput.value = address;
                    
                    // Show success state
                    currentLocationBtn.innerHTML = '<i class="fas fa-check" style="color: white; font-size: 11px;"></i>';
                    currentLocationBtn.style.background = '#28a745';
                    
                    // Update status message
                    const statusElement = document.getElementById('location-status');
                    if (statusElement) {
                        statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Location detected successfully!';
                        statusElement.style.color = '#28a745';
                    }
                    
                    // Show success notification
                    showNotification('Location detected successfully! Your current address has been filled.', 'success');
                    
                    setTimeout(() => {
                        currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
                        currentLocationBtn.style.background = '#28a745';
                        currentLocationBtn.disabled = false;
                        
                        // Reset status message after delay
                        if (statusElement) {
                            setTimeout(() => {
                                statusElement.innerHTML = '<i class="fas fa-info-circle"></i> Click the crosshairs button to use your current location';
                                statusElement.style.color = '#6c757d';
                            }, 3000);
                        }
                    }, 2000);
                } else {
                    showLocationError({ code: 0, message: 'Could not get address from coordinates' });
                }
            })
            .catch(error => {
                console.error('Reverse geocoding error:', error);
                showLocationError({ code: 0, message: 'Failed to get address' });
            });
    }
    
    function showLocationError(error, statusElement) {
        let message = 'Unable to get your location';
        let suggestion = '';
        let statusMessage = 'Location detection failed';
        
        // Check if we're on HTTP (which blocks geolocation)
        if (window.location.protocol === 'http:') {
            message = 'HTTPS Required for Location';
            suggestion = 'Geolocation only works on HTTPS. Please use https://localhost instead of http://localhost';
            statusMessage = 'HTTPS required for location access';
            
            // Show HTTPS help message
            const helpElement = document.getElementById('location-error-help');
            if (helpElement) {
                helpElement.style.display = 'inline';
            }
        } else {
            switch(error.code) {
                case 1:
                    message = 'Location access denied';
                    suggestion = 'Please allow location access in your browser settings and try again.';
                    statusMessage = 'Location access denied. Please allow in browser settings.';
                    break;
                case 2:
                    message = 'Location unavailable';
                    suggestion = 'This might be due to poor GPS signal or being indoors. Try moving to a window or outdoor area.';
                    statusMessage = 'Location unavailable. Try moving near a window or outdoors.';
                    break;
                case 3:
                    message = 'Location request timed out';
                    suggestion = 'Please check your internet connection and try again. You can also enter your address manually.';
                    statusMessage = 'Location timed out. Check internet connection or enter manually.';
                    break;
                default:
                    message = 'Location detection failed';
                    suggestion = 'Please try again or enter your address manually.';
                    statusMessage = 'Location detection failed. Please enter address manually.';
            }
        }
        
        // Show error state
        currentLocationBtn.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#dc3545';
        
        // Update status message
        if (statusElement) {
            statusElement.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${statusMessage}`;
            statusElement.style.color = '#dc3545';
        }
        
        // Show detailed error message with suggestions
        const fullMessage = `${message}. ${suggestion}`;
        
        // Use a more user-friendly notification instead of alert
        showNotification(fullMessage, 'error');
        
        setTimeout(() => {
            currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
            currentLocationBtn.style.background = '#28a745';
            currentLocationBtn.disabled = false;
            
            // Reset status message after a delay
            if (statusElement) {
                setTimeout(() => {
                    statusElement.innerHTML = '<i class="fas fa-info-circle"></i> Click the crosshairs button to use your current location';
                    statusElement.style.color = '#6c757d';
                }, 5000);
            }
        }, 4000);
    }
    
    // Function to switch to HTTPS
    function switchToHttps() {
        const currentUrl = window.location.href;
        const httpsUrl = currentUrl.replace('http://', 'https://');
        window.location.href = httpsUrl;
    }
    
    // Function to set manual location (for testing)
    function setManualLocation() {
        const pickupLocationInput = document.getElementById('pickup_location');
        pickupLocationInput.value = 'Nairobi, Kenya';
        
        // Set some default coordinates for Nairobi
        document.getElementById('pickup_lat').value = -1.2921;
        document.getElementById('pickup_lng').value = 36.8219;
        
        const statusElement = document.getElementById('location-status');
        if (statusElement) {
            statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Manual location set (Nairobi)';
            statusElement.style.color = '#28a745';
        }
        
        showNotification('Manual location set to Nairobi, Kenya', 'success');
    }
    
    // Function to detect browser
    function getBrowserInfo() {
        const userAgent = navigator.userAgent;
        let browser = 'Unknown';
        
        if (userAgent.includes('Chrome')) browser = 'Chrome';
        else if (userAgent.includes('Safari')) browser = 'Safari';
        else if (userAgent.includes('Firefox')) browser = 'Firefox';
        else if (userAgent.includes('Edge')) browser = 'Edge';
        
        return browser;
    }
    
    function showNotification(message, type = 'info') {
        // Remove existing notification
        const existingNotification = document.querySelector('.location-notification');
        if (existingNotification) {
            existingNotification.remove();
        }
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `location-notification ${type}`;
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'error' ? '#dc3545' : type === 'success' ? '#28a745' : '#17a2b8'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            max-width: 350px;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif;
            font-size: 14px;
            line-height: 1.4;
        `;
        
        notification.innerHTML = `
            <div style="display: flex; align-items: flex-start; gap: 10px;">
                <i class="fas ${type === 'error' ? 'fa-exclamation-triangle' : type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}" style="margin-top: 2px;"></i>
                <div style="flex: 1;">
                    <div style="font-weight: 600; margin-bottom: 5px;">${type === 'error' ? 'Location Error' : type === 'success' ? 'Location Success' : 'Location Info'}</div>
                    <div>${message}</div>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; font-size: 18px; padding: 0; margin-left: 10px;">×</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Auto-remove after 8 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 8000);
    }
    
    // Add hover effect for current location button
    currentLocationBtn.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-50%) scale(1.1)';
    });
    
    currentLocationBtn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(-50%) scale(1)';
    });
    
    // Check if we're on HTTP and show warning
    if (window.location.protocol === 'http:') {
        const statusElement = document.getElementById('location-status');
        const helpElement = document.getElementById('location-error-help');
        
        if (statusElement) {
            statusElement.innerHTML = '<i class="fas fa-exclamation-triangle"></i> HTTPS required for location access';
            statusElement.style.color = '#dc3545';
        }
        
        if (helpElement) {
            helpElement.style.display = 'inline';
        }
        
        // Show notification about HTTPS requirement
        showNotification('Geolocation requires HTTPS. Please use https://localhost instead of http://localhost', 'error');
    }
});
</script>

<?php require_once 'views/partials/footer.php'; ?> 