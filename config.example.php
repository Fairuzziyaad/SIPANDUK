<?php
/**
 * SIPANDUK - Database Configuration Template
 *
 * Copy this file to config.php and fill in your actual credentials.
 * NEVER commit config.php to version control.
 *
 * cp config.example.php config.php
 */

// ============================================
// KONFIGURASI DATABASE
// ============================================

define('DB_HOST', 'localhost');       // Hostname database
define('DB_USER', 'your_db_user');   // Username database
define('DB_PASS', 'your_db_pass');   // Password database
define('DB_NAME', 'sipanduk');       // Nama database
define('DB_CHARSET', 'utf8mb4');

// ============================================
// KONFIGURASI APLIKASI
// ============================================

define('BASE_URL', 'http://localhost/SIPANDUK/');
define('APP_NAME', 'SIPANDUK');
define('APP_VERSION', '1.0.0');

date_default_timezone_set('Asia/Jakarta');

// ============================================
// KONFIGURASI UPLOAD FILE
// ============================================

define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'pdf']);
