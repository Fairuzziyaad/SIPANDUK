<?php
/**
 * SMTP / Mail Configuration Template
 *
 * Copy this file to mailtrap_config.local.php and fill in your credentials.
 * NEVER commit mailtrap_config.local.php to version control.
 *
 * cp mailtrap_config.example.php mailtrap_config.local.php
 */

// Option A: Gmail SMTP
define('MAILTRAP_HOST', 'smtp.gmail.com');
define('MAILTRAP_PORT', 587);
define('MAILTRAP_USERNAME', 'your_email@gmail.com');   // Your Gmail address
define('MAILTRAP_PASSWORD', 'your_app_password');       // Gmail App Password (NOT your normal password)

// Option B: Mailtrap (for development / testing)
// define('MAILTRAP_HOST', 'sandbox.smtp.mailtrap.io');
// define('MAILTRAP_PORT', 2525);
// define('MAILTRAP_USERNAME', 'your_mailtrap_user');
// define('MAILTRAP_PASSWORD', 'your_mailtrap_pass');
