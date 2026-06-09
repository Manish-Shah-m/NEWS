<?php
/**
 * Application Configuration
 * Place this file in the root directory: htdocs/article/config.php
 */

// Define base path - adjust if your folder name is different
define('BASE_PATH', '/newsHub/');

// Database configuration
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3308');
define('DB_NAME', 'news');
define('DB_USER', 'root');
define('DB_PASS', '');

// Get the full base URL
function get_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . '://' . $host . BASE_PATH;
}

// Define BASE_URL constant
define('BASE_URL', get_base_url());