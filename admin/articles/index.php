<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

// Get filter parameters
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['category'] ?? '';
$searchQuery = $_GET['search'] ?? '';
$sortBy = $_GET['sort'] ?? 'created_at';
$sortDir = $_GET['dir'] ?? 'DESC';

// Allowed sort columns
$allowedSort = ['title', 'views', 'created_at', 'status'];
if (!in_array($sortBy, $allowedSort)) {
    $sortBy = 'created_at';
}
$sortDir = strtoupper($sortDir) === 'ASC' ? 'ASC' : 'DESC';

// Build WHERE clause
$whereClauses = [];
$params = [];

if (!empty($statusFilter)) {
    $whereClauses[] = "a.status = ?";
    $params[] = $statusFilter;
}

if (!empty($categoryFilter)) {
    $whereClauses[] = "a.category_id = ?";
    $params[] = $categoryFilter;
}

if (!empty($searchQuery)) {
    $whereClauses[] = "(a.title LIKE ? OR a.content LIKE ?)";
    $params[] = "%{$searchQuery}%";
    $params[] = "%{$searchQuery}%";
}

$whereSQL = !empty($whereClauses) ? 'WHERE ' . implode(' AND ', $whereClauses) : '';

// Pagination
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM articles a {$whereSQL}");
$countStmt->execute($params);
$totalArticles = $countStmt->fetchColumn();
$totalPages = ceil($totalArticles / $perPage);

// Fetch articles
$sql = "
    SELECT a.*, c.name AS category_name, adm.name AS author_name
    FROM articles a
    JOIN categories c ON c.id = a.category_id
    JOIN admins adm ON adm.id = a.author_id
    {$whereSQL}
    ORDER BY a.{$sortBy} {$sortDir}
    LIMIT ? OFFSET ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute(array_merge($params, [$perPage, $offset]));
$articles = $stmt->fetchAll();

// Fetch all categories for filter dropdown
$categoriesStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $categoriesStmt->fetchAll();

// Handle success messages
$successMsg = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'created':
            $successMsg = 'Article created successfully!';
            break;
        case 'updated':
            $successMsg = 'Article updated successfully!';
            break;
        case 'deleted':
            $successMsg = 'Article deleted successfully!';
            break;
    }
}

$pageTitle = 'Manage Articles';

require_once dirname(dirname(__DIR__)) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Articles</h1>
    <div class="page-actions">
        <a href="create.php" class="btn btn-primary">
            <i class="ri-add-line"></i> New Article
        </a>
    </div>
</div>

<?php if ($successMsg): ?>
<div class="flash-message flash-success">
    <i class="ri-check-line"></i>
    <?= sanitize_output($successMsg) ?>
</div>
<?php endif; ?>

<div class="filters-bar">
    <form method="GET" style="display: contents;">
        <div class="filter-group">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
                <option value="">All Statuses</option>
                <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label class="form-label">Category</label>
            <select name="category" class="form-select">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>>
                    <?= sanitize_output($cat['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="filter-group">
            <label class="form-label">Search</label>
            <input 
                type="text" 
                name="search" 
                class="form-input" 
                placeholder="Search by title..."
                value="<?= sanitize_output($searchQuery) ?>"
            >
        </div>
        
        <div class="filter-group">
            <label class="form-label">&nbsp;</label>
            <button type="submit" class="btn btn-primary">
                <i class="ri-search-line"></i> Filter
            </button>
        </div>
        
        <?php if (!empty($statusFilter) || !empty($categoryFilter) || !empty($searchQuery)): ?>
        <div class="filter-group">
            <label class="form-label">&nbsp;</label>
            <a href="index.php" class="btn btn-secondary">
                <i class="ri-close-line"></i> Clear
            </a>
        </div>
        <?php endif; ?>
    </form>
</div>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title">
            <?= number_format($totalArticles) ?> Article<?= $totalArticles !== 1 ? 's' : '' ?>
        </h2>
    </div>
    
    <?php if (empty($articles)): ?>
    <div style="padding: 3rem; text-align: center; color: #64748B;">
        <i class="ri-article-line" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
        <p>No articles found. <a href="create.php" style="color: #BB1919;">Create your first article</a></p>
    </div>
    <?php else: ?>
    <div class="table-wrapper">
        <table class="admin-table">
            <thead>
                <tr>
                    <th class="col-title">
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'title', 'dir' => $sortBy === 'title' && $sortDir === 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                           class="sortable-link <?= $sortBy === 'title' ? 'sorted sorted-' . strtolower($sortDir) : '' ?>">
                            Title
                        </a>
                    </th>
                    <th class="col-category">Category</th>
                    <th class="col-author">Author</th>
                    <th class="col-status">
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'status', 'dir' => $sortBy === 'status' && $sortDir === 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                           class="sortable-link <?= $sortBy === 'status' ? 'sorted sorted-' . strtolower($sortDir) : '' ?>">
                            Status
                        </a>
                    </th>
                    <th class="col-views">
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'views', 'dir' => $sortBy === 'views' && $sortDir === 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                           class="sortable-link <?= $sortBy === 'views' ? 'sorted sorted-' . strtolower($sortDir) : '' ?>">
                            Views
                        </a>
                    </th>
                    <th class="col-created">
                        <a href="?<?= http_build_query(array_merge($_GET, ['sort' => 'created_at', 'dir' => $sortBy === 'created_at' && $sortDir === 'ASC' ? 'DESC' : 'ASC'])) ?>" 
                           class="sortable-link <?= $sortBy === 'created_at' ? 'sorted sorted-' . strtolower($sortDir) : '' ?>">
                            Created
                        </a>
                    </th>
                    <th class="col-actions">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                <tr>
                    <td class="col-title">
                        <strong><?= sanitize_output(truncate($article['title'], 60)) ?></strong>
                    </td>
                    <td class="col-category"><?= sanitize_output($article['category_name']) ?></td>
                    <td class="col-author"><?= sanitize_output($article['author_name']) ?></td>
                    <td class="col-status">
                        <span class="status-badge status-<?= $article['status'] ?>">
                            <?= sanitize_output($article['status']) ?>
                        </span>
                    </td>
                    <td class="col-views"><?= number_format($article['views']) ?></td>
                    <td class="col-created"><?= time_ago($article['created_at']) ?></td>
                    <td class="col-actions">
                        <div class="table-actions">
                            <a href="<?= url('article.php?slug=' . $article['slug']) ?>" class="action-btn action-view" title="View Article" >
                                <i class="ri-eye-line"></i>
                            </a>
                            <a href="edit.php?id=<?= $article['id'] ?>" class="action-btn action-edit" title="Edit Article">
                                <i class="ri-edit-line"></i>
                            </a>
                            <form method="POST" action="delete.php" style="display: inline-block;" class="delete-form" data-item-name="<?= sanitize_output($article['title']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="id" value="<?= $article['id'] ?>">
                                <button type="submit" class="action-btn action-delete" title="Delete Article">
                                    <i class="ri-delete-bin-line"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
            <i class="ri-arrow-left-s-line"></i> Previous
        </a>
        <?php endif; ?>

        <?php for ($i = 1; $i <= min($totalPages, 10); $i++): ?>
            <?php if ($i == $page): ?>
                <span class="active"><?= $i ?></span>
            <?php else: ?>
                <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>

        <?php if ($page < $totalPages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
            Next <i class="ri-arrow-right-s-line"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/includes/admin/footer.php'; ?>