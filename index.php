<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_pdo();

// Handle AJAX load more
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    
    // Calculate offset: skip first 12 articles (3 hero + 9 initial grid)
    $offset = 12 + (($page - 1) * 6);
    
    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
        FROM articles a
        JOIN categories c ON c.id = a.category_id
        JOIN admins adm ON adm.id = a.author_id
        WHERE a.status = 'published'
        ORDER BY a.created_at DESC
        LIMIT 6 OFFSET ?
    ");
    $stmt->execute([$offset]);
    $articles = $stmt->fetchAll();
    
    $articlesData = array_map(function($article) {
        return [
            'id' => $article['id'],
            'title' => $article['title'],
            'slug' => $article['slug'],
            'excerpt' => $article['excerpt'],
            'featured_image' => $article['featured_image'] ? url($article['featured_image']) : 'https://via.placeholder.com/800x450/DDDDDD/666666?text=No+Image',
            'category_name' => $article['category_name'],
            'category_slug' => $article['category_slug'],
            'author_name' => $article['author_name'],
            'time_ago' => time_ago($article['created_at'])
        ];
    }, $articles);
    
    // Check if there are more articles after this batch
    $checkOffset = $offset + 6;
    $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE status = 'published'");
    $checkStmt->execute();
    $totalArticles = $checkStmt->fetchColumn();
    $hasMore = $totalArticles > $checkOffset;
    
    header('Content-Type: application/json');
    echo json_encode([
        'articles' => $articlesData,
        'hasMore' => $hasMore
    ]);
    exit;
}

// Count total published articles
$totalCountStmt = $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'");
$totalPublished = $totalCountStmt->fetchColumn();

// Fetch hero articles (top 3 NEWEST articles - by created_at DESC)
$heroStmt = $pdo->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    WHERE a.status = 'published'
    ORDER BY a.created_at DESC
    LIMIT 3
");
$heroArticles = $heroStmt->fetchAll();

// Fetch latest articles for grid (next 9 newest articles, skip the 3 in hero)
$latestStmt = $pdo->query("
    SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    WHERE a.status = 'published'
    ORDER BY a.created_at DESC
    LIMIT 9 OFFSET 3
");
$latestArticles = $latestStmt->fetchAll();

// Fetch most read articles for sidebar (by views)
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

$pageTitle = 'Home';
$pageDescription = 'Latest news and articles from around the world';

require_once __DIR__ . '/includes/header.php';
?>

<?php if (!empty($heroArticles)): ?>
<section class="hero-section">
    <div class="container">
        <div class="hero-grid">
            <?php $hero = $heroArticles[0]; ?>
            <div class="hero-main">
                <a href="<?= url('article.php?slug=' . sanitize_output($hero['slug'])) ?>">
                    <img src="<?= $hero['featured_image'] ? url($hero['featured_image']) : 'https://via.placeholder.com/1200x675/DDDDDD/666666?text=No+Image' ?>" 
                         alt="<?= sanitize_output($hero['title']) ?>">
                </a>
                <div class="hero-overlay">
                    <span class="hero-category">LATEST</span>
                    <h2 class="hero-title">
                        <a href="<?= url('article.php?slug=' . sanitize_output($hero['slug'])) ?>">
                            <?= sanitize_output($hero['title']) ?>
                        </a>
                    </h2>
                    <div class="hero-meta">
                        <span><?= sanitize_output($hero['category_name']) ?></span>
                        <span>•</span>
                        <span><?= sanitize_output($hero['author_name']) ?></span>
                        <span>•</span>
                        <span><?= time_ago($hero['created_at']) ?></span>
                    </div>
                </div>
            </div>

            <div class="hero-sidebar">
                <?php for ($i = 1; $i < 3 && $i < count($heroArticles); $i++): 
                    $article = $heroArticles[$i]; 
                ?>
                <div class="hero-card">
                    <div class="hero-card-image">
                        <a href="<?= url('article.php?slug=' . sanitize_output($article['slug'])) ?>">
                            <img src="<?= $article['featured_image'] ? url($article['featured_image']) : 'https://via.placeholder.com/400x225/DDDDDD/666666?text=No+Image' ?>" 
                                 alt="<?= sanitize_output($article['title']) ?>">
                        </a>
                    </div>
                    <div class="hero-card-content">
                        <span class="hero-card-category"><?= sanitize_output($article['category_name']) ?></span>
                        <h3 class="hero-card-title">
                            <a href="<?= url('article.php?slug=' . sanitize_output($article['slug'])) ?>">
                                <?= sanitize_output($article['title']) ?>
                            </a>
                        </h3>
                        <div class="hero-card-meta">
                            <?= sanitize_output($article['author_name']) ?> • <?= time_ago($article['created_at']) ?>
                        </div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="latest-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">More News</h2>
            <div style="font-size: 0.875rem; color: #888;">
                <?= $totalPublished ?> total articles
            </div>
        </div>

        <div class="content-with-sidebar">
            <div class="articles-container">
                <?php if (!empty($latestArticles)): ?>
                <div class="articles-grid">
                    <?php foreach ($latestArticles as $article): ?>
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

                <?php
                // Show load more button if there are more than 12 articles (3 hero + 9 grid)
                $hasMoreArticles = $totalPublished > 12;
                $currentlyShowing = min(12, $totalPublished);
                ?>

                <?php if ($hasMoreArticles): ?>
                <div class="load-more-container">
                    <button class="btn-load-more" id="loadMoreBtn">
                        <i class="ri-add-line"></i> Load More Articles
                    </button>
                    <p style="text-align: center; margin-top: 1rem; font-size: 0.875rem; color: #888;">
                        Showing <span id="loadedCount"><?= $currentlyShowing ?></span> of <?= $totalPublished ?> articles
                    </p>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="ri-article-line"></i></div>
                    <h2 class="empty-state-title">No More Articles</h2>
                    <p class="empty-state-message">All articles are shown above in the featured section.</p>
                </div>
                <?php endif; ?>
            </div>

            <aside class="sidebar">
                <!-- Most Read Widget -->
                <?php if (!empty($mostReadArticles)): ?>
                <div class="widget">
                    <h3 class="widget-title">Most Read</h3>
                    <ol class="most-read-list">
                        <?php $counter = 1; foreach ($mostReadArticles as $article): ?>
                        <li class="most-read-item">
                            <div class="most-read-number"><?= str_pad($counter++, 2, '0', STR_PAD_LEFT) ?></div>
                            <div class="most-read-title">
                                <a href="<?= url('article.php?slug=' . sanitize_output($article['slug'])) ?>">
                                    <?= sanitize_output($article['title']) ?>
                                </a>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </div>
                <?php endif; ?>

                <!-- Categories Widget -->
                <?php if (!empty($categories)): ?>
                <div class="widget">
                    <h3 class="widget-title">Categories</h3>
                    <ul class="category-list">
                        <?php foreach ($categories as $cat): ?>
                        <?php if ($cat['article_count'] > 0): ?>
                        <li class="category-item">
                            <a href="<?= url('category.php?slug=' . sanitize_output($cat['slug'])) ?>" class="category-link">
                                <span><?= sanitize_output($cat['name']) ?></span>
                                <span class="category-count"><?= $cat['article_count'] ?></span>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Newsletter Widget -->
                <div class="widget">
                    <h3 class="widget-title">Newsletter</h3>
                    <p>Subscribe to get the latest news delivered to your inbox.</p>
                    <form class="newsletter-form" id="newsletterForm">
                        <input type="email" placeholder="Your email" required>
                        <button type="submit"><i class="ri-send-plane-fill"></i></button>
                    </form>
                    <p class="newsletter-message" id="newsletterMessage"></p>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>