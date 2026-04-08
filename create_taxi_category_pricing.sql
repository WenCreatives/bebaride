-- Create taxi category pricing table
CREATE TABLE IF NOT EXISTS `taxi_category_pricing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `base_fare` decimal(10,2) NOT NULL DEFAULT 100.00,
  `price_per_km` decimal(8,2) NOT NULL DEFAULT 50.00,
  `waiting_time_rate` decimal(8,2) NOT NULL DEFAULT 2.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `passenger_capacity` int(11) NOT NULL DEFAULT 4,
  `luggage_capacity` int(11) NOT NULL DEFAULT 2,
  `icon_class` varchar(50) DEFAULT 'fas fa-car',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_name` (`category_name`),
  KEY `idx_is_active` (`is_active`),
  KEY `idx_sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default taxi categories with pricing
INSERT INTO `taxi_category_pricing` 
(`category_name`, `display_name`, `base_fare`, `price_per_km`, `waiting_time_rate`, `sort_order`, `passenger_capacity`, `luggage_capacity`, `icon_class`) VALUES
('economy', 'Economy', 100.00, 20.00, 2.00, 1, 3, 2, 'fas fa-car'),
('compact', 'Compact', 120.00, 24.00, 2.50, 2, 4, 3, 'fas fa-car'),
('standard', 'Standard', 150.00, 30.00, 3.00, 3, 4, 4, 'fas fa-car'),
('luxury', 'Luxury', 200.00, 40.00, 4.00, 4, 4, 4, 'fas fa-car'),
('suv', 'SUV', 180.00, 36.00, 3.50, 5, 6, 6, 'fas fa-car'),
('van', 'VAN Full-Size', 220.00, 44.00, 4.50, 6, 8, 8, 'fas fa-car'),
('minibus', 'MiniBus', 300.00, 60.00, 6.00, 7, 12, 12, 'fas fa-car'),
('landcruiser', 'LandCruiser', 250.00, 50.00, 5.00, 8, 7, 7, 'fas fa-car')
ON DUPLICATE KEY UPDATE 
    base_fare = VALUES(base_fare),
    price_per_km = VALUES(price_per_km),
    waiting_time_rate = VALUES(waiting_time_rate),
    updated_at = NOW();
