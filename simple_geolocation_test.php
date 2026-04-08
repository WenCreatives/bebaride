<!DOCTYPE html>
<html>
<head>
    <title>Simple Geolocation Test</title>
    <style>
        body { font-family: Arial; padding: 20px; }
        .result { margin: 10px 0; padding: 10px; border-radius: 5px; }
        .success { background: #d4edda; color: #155724; }
        .error { background: #f8d7da; color: #721c24; }
        .info { background: #d1ecf1; color: #0c5460; }
        button { padding: 10px 20px; margin: 5px; }
    </style>
</head>
<body>
    <h1>Simple Geolocation Test</h1>
    
    <div class="result info">
        <strong>Current URL:</strong> <span id="current-url"></span><br>
        <strong>Protocol:</strong> <span id="protocol"></span><br>
        <strong>HTTPS:</strong> <span id="https-status"></span><br>
        <strong>Geolocation Available:</strong> <span id="geolocation-available"></span>
    </div>
    
    <button onclick="testSimple()">Simple Test</button>
    <button onclick="testWithOptions()">Test with Options</button>
    <button onclick="testPermission()">Test Permission</button>
    
    <div id="results"></div>
    
    <script>
        // Show current info
        document.getElementById('current-url').textContent = window.location.href;
        document.getElementById('protocol').textContent = window.location.protocol;
        document.getElementById('https-status').textContent = window.location.protocol === 'https:' ? 'YES' : 'NO';
        document.getElementById('geolocation-available').textContent = navigator.geolocation ? 'YES' : 'NO';
        
        function addResult(message, type = 'info') {
            const div = document.createElement('div');
            div.className = `result ${type}`;
            div.innerHTML = `<strong>${new Date().toLocaleTimeString()}:</strong> ${message}`;
            document.getElementById('results').appendChild(div);
        }
        
        function testSimple() {
            addResult('Starting simple geolocation test...', 'info');
            
            if (!navigator.geolocation) {
                addResult('Geolocation not supported by browser', 'error');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    addResult(`SUCCESS! Lat: ${position.coords.latitude}, Lng: ${position.coords.longitude}`, 'success');
                    addResult(`Accuracy: ${position.coords.accuracy}m`, 'info');
                },
                function(error) {
                    let errorText = `ERROR ${error.code}: `;
                    switch(error.code) {
                        case 1: errorText += 'PERMISSION DENIED'; break;
                        case 2: errorText += 'POSITION UNAVAILABLE'; break;
                        case 3: errorText += 'TIMEOUT'; break;
                        default: errorText += 'UNKNOWN ERROR'; break;
                    }
                    errorText += ` (${error.message})`;
                    addResult(errorText, 'error');
                }
            );
        }
        
        function testWithOptions() {
            addResult('Testing with specific options...', 'info');
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    addResult(`SUCCESS with options! Accuracy: ${position.coords.accuracy}m`, 'success');
                },
                function(error) {
                    addResult(`ERROR with options: ${error.code} - ${error.message}`, 'error');
                },
                {
                    enableHighAccuracy: false,
                    timeout: 10000,
                    maximumAge: 300000
                }
            );
        }
        
        function testPermission() {
            addResult('Testing permission status...', 'info');
            
            // Check if we can access geolocation
            if (navigator.permissions) {
                navigator.permissions.query({name: 'geolocation'}).then(function(result) {
                    addResult(`Permission status: ${result.state}`, result.state === 'granted' ? 'success' : 'error');
                });
            } else {
                addResult('Permissions API not available', 'info');
            }
        }
    </script>
</body>
</html> 