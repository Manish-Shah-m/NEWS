<?php
session_start();
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';

$pdo = get_pdo();

// Redirect if already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Initialize CSRF token
init_csrf();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        
        if ($admin && $password === $admin['password']) {
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_email'] = $admin['email'];
            
            header('Location: index.php');
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - The Article</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@900&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
    <div class="login-page">
        <div class="login-card">
            <h1 class="login-logo">THE ARTICLE</h1>
            <p class="login-subtitle">Admin Panel Login</p>
            
            <?php if ($error): ?>
            <div class="flash-message flash-error">
                <i class="ri-error-warning-line"></i>
                <?= sanitize_output($error) ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <label class="form-label required">Email Address</label>
                    <input 
                        type="email" 
                        name="email" 
                        class="form-input" 
                        placeholder="admin@article.com"
                        value="<?= isset($_POST['email']) ? sanitize_output($_POST['email']) : '' ?>"
                        required
                        autofocus
                    >
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-input" 
                        placeholder="Enter your password"
                        required
                    >
                </div>
                
                <div class="login-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-login-box-line"></i>
                        Login to Dashboard
                    </button>
                    <a href="<?= url('index.php') ?>" class="btn btn-secondary">
                        <i class="ri-arrow-left-line"></i>
                        Back to Website
                    </a>
                </div>
            </form>
            
            <p style="margin-top: 2rem; text-align: center; font-size: 0.875rem; color: #64748B;">
                Default credentials: <strong>admin@article.com</strong> / <strong>admin123</strong>
            </p>
        </div>
    </div>
</body>
</html>