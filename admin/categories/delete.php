<?php
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

$pdo = get_pdo();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// CSRF verification
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    die('Invalid security token.');
}

$categoryId = $_POST['id'] ?? 0;
$articleCount = $_POST['article_count'] ?? 0;

if (!is_numeric($categoryId) || $categoryId <= 0) {
    header('Location: index.php');
    exit;
}

try {
    // The foreign key constraint ON DELETE CASCADE will automatically delete
    // all articles in this category. We're warning the user via JavaScript confirm.
    
    $deleteStmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    $deleteStmt->execute([$categoryId]);
    
    header('Location: index.php?success=deleted');
    exit;
} catch (PDOException $e) {
    die('Error deleting category: ' . $e->getMessage());
}