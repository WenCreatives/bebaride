# DriveNow

DriveNow is a professional web application for vehicle booking and management, built with PHP and MySQL. It is designed to streamline the process of booking vehicles, managing locations, and handling taxi services for both users and administrators.

## Features
- Vehicle booking and management
- Taxi booking system
- Admin dashboard for managing vehicles, bookings, and locations
- User-friendly interface
- Email notifications
- Secure authentication for admin access

## Technologies Used
- PHP
- MySQL
- HTML, CSS, JavaScript
- PHPMailer

## Setup Instructions
1. **Clone the repository:**
   ```sh
   git clone https://github.com/WenCreatives/DriveNow.git
   ```
2. **Install dependencies:**
   - Run `composer install` to install PHP dependencies.
3. **Configure the database:**
   - Import the provided SQL file (if available) into your MySQL server.
   - Update `config/database.php` with your database credentials.
4. **Set up file permissions:**
   - Ensure the `uploads/` directory is writable by the web server.
5. **Configure environment variables:**
   - Copy `.env.example` to `.env` and update as needed (if applicable).
6. **Run the application:**
   - Access the app via your local web server (e.g., XAMPP, MAMP, LAMP).

## Folder Structure
- `/admin` - Admin dashboard and management tools
- `/config` - Database configuration
- `/controllers` - Application controllers
- `/images` - Images and logos
- `/includes` - Common includes and utilities
- `/uploads` - Uploaded files (excluded from version control)
- `/vendor` - Composer dependencies (excluded from version control)
- `/views` - Frontend views

## Contact
For support or inquiries, contact [wencreatives254@gmail.com](mailto:wencreatives254@gmail.com) or visit [WenCreatives on GitHub](https://github.com/WenCreatives). 