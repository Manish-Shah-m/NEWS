<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';

$pdo = get_pdo();
$currentAdminPage = basename($_SERVER['PHP_SELF']);
$currentAdminSection = basename(dirname($_SERVER['PHP_SELF']));

// Get admin name
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$adminInitials = strtoupper(substr($adminName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize_output($pageTitle) . ' - ' : '' ?>Admin Panel -NewsHUB</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <!-- Quill.js -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>

    <div class="admin-layout">
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h1 class="sidebar-logo">NewsHub</h1>
                <p class="sidebar-subtitle">Admin Panel</p>
            </div>

            <nav class="sidebar-nav">
                <a href="<?= url('admin/index.php') ?>" class="sidebar-link <?= ($currentAdminPage === 'index.php' && $currentAdminSection === 'admin') ? 'active' : '' ?>">
                    <i class="ri-dashboard-line"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= url('admin/articles/index.php') ?>" class="sidebar-link <?= $currentAdminSection === 'articles' ? 'active' : '' ?>">
                    <i class="ri-article-line"></i>
                    <span>Articles</span>
                </a>
                <a href="<?= url('admin/categories/index.php') ?>" class="sidebar-link <?= $currentAdminSection === 'categories' ? 'active' : '' ?>">
                    <i class="ri-price-tag-3-line"></i>
                    <span>Categories</span>
                </a>
                <a href="<?= url('index.php') ?>" class="sidebar-link" target="_blank">
                    <i class="ri-external-link-line"></i>
                    <span>View Site</span>
                </a>
                <a href="<?= url('admin/logout.php') ?>" class="sidebar-link">
                    <i class="ri-logout-box-line"></i>
                    <span>Logout</span>
                </a>
            </nav>

            <div class="sidebar-footer">
                <div class="admin-profile">
                    <div class="admin-avatar"><?= $adminInitials ?></div>
                    <div class="admin-info">
                        <p class="admin-name"><?= sanitize_output($adminName) ?></p>
                        <p class="admin-role">Administrator</p>
                    </div>
                </div>
            </div>
        </aside>

        <div class="admin-main">
            <div class="admin-content"></div>