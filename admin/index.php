<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_admin();

require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

// Fetch statistics
$statsStmt = $pdo->query("
    SELECT 
        COUNT(*) AS total_articles,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) AS published,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS drafts,
        SUM(views) AS total_views
    FROM articles
");
$stats = $statsStmt->fetch();

// Fetch recent articles
$recentStmt = $pdo->query("
    SELECT a.*, c.name AS category_name, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    ORDER BY a.created_at DESC
    LIMIT 10
");
$recentArticles = $recentStmt->fetchAll();

// Fetch categories with article counts
$categoriesStmt = $pdo->query("
    SELECT c.*, COUNT(a.id) AS article_count
    FROM categories c
    LEFT JOIN articles a ON a.category_id = c.id
    GROUP BY c.id
    ORDER BY article_count DESC
    LIMIT 10
");
$categories = $categoriesStmt->fetchAll();

$pageTitle = 'Dashboard';

require_once dirname(__DIR__) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Dashboard</h1>
</div>

<div class="stats-grid">
    <div class="stat-tile">
        <div class="stat-content">
            <div class="stat-label">Total Articles</div>
            <div class="stat-value"><?= number_format($stats['total_articles']) ?></div>
        </div>
        <div class="stat-icon">
            <i class="ri-article-line"></i>
        </div>
    </div>
    
    <div class="stat-tile">
        <div class="stat-content">
            <div class="stat-label">Published</div>
            <div class="stat-value"><?= number_format($stats['published']) ?></div>
        </div>
        <div class="stat-icon">
            <i class="ri-checkbox-circle-line"></i>
        </div>
    </div>
    
    <div class="stat-tile">
        <div class="stat-content">
            <div class="stat-label">Drafts</div>
            <div class="stat-value"><?= number_format($stats['drafts']) ?></div>
        </div>
        <div class="stat-icon">
            <i class="ri-draft-line"></i>
        </div>
    </div>
    
    <div class="stat-tile">
        <div class="stat-content">
            <div class="stat-label">Total Views</div>
            <div class="stat-value"><?= number_format($stats['total_views']) ?></div>
        </div>
        <div class="stat-icon">
            <i class="ri-eye-line"></i>
        </div>
    </div>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title">Recent Articles</h2>
        <a href="articles/create.php" class="btn btn-primary btn-small">
            <i class="ri-add-line"></i> New Article
        </a>
    </div>
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Author</th>
                <th>Status</th>
                <th>Views</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($recentArticles as $article): ?>
            <tr>
                <td><?= sanitize_output(truncate($article['title'], 50)) ?></td>
                <td><?= sanitize_output($article['category_name']) ?></td>
                <td><?= sanitize_output($article['author_name']) ?></td>
                <td>
                    <span class="status-badge status-<?= $article['status'] ?>">
                        <?= sanitize_output($article['status']) ?>
                    </span>
                </td>
                <td><?= number_format($article['views']) ?></td>
                <td><?= time_ago($article['created_at']) ?></td>
                <td>
                    <div class="table-actions">
                        <a href="articles/edit.php?id=<?= $article['id'] ?>">
                            <i class="ri-edit-line"></i> Edit
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title">Categories</h2>
        <a href="categories/create.php" class="btn btn-primary btn-small">
            <i class="ri-add-line"></i> New Category
        </a>
    </div>
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Slug</th>
                <th>Articles</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= sanitize_output($category['name']) ?></td>
                <td><code style="font-family: var(--font-mono); font-size: 0.875rem;"><?= sanitize_output($category['slug']) ?></code></td>
                <td><?= number_format($category['article_count']) ?></td>
                <td><?= time_ago($category['created_at']) ?></td>
                <td>
                    <div class="table-actions">
                        <a href="categories/edit.php?id=<?= $category['id'] ?>">
                            <i class="ri-edit-line"></i> Edit
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once dirname(__DIR__) . '/includes/admin/footer.php'; ?>