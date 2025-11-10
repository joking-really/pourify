<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'pourify_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_NAME', 'Pourify Water Delivery');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/pourify-app/');

// Session configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 in production with HTTPS
session_start();

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>