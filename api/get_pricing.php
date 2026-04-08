<?php
// Allow CORS for mobile app requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/taxi_pricing_calculator.php';

try {
    $pricingCalculator = new TaxiPricingCalculator($pdo);

    // 1. Get active taxi category pricing
    $stmt = $pdo->query("SELECT * FROM taxi_category_pricing WHERE is_active = 1 ORDER BY sort_order, display_name");
    $taxi_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Get current surge multiplier
    $currentSurge = $pricingCalculator->getCurrentSurgeStatus();
    $surgeMultiplier = !empty($currentSurge) ? (float)$currentSurge[0]['multiplier'] : 1.0;
    $surgeName = !empty($currentSurge) ? $currentSurge[0]['name'] : null;

    // 3. Get current event multiplier
    $currentEvents = $pricingCalculator->getCurrentEventStatus();
    $eventMultiplier = !empty($currentEvents) ? (float)$currentEvents[0]['multiplier'] : 1.0;
    $eventName = !empty($currentEvents) ? $currentEvents[0]['event_name'] : null;

    $finalMultiplier = $surgeMultiplier * $eventMultiplier;

    // 4. Fallback to legacy settings if no categories
    $useLegacy = empty($taxi_categories);
    $legacySettings = null;
    if ($useLegacy) {
        $stmt = $pdo->query("SELECT * FROM taxi_settings ORDER BY id DESC LIMIT 1");
        $legacySettings = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    echo json_encode([
        'success' => true,
        'categories' => $taxi_categories,
        'use_legacy' => $useLegacy,
        'legacy_settings' => $legacySettings,
        'surge' => [
            'active' => !empty($currentSurge),
            'multiplier' => $surgeMultiplier,
            'name' => $surgeName,
        ],
        'event' => [
            'active' => !empty($currentEvents),
            'multiplier' => $eventMultiplier,
            'name' => $eventName,
        ],
        'final_multiplier' => $finalMultiplier,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to load pricing data.',
        'details' => $e->getMessage(),
    ]);
}
