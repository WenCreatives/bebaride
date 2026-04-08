# OpenStreetMap Integrated Taxi Booking System

## Overview
This enhanced taxi booking system integrates OpenStreetMap to provide:
- Real-time location selection with autocomplete
- Automatic distance and duration calculation
- Dynamic pricing based on admin-set rates
- Interactive map display
- Current location detection

## Features

### For Customers:
- **Interactive Map**: Select pickup and dropoff locations on OpenStreetMap
- **Autocomplete**: Type addresses with Nominatim geocoding autocomplete
- **Current Location**: Use GPS to set current location
- **Real-time Pricing**: See fare calculated instantly based on distance
- **Route Display**: Visual route on map with distance and duration
- **Modern UI**: Clean, responsive design similar to GetTransfer.com

### For Admins:
- **Pricing Control**: Set price per kilometer, base fare, and waiting rates
- **Enhanced Dashboard**: View distance, duration, and pricing in bookings
- **Detailed Reports**: Track revenue and booking analytics

## Setup Instructions

### 1. Database Setup
Run the database updates:
```sql
-- Execute the database_updates.sql file
mysql -u your_username -p your_database < database_updates.sql
```

### 2. OpenStreetMap Setup
1. No API key required! OpenStreetMap is free and open-source
2. The system uses these services:
   - OpenStreetMap tiles for map display
   - Nominatim for geocoding and address search
   - OSRM (Open Source Routing Machine) for route calculation
3. All services are free and don't require registration

### 3. Admin Configuration
1. Login to admin panel
2. Go to "Taxi Settings"
3. Configure:
   - Price per kilometer (default: KES 50)
   - Base fare (default: KES 100)
   - Waiting time rate (default: KES 2/min)

## File Structure

### New Files:
- `admin/taxi_settings.php` - Admin settings for taxi pricing
- `database_updates.sql` - Database schema updates
- `TAXI_BOOKING_SETUP.md` - This setup guide

### Modified Files:
- `taxi_booking.php` - Enhanced with OpenStreetMap integration
- `process_taxi_booking.php` - Updated to handle new fields
- `admin/taxi_bookings.php` - Enhanced admin view
- `admin/includes/header.php` - Added taxi settings link
- `locations.php` - Updated to use OpenStreetMap
- `admin/location_form.php` - Updated to use OpenStreetMap

## Database Changes

### New Fields in `taxi_bookings` table:
- `pickup_lat`, `pickup_lng` - Pickup coordinates
- `dropoff_lat`, `dropoff_lng` - Dropoff coordinates
- `distance_km` - Calculated distance
- `duration_minutes` - Estimated travel time
- `total_amount` - Calculated fare
- `price_per_km` - Rate used for calculation
- `base_fare` - Base fare used for calculation

### New Table `taxi_settings`:
- `price_per_km` - Price per kilometer
- `base_fare` - Minimum fare
- `waiting_time_rate` - Rate for waiting time

## Usage

### For Customers:
1. Visit `/taxi_booking.php`
2. Select pickup and dropoff locations
3. View real-time pricing
4. Fill in passenger and contact details
5. Complete booking

### For Admins:
1. Configure pricing in "Taxi Settings"
2. View bookings in "Taxi Bookings"
3. Update booking status
4. Monitor revenue and analytics

## API Requirements

### OpenStreetMap Services:
- **OpenStreetMap Tiles**: For map display and interaction
- **Nominatim**: For address geocoding and search
- **OSRM**: For route calculation and directions
- **Leaflet.js**: JavaScript library for interactive maps

### Service Usage:
- All services are free and open-source
- No API keys required
- No usage limits (within reasonable bounds)
- Services are community-maintained

## Pricing Formula
```
Total Fare = MAX(Base Fare, Distance × Price per Kilometer)
```

## Security Notes
- API key should be restricted to your domain
- Validate all coordinates server-side
- Sanitize all user inputs
- Implement rate limiting for API calls

## Troubleshooting

### Common Issues:
1. **Map not loading**: Check internet connection and CDN availability
2. **Geocoding not working**: Ensure Nominatim service is accessible
3. **Routing not working**: Check OSRM service availability
4. **Pricing not calculating**: Check taxi settings in admin panel
5. **Database errors**: Run database updates script

### Debug Mode:
Enable error reporting in `process_taxi_booking.php` for debugging.

### Test the Integration:
Run `test_openstreetmap.php` to verify all OpenStreetMap features are working correctly.

## Future Enhancements
- Driver assignment system
- Real-time tracking
- Payment integration
- SMS notifications
- Customer booking history
- Driver app interface 