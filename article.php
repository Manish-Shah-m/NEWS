<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_pdo();

// Get article slug from URL
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('Location: ' . url('index.php'));
    exit;
}

// Fetch article with category and author
$stmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    WHERE a.slug = ? AND a.status = 'published'
");
$stmt->execute([$slug]);
$article = $stmt->fetch();

if (!$article) {
    header('Location: ' . url('index.php'));
    exit;
}

// Increment view count
$updateViewsStmt = $pdo->prepare("UPDATE articles SET views = views + 1 WHERE id = ?");
$updateViewsStmt->execute([$article['id']]);

// Fetch related articles (same category, excluding current)
$relatedStmt = $pdo->prepare("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    WHERE a.category_id = ? AND a.id != ? AND a.status = 'published'
    ORDER BY a.views DESC
    LIMIT 3
");
$relatedStmt->execute([$article['category_id'], $article['id']]);
$relatedArticles = $relatedStmt->fetchAll();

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

$pageTitle = $article['title'];
$pageDescription = truncate($article['excerpt'] ?: $article['content'], 160);

require_once __DIR__ . '/includes/header.php';
?>

<div class="breadcrumb">
    <div class="container">
        <a href="<?= url('index.php') ?>">Home</a>
        <span class="breadcrumb-separator">›</span>
        <a href="<?= url('category.php?slug=' . sanitize_output($article['category_slug'])) ?>">
            <?= sanitize_output($article['category_name']) ?>
        </a>
        <span class="breadcrumb-separator">›</span>
        <span><?= sanitize_output($article['title']) ?></span>
    </div>
</div>

<article class="article-page">
    <div class="container">
        <header class="article-header">
            <h1 class="article-title"><?= sanitize_output($article['title']) ?></h1>
            
            <div class="article-meta-bar">
                <div class="article-meta-item">
                    <span class="article-category-label"><?= sanitize_output($article['category_name']) ?></span>
                </div>
                <div class="article-meta-item">
                    <i class="ri-user-line"></i>
                    <span><?= sanitize_output($article['author_name']) ?></span>
                </div>
                <div class="article-meta-item">
                    <i class="ri-calendar-line"></i>
                    <span><?= time_ago($article['created_at']) ?></span>
                </div>
                <div class="article-meta-item">
                    <i class="ri-eye-line"></i>
                    <span><?= number_format($article['views']) ?> views</span>
                </div>
                <div class="article-meta-item">
                    <i class="ri-time-line"></i>
                    <span><?= reading_time($article['content']) ?> min read</span>
                </div>
            </div>
        </header>

        <?php if ($article['featured_image']): ?>
        <div class="article-featured-image">
            <img src="<?= url($article['featured_image']) ?>" 
                 alt="<?= sanitize_output($article['title']) ?>">
        </div>
        <?php endif; ?>

        <div class="content-with-sidebar">
            <div class="article-body-container">
                <div class="article-body">
                    <?= $article['content'] ?>
                </div>

                <div class="share-buttons">
                    <span class="share-label">Share:</span>
                    <button class="btn-share" data-platform="twitter">
                        <i class="ri-twitter-x-fill"></i> Twitter
                    </button>
                    <button class="btn-share" data-platform="facebook">
                        <i class="ri-facebook-fill"></i> Facebook
                    </button>
                    <button class="btn-share" data-platform="copy">
                        <i class="ri-link"></i> Copy Link
                    </button>
                </div>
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

        <?php if (!empty($relatedArticles)): ?>
        <section class="related-articles">
            <h2 class="section-title">Related Articles</h2>
            <div class="related-grid">
                <?php foreach ($relatedArticles as $related): ?>
                <article class="article-card">
                    <div class="article-card-image">
                        <a href="<?= url('article.php?slug=' . sanitize_output($related['slug'])) ?>">
                            <img src="<?= $related['featured_image'] ? url($related['featured_image']) : 'https://via.placeholder.com/800x450/DDDDDD/666666?text=No+Image' ?>" 
                                 alt="<?= sanitize_output($related['title']) ?>"
                                 loading="lazy">
                        </a>
                    </div>
                    <span class="article-card-category"><?= sanitize_output($related['category_name']) ?></span>
                    <h3 class="article-card-title">
                        <a href="<?= url('article.php?slug=' . sanitize_output($related['slug'])) ?>">
                            <?= sanitize_output($related['title']) ?>
                        </a>
                    </h3>
                    <p class="article-card-excerpt"><?= sanitize_output($related['excerpt'] ?: truncate($related['content'], 100)) ?></p>
                </article>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</article>

<?php require_once __DIR__ . '/includes/footer.php'; ?>