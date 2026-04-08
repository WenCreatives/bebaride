-- Enhanced Taxi Pricing System - Uber Style Implementation

-- 1. Add travel time pricing to existing category table
ALTER TABLE taxi_category_pricing 
ADD COLUMN price_per_minute DECIMAL(8,2) DEFAULT 2.00 AFTER price_per_km,
ADD COLUMN price_per_hour DECIMAL(8,2) DEFAULT 120.00 AFTER price_per_minute;

-- 2. Create surge pricing table
CREATE TABLE IF NOT EXISTS `taxi_surge_pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `multiplier` decimal(4,2) NOT NULL DEFAULT 1.00,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `days_of_week` varchar(20) DEFAULT '1,2,3,4,5,6,7', -- 1=Monday, 7=Sunday
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`),
  KEY `idx_time_range` (`start_time`, `end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Create weather/event pricing table
CREATE TABLE IF NOT EXISTS `taxi_event_pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `event_name` varchar(200) NOT NULL,
  `event_type` enum('weather','holiday','concert','sports','conference','other') NOT NULL,
  `multiplier` decimal(4,2) NOT NULL DEFAULT 1.00,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `start_time` time DEFAULT '00:00:00',
  `end_time` time DEFAULT '23:59:59',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_active` (`is_active`),
  KEY `idx_date_range` (`start_date`, `end_date`),
  KEY `idx_event_type` (`event_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Create dynamic pricing log table
CREATE TABLE IF NOT EXISTS `taxi_pricing_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) DEFAULT NULL,
  `category_name` varchar(50) NOT NULL,
  `base_fare` decimal(10,2) NOT NULL,
  `distance_km` decimal(8,2) NOT NULL,
  `price_per_km` decimal(8,2) NOT NULL,
  `travel_time_minutes` int(11) NOT NULL,
  `price_per_minute` decimal(8,2) NOT NULL,
  `surge_multiplier` decimal(4,2) DEFAULT 1.00,
  `event_multiplier` decimal(4,2) DEFAULT 1.00,
  `final_multiplier` decimal(4,2) NOT NULL,
  `base_calculation` decimal(10,2) NOT NULL,
  `final_amount` decimal(10,2) NOT NULL,
  `pricing_factors` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_booking_id` (`booking_id`),
  KEY `idx_category` (`category_name`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Insert default surge pricing rules
INSERT INTO `taxi_surge_pricing` 
(`name`, `multiplier`, `start_time`, `end_time`, `days_of_week`, `description`) VALUES
('Morning Rush Hour', 1.3, '07:00:00', '09:00:00', '1,2,3,4,5', 'Weekday morning rush hour'),
('Evening Rush Hour', 1.4, '17:00:00', '19:00:00', '1,2,3,4,5', 'Weekday evening rush hour'),
('Weekend Peak', 1.2, '10:00:00', '18:00:00', '6,7', 'Weekend daytime peak'),
('Late Night', 1.5, '22:00:00', '06:00:00', '1,2,3,4,5,6,7', 'Late night premium'),
('Friday Night', 1.3, '19:00:00', '23:00:00', '5', 'Friday night entertainment');

-- 6. Insert sample event pricing
INSERT INTO `taxi_event_pricing` 
(`event_name`, `event_type`, `multiplier`, `start_date`, `end_date`, `description`) VALUES
('Christmas Holiday', 'holiday', 1.5, '2024-12-24', '2024-12-26', 'Christmas holiday premium'),
('New Year Eve', 'holiday', 2.0, '2024-12-31', '2025-01-01', 'New Year celebration premium'),
('Rainy Weather', 'weather', 1.2, '2024-01-01', '2024-12-31', 'Weather-related premium'),
('Major Concert', 'concert', 1.4, '2024-06-15', '2024-06-15', 'Concert event premium');

-- 7. Update existing categories with travel time pricing
UPDATE taxi_category_pricing SET 
price_per_minute = 2.00,
price_per_hour = 120.00
WHERE category_name = 'economy';

UPDATE taxi_category_pricing SET 
price_per_minute = 2.50,
price_per_hour = 150.00
WHERE category_name = 'compact';

UPDATE taxi_category_pricing SET 
price_per_minute = 3.00,
price_per_hour = 180.00
WHERE category_name = 'standard';

UPDATE taxi_category_pricing SET 
price_per_minute = 4.00,
price_per_hour = 240.00
WHERE category_name = 'luxury';

UPDATE taxi_category_pricing SET 
price_per_minute = 3.50,
price_per_hour = 210.00
WHERE category_name = 'suv';

UPDATE taxi_category_pricing SET 
price_per_minute = 4.50,
price_per_hour = 270.00
WHERE category_name = 'van';

UPDATE taxi_category_pricing SET 
price_per_minute = 6.00,
price_per_hour = 360.00
WHERE category_name = 'minibus';

UPDATE taxi_category_pricing SET 
price_per_minute = 5.00,
price_per_hour = 300.00
WHERE category_name = 'landcruiser';
