<?php
/**
 * Uber-Style Taxi Pricing Calculator
 * Handles travel time, surge pricing, and event-based pricing
 */
class TaxiPricingCalculator {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Calculate Uber-style fare with all components
     */
    public function calculateFare($categoryName, $distanceKm, $travelTimeMinutes, $bookingTime = null) {
        if (!$bookingTime) {
            $bookingTime = new DateTime();
        }
        
        // Get category pricing
        $category = $this->getCategoryPricing($categoryName);
        if (!$category) {
            throw new Exception("Category not found: $categoryName");
        }
        
        // Calculate base fare components
        $baseFare = $category['base_fare'];
        $distanceComponent = $distanceKm * $category['price_per_km'];
        $timeComponent = $travelTimeMinutes * $category['waiting_time_rate'];
        
        // Base calculation (Uber-style)
        $baseCalculation = $baseFare + $distanceComponent + $timeComponent;
        
        // Get surge multiplier
        $surgeMultiplier = $this->getSurgeMultiplier($bookingTime);
        
        // Get event multiplier
        $eventMultiplier = $this->getEventMultiplier($bookingTime);
        
        // Calculate final multiplier
        $finalMultiplier = $surgeMultiplier * $eventMultiplier;
        
        // Final fare
        $finalAmount = $baseCalculation * $finalMultiplier;
        
        // Log pricing calculation
        $this->logPricingCalculation($categoryName, $baseFare, $distanceKm, $category['price_per_km'], 
                                   $travelTimeMinutes, $category['waiting_time_rate'], $surgeMultiplier, 
                                   $eventMultiplier, $finalMultiplier, $baseCalculation, $finalAmount, $bookingTime);
        
        return [
            'base_fare' => $baseFare,
            'distance_component' => $distanceComponent,
            'time_component' => $timeComponent,
            'base_calculation' => $baseCalculation,
            'surge_multiplier' => $surgeMultiplier,
            'event_multiplier' => $eventMultiplier,
            'final_multiplier' => $finalMultiplier,
            'final_amount' => $finalAmount,
            'pricing_breakdown' => [
                'base_fare' => $baseFare,
                'distance' => $distanceComponent,
                'time' => $timeComponent,
                'surge' => $baseCalculation * ($surgeMultiplier - 1),
                'event' => $baseCalculation * ($eventMultiplier - 1)
            ]
        ];
    }
    
    /**
     * Get category pricing details
     */
    private function getCategoryPricing($categoryName) {
        $stmt = $this->pdo->prepare("SELECT * FROM taxi_category_pricing WHERE category_name = ? AND is_active = 1");
        $stmt->execute([$categoryName]);
        return $stmt->fetch();
    }
    
    /**
     * Get surge multiplier based on time
     */
    private function getSurgeMultiplier($bookingTime) {
        $currentTime = $bookingTime->format('H:i:s');
        $dayOfWeek = $bookingTime->format('N'); // 1=Monday, 7=Sunday
        
        $stmt = $this->pdo->prepare("
            SELECT multiplier 
            FROM taxi_surge_pricing 
            WHERE is_active = 1 
            AND FIND_IN_SET(?, days_of_week) > 0
            AND start_time <= ? 
            AND end_time >= ?
            ORDER BY multiplier DESC 
            LIMIT 1
        ");
        $stmt->execute([$dayOfWeek, $currentTime, $currentTime]);
        $result = $stmt->fetch();
        
        return $result ? (float)$result['multiplier'] : 1.0;
    }
    
    /**
     * Get event multiplier based on date/time
     */
    private function getEventMultiplier($bookingTime) {
        $currentDate = $bookingTime->format('Y-m-d');
        $currentTime = $bookingTime->format('H:i:s');
        
        $stmt = $this->pdo->prepare("
            SELECT multiplier 
            FROM taxi_event_pricing 
            WHERE is_active = 1 
            AND start_date <= ? 
            AND end_date >= ?
            AND start_time <= ? 
            AND end_time >= ?
            ORDER BY multiplier DESC 
            LIMIT 1
        ");
        $stmt->execute([$currentDate, $currentDate, $currentTime, $currentTime]);
        $result = $stmt->fetch();
        
        return $result ? (float)$result['multiplier'] : 1.0;
    }
    
    /**
     * Log pricing calculation for analytics
     */
    private function logPricingCalculation($categoryName, $baseFare, $distanceKm, $pricePerKm, 
                                         $travelTimeMinutes, $pricePerMinute, $surgeMultiplier, 
                                         $eventMultiplier, $finalMultiplier, $baseCalculation, 
                                         $finalAmount, $bookingTime) {
        $pricingFactors = [
            'surge_multiplier' => $surgeMultiplier,
            'event_multiplier' => $eventMultiplier,
            'booking_time' => $bookingTime->format('Y-m-d H:i:s'),
            'day_of_week' => $bookingTime->format('N'),
            'hour' => $bookingTime->format('H')
        ];
        
        $stmt = $this->pdo->prepare("
            INSERT INTO taxi_pricing_log 
            (category_name, base_fare, distance_km, price_per_km, travel_time_minutes, 
             price_per_minute, surge_multiplier, event_multiplier, final_multiplier, 
             base_calculation, final_amount, pricing_factors) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $categoryName, $baseFare, $distanceKm, $pricePerKm, $travelTimeMinutes,
            $pricePerMinute, $surgeMultiplier, $eventMultiplier, $finalMultiplier,
            $baseCalculation, $finalAmount, json_encode($pricingFactors)
        ]);
    }
    
    /**
     * Get current surge status
     */
    public function getCurrentSurgeStatus() {
        $now = new DateTime();
        $currentTime = $now->format('H:i:s');
        $dayOfWeek = $now->format('N');
        
        $stmt = $this->pdo->prepare("
            SELECT name, multiplier, description 
            FROM taxi_surge_pricing 
            WHERE is_active = 1 
            AND FIND_IN_SET(?, days_of_week) > 0
            AND start_time <= ? 
            AND end_time >= ?
            ORDER BY multiplier DESC
        ");
        $stmt->execute([$dayOfWeek, $currentTime, $currentTime]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get current event status
     */
    public function getCurrentEventStatus() {
        $now = new DateTime();
        $currentDate = $now->format('Y-m-d');
        $currentTime = $now->format('H:i:s');
        
        $stmt = $this->pdo->prepare("
            SELECT event_name, event_type, multiplier, description 
            FROM taxi_event_pricing 
            WHERE is_active = 1 
            AND start_date <= ? 
            AND end_date >= ?
            AND start_time <= ? 
            AND end_time >= ?
            ORDER BY multiplier DESC
        ");
        $stmt->execute([$currentDate, $currentDate, $currentTime, $currentTime]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get pricing analytics
     */
    public function getPricingAnalytics($days = 30) {
        $stmt = $this->pdo->prepare("
            SELECT 
                category_name,
                AVG(final_multiplier) as avg_multiplier,
                AVG(surge_multiplier) as avg_surge,
                AVG(event_multiplier) as avg_event,
                COUNT(*) as total_bookings,
                AVG(final_amount) as avg_fare
            FROM taxi_pricing_log 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
            GROUP BY category_name
            ORDER BY avg_fare DESC
        ");
        $stmt->execute([$days]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get surge pricing rules
     */
    public function getSurgePricingRules() {
        $stmt = $this->pdo->query("
            SELECT * FROM taxi_surge_pricing 
            WHERE is_active = 1 
            ORDER BY multiplier DESC
        ");
        return $stmt->fetchAll();
    }
    
    /**
     * Get event pricing rules
     */
    public function getEventPricingRules() {
        $stmt = $this->pdo->query("
            SELECT * FROM taxi_event_pricing 
            WHERE is_active = 1 
            ORDER BY start_date DESC
        ");
        return $stmt->fetchAll();
    }
}
?>
