<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$pdo = get_pdo();

// Fetch categories for navigation
$categoriesStmt = $pdo->query("SELECT name, slug FROM categories ORDER BY name ASC");
$navCategories = $categoriesStmt->fetchAll();

// Fetch breaking news (updated in last 24 hours)
$breakingStmt = $pdo->query("
    SELECT title, slug 
    FROM articles 
    WHERE status='published' AND updated_at >= NOW() - INTERVAL 24 HOUR 
    ORDER BY updated_at DESC 
    LIMIT 5
");
$breakingNews = $breakingStmt->fetchAll();

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize_output($pageTitle) . ' - ' : '' ?>NewsHUB- News Portal</title>
    <meta name="description" content="<?= isset($pageDescription) ? sanitize_output($pageDescription) : 'Latest news and articles from around the world' ?>">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Source+Sans+3:wght@300;400;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
</head>
<body>

    <?php if (!empty($breakingNews)): ?>
    <div class="breaking-ticker">
        <div class="ticker-container">
            <span class="ticker-label">BREAKING:</span>
            <div class="ticker-content">
                <?php foreach ($breakingNews as $index => $news): ?>
                    <a href="<?= url('article.php?slug=' . sanitize_output($news['slug'])) ?>" class="ticker-item">
                        <?= sanitize_output($news['title']) ?>
                    </a>
                    <?php if ($index < count($breakingNews) - 1): ?>
                        <span class="ticker-separator">•</span>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="top-strip"></div>

    <header class="main-header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <a href="<?= url('index.php') ?>">NewsHUB</a>
                </div>

                <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
                    <i class="ri-menu-line"></i>
                </button>

                <nav class="main-nav" id="mainNav">
                    <a href="<?= url('index.php') ?>" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
                    <?php foreach ($navCategories as $cat): ?>
                        <a href="<?= url('category.php?slug=' . sanitize_output($cat['slug'])) ?>" class="nav-link">
                            <?= sanitize_output($cat['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <div class="header-actions">
                    <button class="search-toggle" id="searchToggle" aria-label="Search">
                        <i class="ri-search-line"></i>
                    </button>
                    <a href="<?= url('admin/login.php') ?>" class="admin-link">
                        <i class="ri-admin-line"></i> Admin
                    </a>
                </div>
            </div>

            <div class="search-bar" id="searchBar">
                <form action="<?= url('search.php') ?>" method="GET" class="search-form">
                    <input 
                        type="text" 
                        name="q" 
                        id="searchInput"
                        placeholder="Search articles..." 
                        autocomplete="off"
                        value="<?= isset($_GET['q']) ? sanitize_output($_GET['q']) : '' ?>"
                    >
                    <button type="submit"><i class="ri-search-line"></i></button>
                </form>
                <div class="search-dropdown" id="searchDropdown"></div>
            </div>
        </div>
    </header>

    <main class="main-content"></main>