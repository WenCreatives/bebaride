<?php
require_once 'config/database.php';
require_once 'views/partials/header.php';

$page_title = 'Taxi Booking';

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
                                                <span><i class="fas fa-user"></i> 3 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 2 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="economy-price">KSH 0</div>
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
                                                <span><i class="fas fa-user"></i> 4 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 3 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="compact-price">KSH 0</div>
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
                                                <span><i class="fas fa-user"></i> 4 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 4 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="standard-price">KSH 0</div>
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
                                                <span><i class="fas fa-user"></i> 4 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 4 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="luxury-price">KSH 0</div>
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
                                                <span><i class="fas fa-user"></i> 6 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 6 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="suv-price">KSH 0</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- VAN Full-size -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('van')">
                                        <img src="images/fleet/van.png" alt="VAN Full-size" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">VAN Full-size</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 8 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 8 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="van-price">KSH 0</div>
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
                                                <span><i class="fas fa-user"></i> 12 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 12 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="minibus-price">KSH 0</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- LandCruiser Safari -->
                                <div class="col-md-6 mb-2">
                                    <div class="vehicle-card" style="background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px; display: flex; align-items: center; cursor: pointer; transition: all 0.3s; min-height: 80px;" onclick="selectVehicle('landcruiser')">
                                        <img src="images/fleet/landcruiser.png" alt="LandCruiser Safari" style="width: 45px; height: 30px; object-fit: contain; margin-right: 12px; flex-shrink: 0;">
                                        <div style="flex-grow: 1; text-align: left;">
                                            <h6 style="font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; font-size: 14px; font-weight: 600; color: #051036; margin: 0 0 4px 0;">LandCruiser Safari</h6>
                                            <div style="display: flex; align-items: center; gap: 8px; font-size: 11px; color: #6c757d; margin-bottom: 4px;">
                                                <span><i class="fas fa-user"></i> 7 passengers</span>
                                                <span><i class="fas fa-suitcase"></i> 7 luggage</span>
                                            </div>
                                            <div style="font-size: 12px; color: #28a745; font-weight: 600;" id="landcruiser-price">KSH 0</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- SEE PRICES Button -->
                        <button type="button" id="see-prices-btn" style="width: 100%; background: #1570ef; color: white; border: none; border-radius: 10px; padding: 16px; font-size: 16px; font-weight: 600; font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, 'Open Sans', 'Helvetica Neue', sans-serif; cursor: pointer; transition: all 0.3s; text-transform: uppercase; letter-spacing: 0.5px;">SEE PRICES</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
</div>

<!-- Mapbox CSS and JS -->
<link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mapbox access token - Replace with your actual token
    mapboxgl.accessToken = 'pk.eyJ1IjoiZXhhbXBsZSIsImEiOiJjbGV4YW1wbGUifQ.example'; // Replace with your Mapbox token
    
    // Service toggle functionality
    const rideToggle = document.getElementById('ride-toggle');
    const hourToggle = document.getElementById('hour-toggle');
    
    rideToggle.addEventListener('click', function() {
        rideToggle.classList.add('active');
        rideToggle.style.background = '#1570ef';
        rideToggle.style.color = 'white';
        hourToggle.classList.remove('active');
        hourToggle.style.background = 'transparent';
        hourToggle.style.color = 'rgba(255,255,255,0.8)';
    });
    
    hourToggle.addEventListener('click', function() {
        hourToggle.classList.add('active');
        hourToggle.style.background = '#1570ef';
        hourToggle.style.color = 'white';
        rideToggle.classList.remove('active');
        rideToggle.style.background = 'transparent';
        rideToggle.style.color = 'rgba(255,255,255,0.8)';
    });
    
    // Input fields
    const pickupLocationInput = document.getElementById('pickup_location');
    const dropoffLocationInput = document.getElementById('dropoff_location');
    const seePricesBtn = document.getElementById('see-prices-btn');
    const vehiclePricing = document.getElementById('vehicle-pricing');
    const currentLocationBtn = document.getElementById('current-location-btn');
    const statusElement = document.getElementById('location-status');
    
    // Vehicle pricing multipliers
    const vehicleMultipliers = {
        'economy': 1.0,
        'compact': 1.2,
        'standard': 1.5,
        'luxury': 2.0,
        'suv': 1.8,
        'van': 2.2,
        'minibus': 3.0,
        'landcruiser': 2.5
    };
    
    // Current location using Mapbox
    currentLocationBtn.addEventListener('click', function() {
        // Show loading state
        currentLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#6c757d';
        currentLocationBtn.disabled = true;
        
        statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Detecting your location...';
        statusElement.style.color = '#6c757d';
        
        // Use Mapbox's geolocate control or manual geolocation
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    // Use Mapbox reverse geocoding
                    reverseGeocodeWithMapbox(lat, lng);
                },
                function(error) {
                    console.error('Geolocation failed:', error);
                    // Fallback to Mapbox's geolocate
                    useMapboxGeolocate();
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 300000
                }
            );
        } else {
            useMapboxGeolocate();
        }
    });
    
    function useMapboxGeolocate() {
        statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Using Mapbox location...';
        
        // Create a temporary map to use Mapbox's geolocate
        const map = new mapboxgl.Map({
            container: document.createElement('div'),
            style: 'mapbox://styles/mapbox/streets-v11',
            center: [36.8219, -1.2921], // Nairobi
            zoom: 10
        });
        
        const geolocate = new mapboxgl.GeolocateControl({
            positionOptions: {
                enableHighAccuracy: true
            },
            trackUserLocation: false,
            showUserHeading: false
        });
        
        map.addControl(geolocate);
        
        geolocate.on('geolocate', function(e) {
            const lat = e.coords.latitude;
            const lng = e.coords.longitude;
            reverseGeocodeWithMapbox(lat, lng);
        });
        
        geolocate.on('error', function() {
            showLocationError('Unable to get location. Please enter manually.');
        });
        
        geolocate.trigger();
    }
    
    function reverseGeocodeWithMapbox(lat, lng) {
        statusElement.innerHTML = '<i class="fas fa-map-marker-alt"></i> Getting address...';
        
        // Use Mapbox reverse geocoding
        const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${mapboxgl.accessToken}&types=address,poi,place`;
        
        fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.features && data.features.length > 0) {
                    const address = data.features[0].place_name;
                    pickupLocationInput.value = address;
                    
                    // Store coordinates
                    document.getElementById('pickup_lat').value = lat;
                    document.getElementById('pickup_lng').value = lng;
                    
                    // Show success
                    currentLocationBtn.innerHTML = '<i class="fas fa-check" style="color: white; font-size: 11px;"></i>';
                    currentLocationBtn.style.background = '#28a745';
                    
                    statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Location detected!';
                    statusElement.style.color = '#28a745';
                    
                    showNotification('Location detected successfully!', 'success');
                    
                    setTimeout(() => {
                        currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
                        currentLocationBtn.style.background = '#28a745';
                        currentLocationBtn.disabled = false;
                        
                        setTimeout(() => {
                            statusElement.innerHTML = '<i class="fas fa-info-circle"></i> Click the crosshairs button to use your current location';
                            statusElement.style.color = '#6c757d';
                        }, 3000);
                    }, 2000);
                } else {
                    showLocationError('Could not get address from coordinates.');
                }
            })
            .catch(error => {
                console.error('Mapbox geocoding error:', error);
                showLocationError('Failed to get address. Please enter manually.');
            });
    }
    
    function showLocationError(message) {
        currentLocationBtn.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#dc3545';
        
        statusElement.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
        statusElement.style.color = '#dc3545';
        
        showNotification(message, 'error');
        
        setTimeout(() => {
            currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
            currentLocationBtn.style.background = '#28a745';
            currentLocationBtn.disabled = false;
            
            setTimeout(() => {
                statusElement.innerHTML = '<i class="fas fa-info-circle"></i> Click the crosshairs button to use your current location';
                statusElement.style.color = '#6c757d';
            }, 5000);
        }, 4000);
    }
    
    // SEE PRICES button functionality
    seePricesBtn.addEventListener('click', function() {
        const pickupLocation = pickupLocationInput.value.trim();
        const dropoffLocation = dropoffLocationInput.value.trim();
        
        if (!pickupLocation || !dropoffLocation) {
            showNotification('Please enter both pickup and dropoff locations.', 'error');
            return;
        }
        
        // Show loading
        seePricesBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Calculating...';
        seePricesBtn.disabled = true;
        
        // Use Mapbox Directions API to get route
        getRouteAndCalculatePrices(pickupLocation, dropoffLocation);
    });
    
    function getRouteAndCalculatePrices(pickup, dropoff) {
        // First geocode both addresses
        Promise.all([
            geocodeAddress(pickup),
            geocodeAddress(dropoff)
        ]).then(([pickupCoords, dropoffCoords]) => {
            if (pickupCoords && dropoffCoords) {
                // Get route using Mapbox Directions API
                const url = `https://api.mapbox.com/directions/v5/mapbox/driving/${pickupCoords.lng},${pickupCoords.lat};${dropoffCoords.lng},${dropoffCoords.lat}?access_token=${mapboxgl.accessToken}&overview=full&geometries=geojson`;
                
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data.routes && data.routes.length > 0) {
                            const route = data.routes[0];
                            const distanceKm = route.distance / 1000; // Convert to km
                            const durationMinutes = route.duration / 60; // Convert to minutes
                            
                            // Store route info
                            document.getElementById('pickup_lat').value = pickupCoords.lat;
                            document.getElementById('pickup_lng').value = pickupCoords.lng;
                            document.getElementById('dropoff_lat').value = dropoffCoords.lat;
                            document.getElementById('dropoff_lng').value = dropoffCoords.lng;
                            document.getElementById('distance_km').value = distanceKm;
                            document.getElementById('duration_minutes').value = durationMinutes;
                            
                            // Calculate prices for each vehicle
                            calculatePrices(distanceKm, durationMinutes);
                            
                            // Show vehicle pricing
                            vehiclePricing.style.display = 'block';
                            seePricesBtn.innerHTML = 'SEE PRICES';
                            seePricesBtn.disabled = false;
                            
                            showNotification(`Route found! Distance: ${distanceKm.toFixed(1)}km, Duration: ${durationMinutes.toFixed(0)}min`, 'success');
                        } else {
                            showNotification('Could not find route between these locations.', 'error');
                            seePricesBtn.innerHTML = 'SEE PRICES';
                            seePricesBtn.disabled = false;
                        }
                    })
                    .catch(error => {
                        console.error('Directions API error:', error);
                        showNotification('Error calculating route. Please try again.', 'error');
                        seePricesBtn.innerHTML = 'SEE PRICES';
                        seePricesBtn.disabled = false;
                    });
            } else {
                showNotification('Could not find one or both addresses. Please check the spelling.', 'error');
                seePricesBtn.innerHTML = 'SEE PRICES';
                seePricesBtn.disabled = false;
            }
        });
    }
    
    function geocodeAddress(address) {
        const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(address)}.json?access_token=${mapboxgl.accessToken}&country=KE&types=address,poi,place`;
        
        return fetch(url)
            .then(response => response.json())
            .then(data => {
                if (data.features && data.features.length > 0) {
                    const coords = data.features[0].center;
                    return { lat: coords[1], lng: coords[0] };
                }
                return null;
            })
            .catch(error => {
                console.error('Geocoding error:', error);
                return null;
            });
    }
    
    function calculatePrices(distanceKm, durationMinutes) {
        const baseFare = <?php echo $base_fare; ?>;
        const pricePerKm = <?php echo $price_per_km; ?>;
        
        // Base calculation
        const basePrice = baseFare + (distanceKm * pricePerKm);
        
        // Calculate for each vehicle type
        Object.keys(vehicleMultipliers).forEach(vehicle => {
            const totalPrice = Math.round(basePrice * vehicleMultipliers[vehicle]);
            const priceElement = document.getElementById(`${vehicle}-price`);
            if (priceElement) {
                priceElement.textContent = `KSH ${totalPrice.toLocaleString()}`;
            }
        });
    }
    
    // Vehicle selection
    window.selectVehicle = function(vehicleType) {
        // Remove previous selection
        document.querySelectorAll('.vehicle-card').forEach(card => {
            card.classList.remove('selected');
            card.style.border = '1px solid #e9ecef';
            card.style.background = '#f8f9fa';
        });
        
        // Select new vehicle
        const selectedCard = event.target.closest('.vehicle-card');
        if (selectedCard) {
            selectedCard.classList.add('selected');
            selectedCard.style.border = '2px solid #1570ef';
            selectedCard.style.background = '#f0f8ff';
        }
        
        // Store selected vehicle
        window.selectedVehicle = vehicleType;
        
        // Show booking button
        showBookingButton();
    };
    
    function showBookingButton() {
        const pickupLocation = pickupLocationInput.value;
        const dropoffLocation = dropoffLocationInput.value;
        
        if (pickupLocation && dropoffLocation && window.selectedVehicle) {
            // Replace SEE PRICES button with BOOK NOW
            seePricesBtn.innerHTML = 'BOOK NOW';
            seePricesBtn.onclick = function() {
                // Submit the form
                document.getElementById('taxi-booking-form').submit();
            };
        }
    }
    
    // Notification function
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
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
            font-family: 'Inter', sans-serif;
            font-size: 14px;
        `;
        
        notification.innerHTML = `
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas ${type === 'error' ? 'fa-exclamation-triangle' : type === 'success' ? 'fa-check-circle' : 'fa-info-circle'}"></i>
                <span>${message}</span>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; color: white; cursor: pointer; margin-left: 10px;">×</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }
    
    // Add hover effects
    document.querySelectorAll('.vehicle-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
            if (!this.classList.contains('selected')) {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
            }
        });
        
        card.addEventListener('mouseleave', function() {
            if (!this.classList.contains('selected')) {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = 'none';
            }
        });
    });
    
    seePricesBtn.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-2px)';
        this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    });
    
    seePricesBtn.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
        this.style.boxShadow = 'none';
    });
});
</script>

<?php require_once 'views/partials/footer.php'; ?> 