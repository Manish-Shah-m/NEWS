<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_pdo();

// Get search query
$query = $_GET['q'] ?? '';
$query = trim($query);

// Handle AJAX autocomplete request
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    if (strlen($query) >= 2) {
        $searchTerm = "%{$query}%";
        $stmt = $pdo->prepare("
            SELECT a.title, a.slug, c.name AS category
            FROM articles a
            JOIN categories c ON c.id = a.category_id
            WHERE a.status = 'published'
              AND (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)
            ORDER BY a.views DESC
            LIMIT 5
        ");
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $results = $stmt->fetchAll();
        
        header('Content-Type: application/json');
        echo json_encode($results);
    } else {
        header('Content-Type: application/json');
        echo json_encode([]);
    }
    exit;
}

// Regular search page
$results = [];
$totalResults = 0;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 10;
$offset = ($page - 1) * $perPage;

if (!empty($query)) {
    $searchTerm = "%{$query}%";
    
    // Count total results
    $countStmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM articles a
        WHERE a.status = 'published'
          AND (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)
    ");
    $countStmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $totalResults = $countStmt->fetchColumn();
    
    // Fetch results
    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS category_name, c.slug AS category_slug, adm.name AS author_name
        FROM articles a
        JOIN categories c ON c.id = a.category_id
        JOIN admins adm ON adm.id = a.author_id
        WHERE a.status = 'published'
          AND (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?)
        ORDER BY a.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $perPage, $offset]);
    $results = $stmt->fetchAll();
}

$totalPages = $totalResults > 0 ? ceil($totalResults / $perPage) : 0;

// Fetch categories for sidebar
$categoriesStmt = $pdo->query("
    SELECT c.name, c.slug, COUNT(a.id) AS article_count
    FROM categories c
    LEFT JOIN articles a ON a.category_id = c.id AND a.status = 'published'
    GROUP BY c.id
    ORDER BY article_count DESC
");
$categories = $categoriesStmt->fetchAll();

$pageTitle = !empty($query) ? "Search results for '{$query}'" : 'Search';
$pageDescription = 'Search articles';

require_once __DIR__ . '/includes/header.php';
?>

<div class="search-header">
    <div class="container">
        <h1 class="search-title">Search Results</h1>
        <?php if (!empty($query)): ?>
        <p class="search-count">
            Showing <?= number_format($totalResults) ?> result<?= $totalResults !== 1 ? 's' : '' ?> 
            for <span class="search-query">"<?= sanitize_output($query) ?>"</span>
        </p>
        <?php endif; ?>
        
        <div style="margin-top: 1.5rem;">
            <form action="<?= url('search.php') ?>" method="GET" class="search-form">
                <input 
                    type="text" 
                    name="q" 
                    placeholder="Search articles..." 
                    value="<?= sanitize_output($query) ?>"
                    autocomplete="off"
                    required
                    style="width: 100%; max-width: 600px;"
                >
                <button type="submit">Search</button>
            </form>
        </div>
    </div>
</div>

<div class="search-content">
    <div class="container">
        <div class="content-with-sidebar">
            <div class="search-results-container">
                <?php if (empty($query)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="ri-search-line"></i></div>
                    <h2 class="empty-state-title">Start Searching</h2>
                    <p class="empty-state-message">Enter a keyword in the search box above to find articles.</p>
                </div>
                
                <?php elseif (empty($results)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="ri-file-search-line"></i></div>
                    <h2 class="empty-state-title">No Results Found</h2>
                    <p class="empty-state-message">
                        We couldn't find any articles matching "<?= sanitize_output($query) ?>".
                        Try different keywords or browse our categories below.
                    </p>
                </div>
                
                <?php else: ?>
                <div class="search-results">
                    <?php foreach ($results as $result): ?>
                    <article class="search-result">
                        <h2 class="search-result-title">
                            <a href="<?= url('article.php?slug=' . sanitize_output($result['slug'])) ?>">
                                <?= highlight_search($result['title'], $query) ?>
                            </a>
                        </h2>
                        <div class="search-result-excerpt">
                            <?php
                            $excerpt = $result['excerpt'] ?: truncate($result['content'], 200);
                            echo highlight_search($excerpt, $query);
                            ?>
                        </div>
                        <div class="search-result-meta">
                            <span class="article-category-label"><?= sanitize_output($result['category_name']) ?></span>
                            •
                            <span><?= sanitize_output($result['author_name']) ?></span>
                            •
                            <span><?= time_ago($result['created_at']) ?></span>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?q=<?= urlencode($query) ?>&page=<?= $page - 1 ?>">
                        <i class="ri-arrow-left-s-line"></i> Previous
                    </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="active"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?q=<?= urlencode($query) ?>&page=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                    <a href="?q=<?= urlencode($query) ?>&page=<?= $page + 1 ?>">
                        Next <i class="ri-arrow-right-s-line"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

            <aside class="sidebar">
                <!-- Categories Widget -->
                <div class="widget">
                    <h3 class="widget-title">Browse Categories</h3>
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