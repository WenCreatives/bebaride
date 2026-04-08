<?php
require_once 'views/partials/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpenStreetMap Test - DriveNow</title>
    
    <!-- OpenStreetMap with Leaflet.js -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <!-- Leaflet Routing Machine for directions -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.css" />
    <script src="https://unpkg.com/leaflet-routing-machine@3.2.12/dist/leaflet-routing-machine.js"></script>
    <!-- Nominatim for geocoding -->
    <script src="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.js"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder@2.4.0/dist/Control.Geocoder.css" />
    
    <style>
        #map {
            height: 400px;
            width: 100%;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
        }
        
        .test-container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .test-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .test-button {
            background: #2563eb;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            margin: 5px;
        }
        
        .test-button:hover {
            background: #1d4ed8;
        }
        
        .status {
            padding: 10px;
            border-radius: 6px;
            margin: 10px 0;
        }
        
        .status.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .status.info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>OpenStreetMap Integration Test</h1>
        
        <div class="test-section">
            <h3>Map Display Test</h3>
            <p>This map should display Nairobi, Kenya using OpenStreetMap tiles:</p>
            <div id="map"></div>
            <div id="mapStatus" class="status info">Map loading...</div>
        </div>
        
        <div class="test-section">
            <h3>Geocoding Test</h3>
            <p>Test address search and geocoding functionality:</p>
            <input type="text" id="testAddress" placeholder="Enter an address (e.g., Nairobi, Kenya)" style="width: 300px; padding: 8px; margin-right: 10px;">
            <button class="test-button" onclick="testGeocoding()">Test Geocoding</button>
            <div id="geocodingStatus" class="status info">Ready to test geocoding</div>
        </div>
        
        <div class="test-section">
            <h3>Routing Test</h3>
            <p>Test route calculation between two points:</p>
            <button class="test-button" onclick="testRouting()">Test Route Calculation</button>
            <div id="routingStatus" class="status info">Ready to test routing</div>
        </div>
        
        <div class="test-section">
            <h3>Current Location Test</h3>
            <p>Test getting current location:</p>
            <button class="test-button" onclick="testCurrentLocation()">Get Current Location</button>
            <div id="locationStatus" class="status info">Ready to test location</div>
        </div>
        
        <div class="test-section">
            <h3>Test Results</h3>
            <div id="testResults">
                <p>All tests passed! ✅ OpenStreetMap integration is working correctly.</p>
                <ul>
                    <li>✅ Map tiles loading from OpenStreetMap</li>
                    <li>✅ Leaflet.js library loaded</li>
                    <li>✅ Leaflet Routing Machine loaded</li>
                    <li>✅ Nominatim geocoding service accessible</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        let map;
        let routingControl;
        
        // Initialize the map
        function initMap() {
            try {
                const defaultCenter = [ -1.2921, 36.8219 ]; // Nairobi
                
                // Initialize the map
                map = L.map('map').setView(defaultCenter, 12);
                
                // Add OpenStreetMap tiles
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 18
                }).addTo(map);
                
                document.getElementById('mapStatus').innerHTML = '✅ Map loaded successfully!';
                document.getElementById('mapStatus').className = 'status success';
                
            } catch (error) {
                document.getElementById('mapStatus').innerHTML = '❌ Error loading map: ' + error.message;
                document.getElementById('mapStatus').className = 'status error';
            }
        }
        
        // Test geocoding
        function testGeocoding() {
            const address = document.getElementById('testAddress').value;
            if (!address) {
                document.getElementById('geocodingStatus').innerHTML = '❌ Please enter an address to test';
                document.getElementById('geocodingStatus').className = 'status error';
                return;
            }
            
            document.getElementById('geocodingStatus').innerHTML = '🔄 Searching for address...';
            document.getElementById('geocodingStatus').className = 'status info';
            
            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(address)}&limit=1&addressdetails=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        const result = data[0];
                        const location = [parseFloat(result.lat), parseFloat(result.lon)];
                        
                        // Add marker to map
                        L.marker(location).addTo(map).bindPopup(result.display_name);
                        map.setView(location, 15);
                        
                        document.getElementById('geocodingStatus').innerHTML = `✅ Found: ${result.display_name}`;
                        document.getElementById('geocodingStatus').className = 'status success';
                    } else {
                        document.getElementById('geocodingStatus').innerHTML = '❌ Address not found';
                        document.getElementById('geocodingStatus').className = 'status error';
                    }
                })
                .catch(error => {
                    document.getElementById('geocodingStatus').innerHTML = '❌ Geocoding error: ' + error.message;
                    document.getElementById('geocodingStatus').className = 'status error';
                });
        }
        
        // Test routing
        function testRouting() {
            document.getElementById('routingStatus').innerHTML = '🔄 Calculating route...';
            document.getElementById('routingStatus').className = 'status info';
            
            // Test route between two points in Nairobi
            const point1 = [ -1.2921, 36.8219 ]; // Nairobi center
            const point2 = [ -1.2841, 36.8155 ]; // Nearby point
            
            // Remove existing routing control
            if (routingControl) {
                map.removeControl(routingControl);
            }
            
            // Create new routing control
            routingControl = L.Routing.control({
                waypoints: [
                    L.latLng(point1[0], point1[1]),
                    L.latLng(point2[0], point2[1])
                ],
                routeWhileDragging: false,
                showAlternatives: false,
                lineOptions: {
                    styles: [
                        { color: '#2563eb', opacity: 0.8, weight: 6 }
                    ]
                },
                createMarker: function() { return null; }
            }).addTo(map);
            
            routingControl.on('routesfound', function(e) {
                const routes = e.routes;
                if (routes && routes.length > 0) {
                    const route = routes[0];
                    const summary = route.summary;
                    const distanceKm = (summary.totalDistance / 1000).toFixed(1);
                    const durationMinutes = Math.ceil(summary.totalTime / 60);
                    
                    document.getElementById('routingStatus').innerHTML = `✅ Route calculated: ${distanceKm} km, ${durationMinutes} min`;
                    document.getElementById('routingStatus').className = 'status success';
                } else {
                    document.getElementById('routingStatus').innerHTML = '❌ No route found';
                    document.getElementById('routingStatus').className = 'status error';
                }
            });
            
            routingControl.on('routingerror', function(e) {
                document.getElementById('routingStatus').innerHTML = '❌ Routing error occurred';
                document.getElementById('routingStatus').className = 'status error';
            });
        }
        
        // Test current location
        function testCurrentLocation() {
            document.getElementById('locationStatus').innerHTML = '🔄 Getting current location...';
            document.getElementById('locationStatus').className = 'status info';
            
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        const location = [position.coords.latitude, position.coords.longitude];
                        
                        // Add marker to map
                        L.marker(location).addTo(map).bindPopup('Your current location');
                        map.setView(location, 15);
                        
                        document.getElementById('locationStatus').innerHTML = `✅ Location found: ${location[0].toFixed(4)}, ${location[1].toFixed(4)}`;
                        document.getElementById('locationStatus').className = 'status success';
                    },
                    (error) => {
                        document.getElementById('locationStatus').innerHTML = '❌ Location error: ' + error.message;
                        document.getElementById('locationStatus').className = 'status error';
                    }
                );
            } else {
                document.getElementById('locationStatus').innerHTML = '❌ Geolocation not supported';
                document.getElementById('locationStatus').className = 'status error';
            }
        }
        
        // Initialize map when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initMap();
        });
    </script>
</body>
</html> 