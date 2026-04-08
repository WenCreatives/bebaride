<?php
require_once 'config/database.php';
require_once 'includes/taxi_pricing_calculator.php';
require_once 'views/partials/header.php';

$page_title = 'Taxi Booking - Mapbox Version';

// Initialize Uber-style pricing calculator
$pricingCalculator = new TaxiPricingCalculator($pdo);

// Get taxi category pricing (PRIORITY 1)
$stmt = $pdo->query("SELECT * FROM taxi_category_pricing WHERE is_active = 1 ORDER BY sort_order, display_name");
$taxi_categories = $stmt->fetchAll();

// Get current surge and event status
$currentSurge = $pricingCalculator->getCurrentSurgeStatus();
$currentEvents = $pricingCalculator->getCurrentEventStatus();

// Fallback to old settings (PRIORITY 2 - only if no categories exist)
$use_legacy_pricing = empty($taxi_categories);
$stmt = $pdo->query("SELECT * FROM taxi_settings ORDER BY id DESC LIMIT 1");
$taxi_settings = $stmt->fetch();
$price_per_km = $taxi_settings ? (float)$taxi_settings['price_per_km'] : 50.0;
$base_fare = $taxi_settings ? (float)$taxi_settings['base_fare'] : 100.0;

// Show admin warning if using legacy pricing
if ($use_legacy_pricing) {
    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert" style="position: fixed; top: 20px; right: 20px; z-index: 10000; max-width: 400px;">
        <i class="fas fa-exclamation-triangle me-2"></i>
        <strong>Admin Notice:</strong> Using legacy pricing system. 
        <a href="admin/taxi_category_pricing.php" target="_blank" class="alert-link">Set up category pricing</a> for better control.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

// Show surge pricing notice if active
if (!empty($currentSurge)) {
    $surge = $currentSurge[0];
    $surgePercent = round(($surge['multiplier'] - 1) * 100);
    echo '<div class="alert alert-info alert-dismissible fade show" role="alert" style="position: fixed; top: 80px; right: 20px; z-index: 10000; max-width: 400px;">
        <i class="fas fa-bolt me-2"></i>
        <strong>Surge Pricing Active:</strong> ' . $surgePercent . '% increase due to ' . htmlspecialchars($surge['name']) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}

// Show event pricing notice if active
if (!empty($currentEvents)) {
    $event = $currentEvents[0];
    $eventPercent = round(($event['multiplier'] - 1) * 100);
    echo '<div class="alert alert-warning alert-dismissible fade show" role="alert" style="position: fixed; top: 140px; right: 20px; z-index: 10000; max-width: 400px;">
        <i class="fas fa-calendar-alt me-2"></i>
        <strong>Event Pricing Active:</strong> ' . $eventPercent . '% increase due to ' . htmlspecialchars($event['event_name']) . '
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>';
}
?>

<!-- Mapbox CSS and JS -->
<link href="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.css" rel="stylesheet">
<script src="https://api.mapbox.com/mapbox-gl-js/v2.15.0/mapbox-gl.js"></script>

<div class="container-fluid p-0">
<link rel="preload" as="image" href="https://images.pexels.com/photos/409701/pexels-photo-409701.jpeg?auto=compress&cs=tinysrgb&w=1800&q=60"/>
<section class="hero-section hero-live" style="background: linear-gradient(180deg, rgba(20, 30, 48, 0.35) 0%, rgba(36, 42, 56, 0.55) 100%), url('https://images.pexels.com/photos/409701/pexels-photo-409701.jpeg?auto=compress&cs=tinysrgb&w=1800&q=60'); background-size: cover; background-position: center; background-repeat: no-repeat; min-height: 92vh; display: flex; align-items: center; position: relative; margin: 0; padding: 0; width: 100%; height: 92vh;">
    <div class="container" style="position: relative; z-index: 2;">
        <div class="row justify-content-center text-center">
            <div class="col-12">
                <h1 class="display-3 fw-bold text-white mb-3" style="font-size: 56px; font-weight: 700; line-height: 1.2; letter-spacing: -0.02em;">Go anywhere with DriveNow Taxi's</h1>
                
                <!-- Booking Form -->
                <div class="booking-form" style="background: white; border-radius: 14px; padding: 16px; max-width: 500px; margin: 28px auto 0; box-shadow: 0 12px 24px rgba(0,0,0,0.12);">
                    <form action="process_taxi_booking.php" method="POST" id="taxi-booking-form">
                        <input type="hidden" name="pickup_lat" id="pickup_lat">
                        <input type="hidden" name="pickup_lng" id="pickup_lng">
                        <input type="hidden" name="dropoff_lat" id="dropoff_lat">
                        <input type="hidden" name="dropoff_lng" id="dropoff_lng">
                        <input type="hidden" name="distance_km" id="distance_km">
                        <input type="hidden" name="duration_minutes" id="duration_minutes">
                        <input type="hidden" name="total_amount" id="total_amount">
                        <input type="hidden" name="selected_vehicle" id="selected_vehicle">
                        
                        <!-- From Field -->
                        <div class="mb-3" style="margin-bottom: 10px !important; position: relative;">
                            <div style="position: relative;">
                                <input type="text" name="pickup_location" id="pickup_location" placeholder="From: address, airport, hotel" 
                                       style="width: 100%; padding: 8px 40px 8px 12px; border: 1px solid #e1e4ea; border-radius: 999px; font-size: 14px; outline: none; transition: border-color 0.2s;" required autocomplete="off">
                                <button type="button" id="current-location-btn" style="position: absolute; right: 42px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; background: #28a745; border: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.2s;" title="Use current location">
                                    <i class="fas fa-crosshairs" style="color: white; font-size: 10px;"></i>
                                </button>
                                <button type="button" id="pickup-options-btn" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; background: #1570ef; border: none; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer;">
                                    <i class="fas fa-map-marker-alt" style="color: white; font-size: 10px;"></i>
                                </button>
                            </div>
                            <!-- Autocomplete dropdown -->
                            <div id="pickup-autocomplete" style="display:none; position:absolute; left:0; right:0; background:#fff; border:1px solid #e9ecef; border-radius:10px; box-shadow:0 8px 20px rgba(0,0,0,0.12); margin-top:6px; z-index:1002; max-height:260px; overflow-y:auto;"></div>
                            <div style="margin-top: 6px; font-size: 12px; color: #6c757d;">
                                <i class="fas fa-info-circle"></i> 
                                <span id="location-status">Enter your pickup location or use current location</span>

                            </div>
                            <!-- Pickup location quick options -->
                            <div id="pickup-options-menu" style="display:none; position:absolute; left:0; right:0; background:#fff; border:1px solid #e9ecef; border-radius:10px; box-shadow:0 8px 20px rgba(0,0,0,0.12); margin-top:6px; text-align:left; z-index:1000;">
                                <button type="button" id="pickup-use-current" style="display:flex; align-items:center; gap:10px; width:100%; background:transparent; border:none; padding:10px 12px; cursor:pointer;">
                                    <i class="fas fa-location-arrow"></i>
                                    <span>Current location</span>
                                </button>
                                <button type="button" id="pickup-choose-map" style="display:flex; align-items:center; gap:10px; width:100%; background:transparent; border:none; padding:10px 12px; cursor:pointer;">
                                    <i class="fas fa-map-pin"></i>
                                    <span>Choose on map</span>
                                </button>
                            </div>
                        </div>
                        
                        <!-- To Field -->
                        <div class="mb-4" style="margin-bottom: 10px !important; position: relative;">
                            <div style="position: relative;">
                                <input type="text" name="dropoff_location" id="dropoff_location" placeholder="To: address, airport, hotel" 
                                       style="width: 100%; padding: 8px 40px 8px 12px; border: 1px solid #e1e4ea; border-radius: 999px; font-size: 14px; outline: none; transition: border-color 0.2s;" required autocomplete="off">
                                <button type="button" id="dropoff-options-btn" style="position: absolute; right: 14px; top: 50%; transform: translateY(-50%); width: 20px; height: 20px; background: #1570ef; border:none; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor:pointer;">
                                    <i class="fas fa-map-marker-alt" style="color: white; font-size: 10px;"></i>
                                </button>
                                </div>
                            <!-- Autocomplete dropdown -->
                            <div id="dropoff-autocomplete" style="display:none; position:absolute; left:0; right:0; background:#fff; border:1px solid #e9ecef; border-radius:10px; box-shadow:0 8px 20px rgba(0,0,0,0.12); margin-top:6px; z-index:1002; max-height:260px; overflow-y:auto;"></div>
                            <!-- Dropoff quick options -->
                            <div id="dropoff-options-menu" style="display:none; position:absolute; left:0; right:0; background:#fff; border:1px solid #e9ecef; border-radius:10px; box-shadow:0 8px 20px rgba(0,0,0,0.12); margin-top:6px; text-align:left; z-index:1000;">
                                <button type="button" id="dropoff-use-current" style="display:flex; align-items:center; gap:10px; width:100%; background:transparent; border:none; padding:10px 12px; cursor:pointer;">
                                    <i class="fas fa-location-arrow"></i>
                                    <span>Current location</span>
                                </button>
                                <button type="button" id="dropoff-choose-map" style="display:flex; align-items:center; gap:10px; width:100%; background:transparent; border:none; padding:10px 12px; cursor:pointer;">
                                    <i class="fas fa-map-pin"></i>
                                    <span>Choose on map</span>
                                </button>
                            </div>
                        </div>
                        
                        <!-- Action Button -->
                        <button type="button" id="see-prices-btn" style="width: 100%; background: #1570ef; color: white; border: none; border-radius: 999px; padding: 10px 12px; font-size: 14px; font-weight: 600; font-family: 'Inter', sans-serif; cursor: pointer; transition: all 0.2s; text-transform: uppercase; letter-spacing: 0.4px;">SEE PRICES</button>

                        <input type="hidden" name="price_per_km" value="<?php echo $price_per_km; ?>">
                        <input type="hidden" name="base_fare" value="<?php echo $base_fare; ?>">
                        <!-- Vehicle pills container (GetTransfer style) -->
                        <div id="vehicle-pricing" style="display: none; margin-top: 16px;">
                            <h3 style="font-size: 16px; font-weight: 600; color: #051036; margin-bottom: 8px; text-align: center;">Available Vehicles</h3>
                            <style>
                                .vehicle-pills-grid { display: grid; grid-template-columns: 1fr; gap: 8px; justify-content: center; }
                                @media (min-width: 768px) { .vehicle-pills-grid { grid-template-columns: repeat(2, 220px); } }
                                .vehicle-pill { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 999px; padding: 6px 8px; display: flex; align-items: center; gap: 8px; cursor: pointer; transition: box-shadow .2s ease, transform .2s ease; min-height: 50px; }
                                .vehicle-pill:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.08); transform: translateY(-1px); }
                                .vehicle-pill.selected { border-color: #1570ef; background: #f0f7ff; }
                                .vehicle-pill img { width: 42px; height: 24px; object-fit: contain; }
                                .vehicle-pill .meta { font-size: 9px; color: #6c757d; display: flex; gap: 8px; }
                                .vehicle-pill .text { display: flex; flex-direction: column; min-width: 0; }
                                .vehicle-pill .name { margin: 0; font-size: 11px; font-weight: 600; color: #051036; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
                                .vehicle-pill .meta { white-space: nowrap; }
                                .vehicle-pill .price { margin-left: auto; color: #28a745; font-weight: 700; font-size: 11px; white-space: nowrap; }
                                @media (max-width: 575px) {
                                    .vehicle-pills-grid { grid-template-columns: 1fr; }
                                }
                            </style>
                            <div class="vehicle-pills-grid">
                                <div class="vehicle-pill" onclick="selectVehicle('economy')">
                                    <img src="images/fleet/economy.png" alt="Economy">
                                    <div class="text">
                                        <div class="name">Economy</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 3</span><span><i class="fas fa-suitcase"></i> 2</span></div>
                                    </div>
                                    <div class="price" id="economy-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('compact')">
                                    <img src="images/fleet/compact.png" alt="Compact">
                                    <div class="text">
                                        <div class="name">Compact</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 4</span><span><i class="fas fa-suitcase"></i> 3</span></div>
                                    </div>
                                    <div class="price" id="compact-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('standard')">
                                    <img src="images/fleet/standard.png" alt="Standard">
                                    <div class="text">
                                        <div class="name">Standard</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 4</span><span><i class="fas fa-suitcase"></i> 4</span></div>
                                    </div>
                                    <div class="price" id="standard-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('luxury')">
                                    <img src="images/fleet/luxury.png" alt="Luxury">
                                    <div class="text">
                                        <div class="name">Luxury</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 4</span><span><i class="fas fa-suitcase"></i> 4</span></div>
                                    </div>
                                    <div class="price" id="luxury-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('suv')">
                                    <img src="images/fleet/suv.png" alt="SUV">
                                    <div class="text">
                                        <div class="name">SUV</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 6</span><span><i class="fas fa-suitcase"></i> 6</span></div>
                                    </div>
                                    <div class="price" id="suv-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('van')">
                                    <img src="images/fleet/van-fullsize.png" alt="VAN Full-size">
                                    <div class="text">
                                        <div class="name">VAN Full-size</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 8</span><span><i class="fas fa-suitcase"></i> 8</span></div>
                                    </div>
                                    <div class="price" id="van-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('minibus')">
                                    <img src="images/fleet/minibus.png" alt="MiniBus">
                                    <div class="text">
                                        <div class="name">MiniBus</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 12</span><span><i class="fas fa-suitcase"></i> 12</span></div>
                                    </div>
                                    <div class="price" id="minibus-price">from KSH 0</div>
                                </div>
                                <div class="vehicle-pill" onclick="selectVehicle('landcruiser')">
                                    <img src="images/fleet/landcruiser-safari.png" alt="LandCruiser Safari">
                                    <div class="text">
                                        <div class="name">LandCruiser Safari</div>
                                        <div class="meta"><span><i class="fas fa-user"></i> 7</span><span><i class="fas fa-suitcase"></i> 7</span></div>
                                    </div>
                                    <div class="price" id="landcruiser-price">from KSH 0</div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <!-- Results layout: left (vehicle options) | right (map) -->
        <div class="container" id="results-layout" style="display:none; margin-top: 16px; margin-bottom: 16px;">
        <style>
            .results-grid { display: grid; grid-template-columns: 1fr 1.4fr; gap: 16px; align-items: start; }
            @media (max-width: 991px) { .results-grid { grid-template-columns: 1fr; } }
            .results-card { background:#fff; border:1px solid #e9ecef; border-radius:12px; padding:12px; box-shadow:0 8px 20px rgba(0,0,0,0.06); }
            @media (max-width: 575px) {
                #results-left { margin-bottom: 14px; }
                .booking-form { border-radius: 16px !important; padding: 16px !important; }
            }
        </style>
        <div class="results-grid">
            <div id="results-left" class="results-card"></div>
            <div id="results-right" class="results-card">
                <div id="map" style="width: 100%; height: 460px; border-radius: 10px;"></div>
                </div>
            </div>
        </div>
    </div>
</section>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Mapbox access token - Replace with your actual token
    mapboxgl.accessToken = 'YOUR_MAPBOX_TOKEN_HERE';
    
    // Map and map artifacts
    let map = null;
    let pickupMarker = null;
    let dropoffMarker = null;
    const routeLayerIds = ['route-primary', 'route-alternative-1', 'route-alternative-2'];
    const routeSourceIds = ['route-primary', 'route-alternative-1', 'route-alternative-2'];
    
    const pickupLocationInput = document.getElementById('pickup_location');
    const dropoffLocationInput = document.getElementById('dropoff_location');
    const seePricesBtn = document.getElementById('see-prices-btn');
    const currentLocationBtn = document.getElementById('current-location-btn');
    const statusElement = document.getElementById('location-status');
    const vehiclePricing = document.getElementById('vehicle-pricing');
    const pickupOptionsBtn = document.getElementById('pickup-options-btn');
    const dropoffOptionsBtn = document.getElementById('dropoff-options-btn');
    const pickupOptionsMenu = document.getElementById('pickup-options-menu');
    const dropoffOptionsMenu = document.getElementById('dropoff-options-menu');
    const pickupUseCurrent = document.getElementById('pickup-use-current');
    const dropoffUseCurrent = document.getElementById('dropoff-use-current');
    const pickupChooseMap = document.getElementById('pickup-choose-map');
    const dropoffChooseMap = document.getElementById('dropoff-choose-map');
    
    // Pricing from admin settings
    const BASE_FARE = <?php echo json_encode($base_fare); ?>;
    const PRICE_PER_KM = <?php echo json_encode($price_per_km); ?>;

    // Mapbox Geocoding helpers for autocomplete
    function renderSuggestions(container, features, onSelect) {
        container.innerHTML = '';
        features.slice(0, 6).forEach(f => {
            const item = document.createElement('div');
            item.style.cssText = 'display:flex; align-items:center; gap:10px; padding:10px 12px; cursor:pointer; color:#051036;';
            const name = (f.place_name || '').replace(/"/g, '&quot;');
            item.innerHTML = `<i class=\"fas fa-map-marker-alt\" style=\"width:14px; color:#555;\"></i><span style=\"font-size:13px; color:#051036;\">${name}</span>`;
            item.addEventListener('click', () => onSelect(f));
            container.appendChild(item);
        });
        container.style.display = features.length ? 'block' : 'none';
    }
    function attachAutocomplete(inputEl, dropdownEl, setValues) {
        let controller = null;
        inputEl.addEventListener('input', () => {
            const q = inputEl.value.trim();
            if (q.length < 2) { dropdownEl.style.display = 'none'; return; }
            if (controller) controller.abort();
            controller = new AbortController();
            const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(q)}.json?access_token=${mapboxgl.accessToken}&autocomplete=true&limit=6&country=KE`;
            fetch(url, { signal: controller.signal })
                .then(r => r.json())
                .then(d => {
                    const features = (d && d.features) ? d.features : [];
                    renderSuggestions(dropdownEl, features, (feat) => {
                        inputEl.value = feat.place_name;
                        setValues(feat.center[1], feat.center[0]);
                        dropdownEl.style.display = 'none';
                    });
                })
                .catch(()=>{});
        });
        inputEl.addEventListener('blur', () => setTimeout(()=> dropdownEl.style.display='none', 200));
        inputEl.addEventListener('focus', () => { if (dropdownEl.childElementCount) dropdownEl.style.display='block'; });
    }
    
    // Initialize persistent map
    initializeMap();
    
    // Wire up autocomplete for pickup and dropoff
    attachAutocomplete(
        pickupLocationInput,
        document.getElementById('pickup-autocomplete'),
        (lat, lng) => {
            document.getElementById('pickup_lat').value = lat;
            document.getElementById('pickup_lng').value = lng;
            setMarker(lng, lat, 'pickup');
            if (map) map.flyTo({ center: [lng, lat], zoom: 13 });
        }
    );
    attachAutocomplete(
        dropoffLocationInput,
        document.getElementById('dropoff-autocomplete'),
        (lat, lng) => {
            document.getElementById('dropoff_lat').value = lat;
            document.getElementById('dropoff_lng').value = lng;
            setMarker(lng, lat, 'dropoff');
            if (map) map.flyTo({ center: [lng, lat], zoom: 13 });
        }
    );
    
    // Current location using simple browser geolocation (optional)
    currentLocationBtn.addEventListener('click', function() {
        // Show loading state
        currentLocationBtn.innerHTML = '<i class="fas fa-spinner fa-spin" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#6c757d';
        currentLocationBtn.disabled = true;
        
        statusElement.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Trying to get your location...';
        statusElement.style.color = '#6c757d';
        
        // Use simple browser geolocation with timeout
        getCurrentLocation();
    });

    // Toggle quick menus
    function toggleMenu(menu) {
        const isVisible = menu.style.display === 'block';
        pickupOptionsMenu.style.display = 'none';
        dropoffOptionsMenu.style.display = 'none';
        menu.style.display = isVisible ? 'none' : 'block';
    }
    pickupOptionsBtn.addEventListener('click', () => toggleMenu(pickupOptionsMenu));
    dropoffOptionsBtn.addEventListener('click', () => toggleMenu(dropoffOptionsMenu));
    document.addEventListener('click', (e) => {
        if (!e.target.closest('#pickup-options-btn') && !e.target.closest('#pickup-options-menu')) {
            pickupOptionsMenu.style.display = 'none';
        }
        if (!e.target.closest('#dropoff-options-btn') && !e.target.closest('#dropoff-options-menu')) {
            dropoffOptionsMenu.style.display = 'none';
        }
    });

    // Use current location for pickup/dropoff via quick menu
    pickupUseCurrent.addEventListener('click', () => {
        pickupOptionsMenu.style.display = 'none';
        getCurrentLocation();
    });
    dropoffUseCurrent.addEventListener('click', () => {
        dropoffOptionsMenu.style.display = 'none';
        // Reuse getCurrentLocation, then set dropoff instead of pickup
        const timeout = setTimeout(() => showLocationError('Location request timed out. Please use manual location.'), 10000);
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition((pos) => {
                clearTimeout(timeout);
                const lat = pos.coords.latitude; const lng = pos.coords.longitude;
                // Reverse geocode and set dropoff
                const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${lng},${lat}.json?access_token=${mapboxgl.accessToken}&types=address,poi,place`;
                fetch(url).then(r=>r.json()).then(data=>{
                    if (data.features && data.features.length>0) {
                        dropoffLocationInput.value = data.features[0].place_name;
                        document.getElementById('dropoff_lat').value = lat;
                        document.getElementById('dropoff_lng').value = lng;
                        setMarker(lng, lat, 'dropoff');
                        if (map) map.flyTo({ center:[lng,lat], zoom: 14 });
                    }
                }).catch(()=>{});
            }, ()=>{}, { enableHighAccuracy:false, timeout:8000, maximumAge:300000 });
        }
    });

    // Choose on map handlers
    function enableChooseOnMap(type) {
        toggleMenu(type === 'pickup' ? pickupOptionsMenu : dropoffOptionsMenu);
        showNotification(`Tap on the map to set ${type} location`, 'info');
        const handler = (e) => {
            const lngLat = e.lngLat;
            if (type === 'pickup') {
                setMarker(lngLat.lng, lngLat.lat, 'pickup');
                document.getElementById('pickup_lat').value = lngLat.lat;
                document.getElementById('pickup_lng').value = lngLat.lng;
            } else {
                setMarker(lngLat.lng, lngLat.lat, 'dropoff');
                document.getElementById('dropoff_lat').value = lngLat.lat;
                document.getElementById('dropoff_lng').value = lngLat.lng;
            }
            // Reverse geocode to fill input
            const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${lngLat.lng},${lngLat.lat}.json?access_token=${mapboxgl.accessToken}&types=address,poi,place`;
            fetch(url).then(r=>r.json()).then(data=>{
                const address = (data.features && data.features[0]) ? data.features[0].place_name : '';
                if (type === 'pickup') pickupLocationInput.value = address; else dropoffLocationInput.value = address;
            });
            map.off('click', handler);
        };
        map.on('click', handler);
    }
    pickupChooseMap.addEventListener('click', () => enableChooseOnMap('pickup'));
    dropoffChooseMap.addEventListener('click', () => enableChooseOnMap('dropoff'));
    
    function initializeMap() {
        try {
            map = new mapboxgl.Map({
                container: 'map',
                style: 'mapbox://styles/mapbox/streets-v11',
                center: [36.8172, -1.2921],
                zoom: 11
            });
            
            map.addControl(new mapboxgl.NavigationControl());
            map.addControl(new mapboxgl.GeolocateControl({
                positionOptions: { enableHighAccuracy: true },
                trackUserLocation: false
            }));
        } catch (e) {
            console.error('Map init error:', e);
        }
    }

    function setMarker(lng, lat, type) {
        if (!map) return;
        const color = type === 'pickup' ? '#27ae60' : '#e74c3c';
        if (type === 'pickup' && pickupMarker) pickupMarker.remove();
        if (type === 'dropoff' && dropoffMarker) dropoffMarker.remove();
        const marker = new mapboxgl.Marker({ color, scale: 1.1 }).setLngLat([lng, lat]).addTo(map);
        if (type === 'pickup') pickupMarker = marker; else dropoffMarker = marker;
    }
    
    function getCurrentLocation() {
        // Set a timeout to prevent infinite loading
        const timeout = setTimeout(() => {
            showLocationError('Location request timed out. Please use manual location.');
        }, 10000); // 10 second timeout
        
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    clearTimeout(timeout);
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    // Use Mapbox for reverse geocoding only
                    reverseGeocodeWithMapbox(lat, lng);
                    
                    // Update map marker and view
                    setMarker(lng, lat, 'pickup');
                    if (map) {
                        map.flyTo({ center: [lng, lat], zoom: 14 });
                    }
                },
                function(error) {
                    clearTimeout(timeout);
                    console.error('Geolocation error:', error);
                    
                    let errorMessage = 'Location unavailable. ';
                    switch(error.code) {
                        case 1:
                            errorMessage += 'Please allow location access in browser settings.';
                            break;
                        case 2:
                            errorMessage += 'Please try moving near a window or outdoors.';
                            break;
                        case 3:
                            errorMessage += 'Request timed out. Please try again.';
                            break;
                        default:
                            errorMessage += 'Please use manual location.';
                    }
                    
                    showLocationError(errorMessage);
                },
                {
                    enableHighAccuracy: false, // Use network-based location (faster)
                    timeout: 8000, // 8 second timeout
                    maximumAge: 300000 // 5 minutes cache
                }
            );
        } else {
            clearTimeout(timeout);
            showLocationError('Geolocation not supported. Please use manual location.');
        }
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
                    
                    // Update marker on map
                    setMarker(lng, lat, 'pickup');
                    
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
        
        // Show a less intrusive notification
        showNotification('Location detection failed. You can still enter addresses manually.', 'info');
        
        setTimeout(() => {
            currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
            currentLocationBtn.style.background = '#28a745';
            currentLocationBtn.disabled = false;
            
            setTimeout(() => {
                statusElement.innerHTML = '<i class="fas fa-info-circle"></i> Enter your pickup location or use current location';
                statusElement.style.color = '#6c757d';
            }, 3000);
        }, 2000);
    }
    
    function setManualLocation() {
        pickupLocationInput.value = 'Nairobi, Kenya';
        document.getElementById('pickup_lat').value = -1.2921;
        document.getElementById('pickup_lng').value = 36.8219;
        
        // Reset button state
        currentLocationBtn.innerHTML = '<i class="fas fa-crosshairs" style="color: white; font-size: 11px;"></i>';
        currentLocationBtn.style.background = '#28a745';
        currentLocationBtn.disabled = false;
        
        statusElement.innerHTML = '<i class="fas fa-check-circle"></i> Pickup set to Nairobi';
        statusElement.style.color = '#28a745';
        
        showNotification('Pickup location set to Nairobi. Now enter your destination!', 'success');
        
        // Focus on the destination field
        setTimeout(() => {
            document.getElementById('dropoff_location').focus();
        }, 1000);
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
        
        // Use Mapbox Directions API to get route (only show vehicles here)
        getRouteAndCalculatePrices(pickupLocation, dropoffLocation);
    });
    
    // (Book Now button removed by request)
    
    function getRouteAndCalculatePrices(pickup, dropoff, options = {}) {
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
                            
                            // Update map markers and draw routes
                            setMarker(pickupCoords.lng, pickupCoords.lat, 'pickup');
                            setMarker(dropoffCoords.lng, dropoffCoords.lat, 'dropoff');
                            drawRoutesOnMap(data.routes);
                            if (map) {
                                const bounds = new mapboxgl.LngLatBounds();
                                bounds.extend([pickupCoords.lng, pickupCoords.lat]);
                                bounds.extend([dropoffCoords.lng, dropoffCoords.lat]);
                                map.fitBounds(bounds, { padding: 60, maxZoom: 14 });
                            }
                            
                            showNotification(`Route found! Distance: ${distanceKm.toFixed(1)}km, Duration: ${durationMinutes.toFixed(0)}min`, 'success');
                            
                            // Show vehicle options with prices in left panel; show two-pane layout
                            showVehicleOptions(distanceKm, durationMinutes);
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

    function clearExistingRoutes() {
        if (!map) return;
        routeLayerIds.forEach(id => {
            if (map.getLayer(id)) map.removeLayer(id);
        });
        routeSourceIds.forEach(id => {
            if (map.getSource(id)) map.removeSource(id);
        });
    }

    function drawRoutesOnMap(routes) {
        if (!map || !routes || routes.length === 0) return;
        clearExistingRoutes();
        
        const primary = routes[0];
        map.addSource('route-primary', { type: 'geojson', data: { type: 'Feature', properties: {}, geometry: primary.geometry } });
        map.addLayer({
            id: 'route-primary',
            type: 'line',
            source: 'route-primary',
            layout: { 'line-join': 'round', 'line-cap': 'round' },
            paint: { 'line-color': '#667eea', 'line-width': 6, 'line-opacity': 0.9 }
        });
        
        if (routes.length > 1) {
            const alt1 = routes[1];
            map.addSource('route-alternative-1', { type: 'geojson', data: { type: 'Feature', properties: {}, geometry: alt1.geometry } });
            map.addLayer({
                id: 'route-alternative-1',
                type: 'line',
                source: 'route-alternative-1',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: { 'line-color': '#27ae60', 'line-width': 4, 'line-opacity': 0.7, 'line-dasharray': [2, 2] }
            });
        }
        if (routes.length > 2) {
            const alt2 = routes[2];
            map.addSource('route-alternative-2', { type: 'geojson', data: { type: 'Feature', properties: {}, geometry: alt2.geometry } });
            map.addLayer({
                id: 'route-alternative-2',
                type: 'line',
                source: 'route-alternative-2',
                layout: { 'line-join': 'round', 'line-cap': 'round' },
                paint: { 'line-color': '#e74c3c', 'line-width': 4, 'line-opacity': 0.7, 'line-dasharray': [4, 4] }
            });
        }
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
    
    function showVehicleOptions(distanceKm, durationMinutes) {
        // Reveal the GetTransfer-style pills and populate prices
        if (vehiclePricing) {
            vehiclePricing.style.display = 'block';
        }
        
        // Use Uber-style pricing if available, otherwise fallback to old system
        const categoryPricing = <?php echo json_encode($taxi_categories); ?>;
        
        if (categoryPricing && categoryPricing.length > 0) {
            // Use Uber-style pricing with travel time component
            categoryPricing.forEach(category => {
                const el = document.getElementById(`${category.category_name}-price`);
                if (el) {
                    // Uber-style formula: Base Fare + (Distance × Price/KM) + (Time × Price/Minute)
                    const baseFare = parseFloat(category.base_fare);
                    const distanceComponent = distanceKm * parseFloat(category.price_per_km);
                    const timeComponent = durationMinutes * parseFloat(category.waiting_time_rate || 0.00);
                    
                    // Apply surge and event multipliers if available
                    const surgeMultiplier = <?php echo !empty($currentSurge) ? $currentSurge[0]['multiplier'] : 1.0; ?>;
                    const eventMultiplier = <?php echo !empty($currentEvents) ? $currentEvents[0]['multiplier'] : 1.0; ?>;
                    const finalMultiplier = surgeMultiplier * eventMultiplier;
                    
                    const baseCalculation = baseFare + distanceComponent + timeComponent;
                    const finalPrice = Math.max(1, Math.round(baseCalculation * finalMultiplier)); // Minimum 1 KES
                    
                    el.textContent = `from KSH ${finalPrice.toLocaleString()}`;
                    
                    // Add pricing breakdown tooltip
                    el.title = `Base: KES ${baseFare.toLocaleString()} | Distance: KES ${distanceComponent.toLocaleString()} | Time: KES ${timeComponent.toLocaleString()}${finalMultiplier > 1 ? ` | Multiplier: ${finalMultiplier.toFixed(1)}x` : ''}`;
                }
            });
            
            // Default total to economy price
            const economyCategory = categoryPricing.find(cat => cat.category_name === 'economy');
            if (economyCategory) {
                const totalInput = document.getElementById('total_amount');
                if (totalInput) {
                    const baseFare = parseFloat(economyCategory.base_fare);
                    const distanceComponent = distanceKm * parseFloat(economyCategory.price_per_km);
                    const timeComponent = durationMinutes * parseFloat(economyCategory.waiting_time_rate || 0.00);
                    const surgeMultiplier = <?php echo !empty($currentSurge) ? $currentSurge[0]['multiplier'] : 1.0; ?>;
                    const eventMultiplier = <?php echo !empty($currentEvents) ? $currentEvents[0]['multiplier'] : 1.0; ?>;
                    const finalMultiplier = surgeMultiplier * eventMultiplier;
                    
                    const baseCalculation = baseFare + distanceComponent + timeComponent;
                    const defaultPrice = Math.max(1, Math.round(baseCalculation * finalMultiplier)); // Minimum 1 KES
                    totalInput.value = defaultPrice;
                }
            }
        } else {
            // Fallback to old multiplier system
            const basePrice = (BASE_FARE || 100) + distanceKm * (PRICE_PER_KM || 50);
            const multipliers = {
                economy: 1.0,
                compact: 1.2,
                standard: 1.5,
                luxury: 2.0,
                suv: 1.8,
                van: 2.2,
                minibus: 3.0,
                landcruiser: 2.5
            };
            Object.keys(multipliers).forEach(key => {
                const el = document.getElementById(`${key}-price`);
                if (el) {
                    const price = Math.round(basePrice * multipliers[key]);
                    el.textContent = `from KSH ${price.toLocaleString()}`;
                }
            });
            
            const totalInput = document.getElementById('total_amount');
            if (totalInput) totalInput.value = Math.round(basePrice);
        }
        
        seePricesBtn.innerHTML = 'SEE PRICES';
        seePricesBtn.disabled = false;
    }
    
    // Notification function
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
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
    
    // Form validation helpers
    function validateBookingForm() { return true; }

    function attemptSubmit(vehicleType) {
        if (!validateBookingForm()) return;
        
        const totalInput = document.getElementById('total_amount');
        const distanceKm = parseFloat(document.getElementById('distance_km').value || '0');
        const sv = document.getElementById('selected_vehicle');
        
        if (sv) sv.value = vehicleType;
        
        // Use category-based pricing if available
        const categoryPricing = <?php echo json_encode($taxi_categories); ?>;
        
        if (categoryPricing && categoryPricing.length > 0) {
            const selectedCategory = categoryPricing.find(cat => cat.category_name === vehicleType);
            if (selectedCategory && totalInput) {
                const baseFare = parseFloat(selectedCategory.base_fare);
                const distanceComponent = distanceKm * parseFloat(selectedCategory.price_per_km);
                const timeComponent = parseFloat(document.getElementById('duration_minutes').value || 0) * parseFloat(selectedCategory.waiting_time_rate || 0.00);
                
                const surgeMultiplier = <?php echo !empty($currentSurge) ? $currentSurge[0]['multiplier'] : 1.0; ?>;
                const eventMultiplier = <?php echo !empty($currentEvents) ? $currentEvents[0]['multiplier'] : 1.0; ?>;
                const finalMultiplier = surgeMultiplier * eventMultiplier;
                
                const baseCalculation = baseFare + distanceComponent + timeComponent;
                const finalPrice = Math.max(1, Math.round(baseCalculation * finalMultiplier)); // Minimum 1 KES
                totalInput.value = finalPrice;
            }
        } else {
            // Fallback to old multiplier system
            const basePrice = (BASE_FARE || 100) + distanceKm * (PRICE_PER_KM || 50);
            const multipliers = { economy:1.0, compact:1.2, standard:1.5, luxury:2.0, suv:1.8, van:2.2, minibus:3.0, landcruiser:2.5 };
            const m = multipliers[vehicleType] || 1.0;
            if (totalInput) totalInput.value = Math.round(basePrice * m);
        }
        
        // Open lightweight modal form to collect email/phone and date/time
        openQuickContactModal();
    }

    function openQuickContactModal() {
        // Remove existing modal if any
        const existing = document.getElementById('quick-contact-modal');
        if (existing) existing.remove();
        const modal = document.createElement('div');
        modal.id = 'quick-contact-modal';
        modal.style.cssText = 'position:fixed; inset:0; background:rgba(0,0,0,0.5); display:flex; align-items:center; justify-content:center; z-index:10000;';
        modal.innerHTML = `
            <div style="background:#fff; border-radius:14px; padding:22px; width: 460px; max-width: 94vw; box-shadow:0 12px 30px rgba(0,0,0,.2);">
                <h5 style="margin:0 0 10px 0;">Finish booking</h5>
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                    <div style="grid-column:1 / span 2;">
                        <label style="font-size:12px; color:#6c757d;">Email</label>
                        <input type="email" id="qc_email" class="form-control" placeholder="you@example.com" required style="height:48px;">
                    </div>
                    <div style="grid-column:1 / span 2;">
                        <label style="font-size:12px; color:#6c757d;">Full Name</label>
                        <input type="text" id="qc_name" class="form-control" placeholder="Your full name" required style="height:48px;">
                    </div>
                    <div style="grid-column:1 / span 2;">
                        <label style="font-size:12px; color:#6c757d;">Phone</label>
                        <input type="text" id="qc_phone" class="form-control" placeholder="+2547..." required style="height:48px;">
                    </div>
                    <div>
                        <label style="font-size:12px; color:#6c757d;">Ride date</label>
                        <input type="date" id="qc_date" class="form-control" required style="height:48px;">
                    </div>
                    <div>
                        <label style="font-size:12px; color:#6c757d;">Pick-up time</label>
                        <input type="time" id="qc_time" class="form-control" required style="height:48px;">
                    </div>
                </div>
                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:16px;">
                    <button id="qc_cancel" class="btn btn-secondary" style="height:48px; padding:0 20px; font-size:16px;">Cancel</button>
                    <button id="qc_confirm" class="btn btn-primary" style="height:48px; padding:0 24px; font-size:16px;">Confirm</button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        
        // Prefill date/time: now and +1 hour
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('qc_date').value = today;
        const now = new Date();
        now.setHours(now.getHours() + 1);
        document.getElementById('qc_time').value = now.toTimeString().slice(0,5);
        
        document.getElementById('qc_cancel').onclick = () => modal.remove();
        document.getElementById('qc_confirm').onclick = () => {
            const email = document.getElementById('qc_email').value.trim();
            const name = document.getElementById('qc_name').value.trim();
            const phone = document.getElementById('qc_phone').value.trim();
            const date = document.getElementById('qc_date').value;
            const time = document.getElementById('qc_time').value;
            if (!name || !email || !/.+@.+\..+/.test(email) || !phone || !date || !time) {
                showNotification('Please fill name, email, phone, date and time correctly.', 'error');
                return;
            }
            // Populate real form hidden fields
            appendHidden('customer_name', name);
            appendHidden('customer_email', email);
            appendHidden('customer_phone', phone);
            appendHidden('pickup_date', date);
            appendHidden('pickup_time', time);
            appendHidden('passengers', '1');
            appendHidden('payment_method', 'counter');
            // Derive a temporary customer name from the email to satisfy server validation
            const derivedName = email.includes('@') ? email.split('@')[0] : 'Taxi Customer';
            appendHidden('customer_name', derivedName);
            appendHidden('terms', '1');

            // Provide safe defaults if route details are missing
            const form = document.getElementById('taxi-booking-form');
            const distanceInput = document.getElementById('distance_km');
            const durationInput = document.getElementById('duration_minutes');
            const totalInput = document.getElementById('total_amount');
            if (!distanceInput.value) {
                distanceInput.value = '10'; // default 10 km
            }
            if (!durationInput.value) {
                durationInput.value = '30'; // default 30 minutes
            }
            if (!totalInput.value) {
                const baseFareEl = form.querySelector('input[name="base_fare"]');
                const pricePerKmEl = form.querySelector('input[name="price_per_km"]');
                const baseFare = parseFloat(baseFareEl ? baseFareEl.value : '100') || 100;
                const pricePerKm = parseFloat(pricePerKmEl ? pricePerKmEl.value : '50') || 50;
                totalInput.value = Math.round(baseFare + parseFloat(distanceInput.value) * pricePerKm);
            }

            document.getElementById('taxi-booking-form').submit();
        };
    }
    
    function openEnhancedBookingModal() {
        // Remove existing modal if any
        const existing = document.getElementById('enhanced-booking-modal');
        if (existing) existing.remove();
        
        const modal = document.createElement('div');
        modal.id = 'enhanced-booking-modal';
        modal.style.cssText = 'position:fixed; inset:0; background:rgba(0,0,0,0.6); display:flex; align-items:center; justify-content:center; z-index:10000; backdrop-filter: blur(3px);';
        
        const pickupLoc = pickupLocationInput.value || 'Not specified';
        const dropoffLoc = dropoffLocationInput.value || 'Not specified';
        
        modal.innerHTML = `
            <div style="background:#fff; border-radius:16px; padding:24px; width: 500px; max-width: 95vw; box-shadow: 0 20px 50px rgba(0,0,0,0.2); animation: modalSlideIn 0.3s ease-out;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; border-bottom: 1px solid #e9ecef; padding-bottom: 16px;">
                    <h4 style="margin:0; color:#051036; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-taxi" style="color: #28a745;"></i>
                        Complete Your Taxi Booking
                    </h4>
                    <button id="eb_close" style="background: none; border: none; font-size: 20px; color: #6c757d; cursor: pointer; padding: 4px;">×</button>
                </div>
                
                <!-- Trip Summary -->
                <div style="background: #f8f9fa; border-radius: 12px; padding: 16px; margin-bottom: 20px;">
                    <h6 style="margin: 0 0 8px 0; color: #051036; font-weight: 600;">Trip Summary</h6>
                    <div style="display: flex; flex-direction: column; gap: 8px; font-size: 14px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-circle" style="color: #28a745; font-size: 8px;"></i>
                            <span style="color: #051036; font-weight: 500;">From:</span>
                            <span style="color: #6c757d;">${pickupLoc}</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-map-marker-alt" style="color: #dc3545; font-size: 12px;"></i>
                            <span style="color: #051036; font-weight: 500;">To:</span>
                            <span style="color: #6c757d;">${dropoffLoc}</span>
                        </div>
                    </div>
                </div>
                
                <!-- Booking Form -->
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                    <div style="grid-column:1 / span 2;">
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Full Name</label>
                        <input type="text" id="eb_name" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" placeholder="Enter your full name" required>
                    </div>
                    <div>
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Email Address</label>
                        <input type="email" id="eb_email" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" placeholder="you@example.com" required>
                    </div>
                    <div>
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Phone Number</label>
                        <input type="text" id="eb_phone" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" placeholder="+254..." required>
                    </div>
                    <div>
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Ride Date</label>
                        <input type="date" id="eb_date" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                    </div>
                    <div>
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Pick-up Time</label>
                        <input type="time" id="eb_time" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                    </div>
                    <div>
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Passengers</label>
                        <select id="eb_passengers" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s;" required>
                            <option value="1">1 Passenger</option>
                            <option value="2">2 Passengers</option>
                            <option value="3">3 Passengers</option>
                            <option value="4">4 Passengers</option>
                            <option value="5">5+ Passengers</option>
                        </select>
                    </div>
                    <div style="grid-column:1 / span 2;">
                        <label style="font-size:14px; color:#051036; font-weight: 600; display: block; margin-bottom: 6px;">Special Instructions (Optional)</label>
                        <textarea id="eb_instructions" style="width: 100%; padding: 12px; border: 1px solid #e1e4ea; border-radius: 8px; font-size: 14px; outline: none; transition: border-color 0.2s; resize: none;" rows="2" placeholder="Any special requests or instructions..."></textarea>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div style="display:flex; justify-content:space-between; align-items: center; gap:12px; margin-top:24px; padding-top: 16px; border-top: 1px solid #e9ecef;">
                    <button id="eb_cancel" style="background: #f8f9fa; color: #6c757d; border: 1px solid #e9ecef; border-radius: 8px; padding: 12px 24px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;">Cancel</button>
                    <button id="eb_confirm" style="background: #28a745; color: white; border: none; border-radius: 8px; padding: 12px 32px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-check"></i>
                        Confirm Booking
                    </button>
                </div>
            </div>
            
            <style>
                @keyframes modalSlideIn {
                    from { opacity: 0; transform: scale(0.9) translateY(-20px); }
                    to { opacity: 1; transform: scale(1) translateY(0); }
                }
                #enhanced-booking-modal input:focus, #enhanced-booking-modal select:focus, #enhanced-booking-modal textarea:focus {
                    border-color: #28a745;
                    box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
                }
                #eb_confirm:hover {
                    background: #218838;
                    transform: translateY(-1px);
                    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
                }
                #eb_cancel:hover {
                    background: #e9ecef;
                    border-color: #adb5bd;
                }
            </style>
        `;
        
        document.body.appendChild(modal);
        
        // Set default date to today
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('eb_date').value = today;
        
        // Set default time to current time + 1 hour
        const now = new Date();
        now.setHours(now.getHours() + 1);
        const timeString = now.toTimeString().slice(0, 5);
        document.getElementById('eb_time').value = timeString;
        
        // Event handlers
        document.getElementById('eb_close').onclick = () => modal.remove();
        document.getElementById('eb_cancel').onclick = () => modal.remove();
        
        document.getElementById('eb_confirm').onclick = () => {
            const name = document.getElementById('eb_name').value.trim();
            const email = document.getElementById('eb_email').value.trim();
            const phone = document.getElementById('eb_phone').value.trim();
            const date = document.getElementById('eb_date').value;
            const time = document.getElementById('eb_time').value;
            const passengers = document.getElementById('eb_passengers').value;
            const instructions = document.getElementById('eb_instructions').value.trim();
            
            // Validation
            if (!name || !email || !phone || !date || !time) {
                showNotification('Please fill in all required fields.', 'error');
                return;
            }
            
            if (!/.+@.+\..+/.test(email)) {
                showNotification('Please enter a valid email address.', 'error');
                return;
            }
            
            // Show loading state
            const confirmBtn = document.getElementById('eb_confirm');
            confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            confirmBtn.disabled = true;
            
            // Populate form fields and submit
            appendHidden('customer_name', name);
            appendHidden('customer_email', email);
            appendHidden('customer_phone', phone);
            appendHidden('pickup_date', date);
            appendHidden('pickup_time', time);
            appendHidden('passengers', passengers);
            appendHidden('instructions', instructions);
            appendHidden('payment_method', 'counter');
            appendHidden('terms', '1');
            
            // Set basic defaults if no route calculated yet
            if (!document.getElementById('distance_km').value) {
                appendHidden('distance_km', '10');
                appendHidden('duration_minutes', '30');
                appendHidden('total_amount', '600');
            }
            
            // Submit the form
            setTimeout(() => {
                document.getElementById('taxi-booking-form').submit();
            }, 500);
        };
        
        // Focus first input
        setTimeout(() => {
            document.getElementById('eb_name').focus();
        }, 100);
    }

    function appendHidden(name, value) {
        let input = document.querySelector(`input[name="${name}"]`);
        if (!input) {
            input = document.createElement('input');
            input.type = 'hidden';
            input.name = name;
            document.getElementById('taxi-booking-form').appendChild(input);
        }
        input.value = value;
    }
    
    // Global function for vehicle selection: highlight pill and enable booking
    window.selectVehicle = function(vehicleType) {
        document.querySelectorAll('.vehicle-pill').forEach(p => p.classList.remove('selected'));
        const selected = event.target.closest('.vehicle-pill');
        if (selected) selected.classList.add('selected');
        window.selectedVehicle = vehicleType;
        // Replace button text to BOOK NOW
        if (seePricesBtn) {
            seePricesBtn.innerHTML = 'BOOK NOW';
            seePricesBtn.disabled = false;
            seePricesBtn.onclick = function() { attemptSubmit(vehicleType); };
        }

        // Reveal results layout with map on the right
        const layout = document.getElementById('results-layout');
        if (layout) {
            layout.style.display = 'block';
            const left = document.getElementById('results-left');
            const pills = document.getElementById('vehicle-pricing');
            if (left && pills && pills.parentElement !== left) {
                left.innerHTML = '';
                // Move booking form to the left column (top)
                const bookingForm = document.querySelector('.booking-form');
                if (bookingForm) {
                    // Normalize styles when embedded in the card
                    bookingForm.style.maxWidth = '100%';
                    bookingForm.style.margin = '0 0 8px 0';
                    bookingForm.style.boxShadow = 'none';
                    bookingForm.style.border = 'none';
                    bookingForm.style.padding = '8px';
                    left.appendChild(bookingForm);
                }
                // Then append the vehicle list
                left.appendChild(pills);
            }
            // Ensure map resizes correctly after becoming visible
        setTimeout(() => {
                try {
                    if (map && typeof map.resize === 'function') {
                        map.resize();
                        const pl = parseFloat(document.getElementById('pickup_lat').value);
                        const pL = parseFloat(document.getElementById('pickup_lng').value);
                        const dl = parseFloat(document.getElementById('dropoff_lat').value);
                        const dL = parseFloat(document.getElementById('dropoff_lng').value);
                        if (!isNaN(pl) && !isNaN(pL) && !isNaN(dl) && !isNaN(dL)) {
                            const bounds = new mapboxgl.LngLatBounds();
                            bounds.extend([pL, pl]);
                            bounds.extend([dL, dl]);
                            map.fitBounds(bounds, { padding: 60, maxZoom: 14 });
                        }
                    }
                } catch (e) { /* noop */ }
            }, 50);
        }
    };
});
</script>

<?php require_once 'views/partials/footer.php'; ?>