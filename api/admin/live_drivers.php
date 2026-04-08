<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit(); }

ob_start();
require_once __DIR__ . '/../../config/database.php';
ob_end_clean();

try {
    $stmt = $pdo->query("
        SELECT d.id, d.name, d.phone, d.status, d.vehicle_model, d.vehicle_plate, d.vehicle_color,
               d.current_lat, d.current_lng, d.last_seen, d.average_rating, d.is_active,
               b.id AS booking_id, b.pickup_location, b.dropoff_location, b.customer_name, b.booking_status
        FROM drivers d
        LEFT JOIN taxi_bookings b ON b.driver_id = d.id AND b.booking_status IN ('accepted','driver_arriving','driver_arrived','ride_started')
        WHERE d.is_active = 1 AND d.current_lat IS NOT NULL AND d.current_lng IS NOT NULL
        ORDER BY d.last_seen DESC
    ");
    $drivers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success' => true, 'drivers' => $drivers]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
