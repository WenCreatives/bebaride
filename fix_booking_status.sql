-- Fix the status column in bookings table
-- First, let's check the current structure
DESCRIBE bookings;

-- Update the status column to include all the status values we need
ALTER TABLE bookings MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'completed', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending';

-- Update existing data to use the correct status values
-- Change 'approved' to 'confirmed' and 'rejected' to 'cancelled'
UPDATE bookings SET status = 'confirmed' WHERE status = 'approved';
UPDATE bookings SET status = 'cancelled' WHERE status = 'rejected';

-- Now remove the old values from the ENUM
ALTER TABLE bookings MODIFY COLUMN status ENUM('pending', 'confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'pending';

-- Verify the change
DESCRIBE bookings; 