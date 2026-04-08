<?php
// SMTP Configuration - Place this file OUTSIDE web root for security
// Example: /home/pzxgvzjs/smtp_config.php (not in public_html)

return [
    'host' => 'mail.drivenow.co.ke',
    'username' => 'info@drivenow.co.ke',
    'password' => 'h2{whnqrb]i%', // Move this to environment variable in production
    'port' => 465,
    'encryption' => 'ssl',
    'timeout' => 2,
    'verify_ssl' => true, // Set to false only if your SMTP server has SSL issues
];
?> 