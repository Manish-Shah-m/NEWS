<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_pdo();

// Get category slug from URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('Location: ' . url('index.php'));
    exit;
}

// Fetch category
$catStmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ?");
$catStmt->execute([$slug]);
$category = $catStmt->fetch();

if (!$category) {
    $pageTitle = 'Category Not Found';
    require_once __DIR__ . '/includes/header.php';
    ?>
    <div class="empty-state">
        <div class="container">
            <div class="empty-state-icon"><i class="ri-folder-unknow-line"></i></div>
            <h1 class="empty-state-title">Category Not Found</h1>
            <p class="empty-state-message">The category you're looking for doesn't exist.</p>
            <div class="empty-state-action">
                <a href="<?= url('index.php') ?>">Go to Homepage</a>
            </div>
        </div>
    </div>
    <?php
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 12;
$offset = ($page - 1) * $perPage;

// Count total articles in category
$countStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM articles 
    WHERE category_id = ? AND status = 'published'
");
$countStmt->execute([$category['id']]);
$totalArticles = $countStmt->fetchColumn();
$totalPages = ceil($totalArticles / $perPage);

// Fetch articles in category
$articlesStmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    WHERE a.category_id = ? AND a.status = 'published'
    ORDER BY a.created_at DESC
    LIMIT ? OFFSET ?
");
$articlesStmt->execute([$category['id'], $perPage, $offset]);
$articles = $articlesStmt->fetchAll();

// Fetch most read articles for sidebar
$mostReadStmt = $pdo->query("
    SELECT id, title, slug, views
    FROM articles
    WHERE status = 'published'
    ORDER BY views DESC
    LIMIT 5
");
$mostReadArticles = $mostReadStmt->fetchAll();

// Fetch categories with article count for sidebar
$categoriesStmt = $pdo->query("
    SELECT c.name, c.slug, COUNT(a.id) AS article_count
    FROM categories c
    LEFT JOIN articles a ON a.category_id = c.id AND a.status = 'published'
    GROUP BY c.id
    ORDER BY article_count DESC
");
$categories = $categoriesStmt->fetchAll();

$pageTitle = $category['name'];
$pageDescription = $category['description'] ?: 'Browse articles in ' . $category['name'];

require_once __DIR__ . '/includes/header.php';
?>

<div class="category-header">
    <div class="container">
        <h1 class="category-name"><?= sanitize_output($category['name']) ?></h1>
        <?php if ($category['description']): ?>
        <p class="category-description"><?= sanitize_output($category['description']) ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="category-content">
    <div class="container">
        <div class="content-with-sidebar">
            <div class="articles-container">
                <?php if (empty($articles)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="ri-article-line"></i></div>
                    <h2 class="empty-state-title">No Articles Yet</h2>
                    <p class="empty-state-message">There are no published articles in this category yet.</p>
                    <div class="empty-state-action">
                        <a href="<?= url('index.php') ?>">Browse All Articles</a>
                    </div>
                </div>
                <?php else: ?>
                <div class="category-grid">
                    <?php foreach ($articles as $article): ?>
                    <article class="article-card">
                        <div class="article-card-image">
                            <a href="<?= url('article.php?slug=' . sanitize_output($article['slug'])) ?>">
                                <img src="<?= $article['featured_image'] ? url($article['featured_image']) : 'https://via.placeholder.com/800x450/DDDDDD/666666?text=No+Image' ?>" 
                                     alt="<?= sanitize_output($article['title']) ?>"
                                     loading="lazy">
                            </a>
                        </div>
                        <span class="article-card-category"><?= sanitize_output($article['category_name']) ?></span>
                        <h3 class="article-card-title">
                            <a href="<?= url('article.php?slug=' . sanitize_output($article['slug'])) ?>">
                                <?= sanitize_output($article['title']) ?>
                            </a>
                        </h3>
                        <p class="article-card-excerpt"><?= sanitize_output($article['excerpt'] ?: truncate($article['content'], 150)) ?></p>
                        <div class="article-card-meta">
                            <?= sanitize_output($article['author_name']) ?> • <?= time_ago($article['created_at']) ?>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?slug=<?= sanitize_output($slug) ?>&page=<?= $page - 1 ?>">
                        <i class="ri-arrow-left-s-line"></i> Previous
                    </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?slug=<?= sanitize_output($slug) ?>&page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                    <a href="?slug=<?= sanitize_output($slug) ?>&page=<?= $page + 1 ?>">
                        Next <i class="ri-arrow-right-s-line"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <aside class="sidebar">
                <!-- Most Read Widget -->
                <div class="widget">
                    <h3 class="widget-title">Most Read</h3>
                    <ol class="most-read-list">
                        <?php $counter = 1; foreach ($mostReadArticles as $mostRead): ?>
                        <li class="most-read-item">
                            <div class="most-read-number"><?= str_pad($counter++, 2, '0', STR_PAD_LEFT) ?></div>
                            <div class="most-read-title">
                                <a href="<?= url('article.php?slug=' . sanitize_output($mostRead['slug'])) ?>">
                                    <?= sanitize_output($mostRead['title']) ?>
                                </a>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>

                <!-- Categories Widget -->
                <div class="widget">
                    <h3 class="widget-title">Categories</h3>
                    <ul class="category-list">
                        <?php foreach ($categories as $cat): ?>
                        <li class="category-item">
                            <a href="<?= url('category.php?slug=' . sanitize_output($cat['slug'])) ?>" class="category-link">
                                <span><?= sanitize_output($cat['name']) ?></span>
                                <span class="category-count"><?= $cat['article_count'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </aside>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>