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

$articleId = $_POST['id'] ?? 0;

if (!is_numeric($articleId) || $articleId <= 0) {
    header('Location: index.php');
    exit;
}

try {
    // Fetch article to get image path
    $stmt = $pdo->prepare("SELECT featured_image FROM articles WHERE id = ?");
    $stmt->execute([$articleId]);
    $article = $stmt->fetch();
    
    if ($article) {
        // Delete image file if exists
        if ($article['featured_image']) {
            $imagePath = dirname(dirname(__DIR__)) . '/' . $article['featured_image'];
            if (file_exists($imagePath)) {
                unlink($imagePath);
            }
        }
        
        // Delete article from database
        $deleteStmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
        $deleteStmt->execute([$articleId]);
    }
    
    header('Location: index.php?success=deleted');
    exit;
} catch (PDOException $e) {
    die('Error deleting article: ' . $e->getMessage());
}