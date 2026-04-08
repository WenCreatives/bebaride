<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Geolocation Test</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        .status { margin: 10px 0; padding: 10px; border-radius: 5px; }
        .info { background: #d1ecf1; border: 1px solid #bee5eb; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; }
        button { padding: 10px 20px; margin: 10px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>Geolocation Test Page</h1>
    
    <div class="status info">
        <strong>Protocol:</strong> <span id="protocol"></span><br>
        <strong>HTTPS:</strong> <span id="https-status"></span><br>
        <strong>Geolocation Supported:</strong> <span id="geolocation-supported"></span>
    </div>
    
    <button onclick="testGeolocation()">Test Geolocation</button>
    <button onclick="testWithHighAccuracy()">Test High Accuracy</button>
    <button onclick="testWithLowAccuracy()">Test Low Accuracy</button>
    
    <div id="results"></div>
    
    <script>
        // Display initial info
        document.getElementById('protocol').textContent = window.location.protocol;
        document.getElementById('https-status').textContent = window.location.protocol === 'https:' ? 'Yes' : 'No';
        document.getElementById('geolocation-supported').textContent = navigator.geolocation ? 'Yes' : 'No';
        
        function addResult(message, type = 'info') {
            const div = document.createElement('div');
            div.className = `status ${type}`;
            div.innerHTML = `<strong>${new Date().toLocaleTimeString()}:</strong> ${message}`;
            document.getElementById('results').appendChild(div);
        }
        
        function testGeolocation() {
            addResult('Starting geolocation test...', 'info');
            
            if (!navigator.geolocation) {
                addResult('Geolocation not supported by browser', 'error');
                return;
            }
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    addResult(`Success! Lat: ${position.coords.latitude}, Lng: ${position.coords.longitude}`, 'success');
                    addResult(`Accuracy: ${position.coords.accuracy}m`, 'info');
                    addResult(`Timestamp: ${new Date(position.timestamp)}`, 'info');
                },
                function(error) {
                    let errorMessage = `Error ${error.code}: `;
                    switch(error.code) {
                        case 1: errorMessage += 'Permission denied'; break;
                        case 2: errorMessage += 'Position unavailable'; break;
                        case 3: errorMessage += 'Timeout'; break;
                        default: errorMessage += 'Unknown error'; break;
                    }
                    errorMessage += ` (${error.message})`;
                    addResult(errorMessage, 'error');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 60000
                }
            );
        }
        
        function testWithHighAccuracy() {
            addResult('Testing with high accuracy...', 'info');
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    addResult(`High accuracy success! Accuracy: ${position.coords.accuracy}m`, 'success');
                },
                function(error) {
                    addResult(`High accuracy failed: ${error.message}`, 'error');
                },
                {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 300000
                }
            );
        }
        
        function testWithLowAccuracy() {
            addResult('Testing with low accuracy...', 'info');
            
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    addResult(`Low accuracy success! Accuracy: ${position.coords.accuracy}m`, 'success');
                },
                function(error) {
                    addResult(`Low accuracy failed: ${error.message}`, 'error');
                },
                {
                    enableHighAccuracy: false,
                    timeout: 20000,
                    maximumAge: 600000
                }
            );
        }
    </script>
</body>
</html> 