<?php
/**
 * Authentication guard for admin pages
 * Redirects to login if not authenticated
 */
function require_admin(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (empty($_SESSION['admin_id'])) {
        $scriptPath = $_SERVER['SCRIPT_NAME'];
        $adminPos = strpos($scriptPath, '/admin/');
        if ($adminPos !== false) {
            $basePath = substr($scriptPath, 0, $adminPos);
            header('Location: ' . $basePath . '/admin/login.php');
        } else {
            header('Location: /article/admin/login.php');
        }
        exit;
    }
}

/**
 * Initialize CSRF token
 */
function init_csrf(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/**
 * Verify CSRF token
 */
function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}