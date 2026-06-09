<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

// Fetch all categories with article count
$stmt = $pdo->query("
    SELECT c.*, COUNT(a.id) AS article_count
    FROM categories c
    LEFT JOIN articles a ON a.category_id = c.id
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$categories = $stmt->fetchAll();

// Handle success messages
$successMsg = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'created':
            $successMsg = 'Category created successfully!';
            break;
        case 'updated':
            $successMsg = 'Category updated successfully!';
            break;
        case 'deleted':
            $successMsg = 'Category deleted successfully!';
            break;
    }
}

$pageTitle = 'Manage Categories';

require_once dirname(dirname(__DIR__)) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Categories</h1>
    <div class="page-actions">
        <a href="create.php" class="btn btn-primary">
            <i class="ri-add-line"></i> New Category
        </a>
    </div>
</div>

<?php if ($successMsg): ?>
<div class="flash-message flash-success">
    <i class="ri-check-line"></i>
    <?= sanitize_output($successMsg) ?>
</div>
<?php endif; ?>

<div class="table-container">
    <div class="table-header">
        <h2 class="table-title">
            <?= count($categories) ?> Categor<?= count($categories) !== 1 ? 'ies' : 'y' ?>
        </h2>
    </div>
    
    <?php if (empty($categories)): ?>
    <div style="padding: 3rem; text-align: center; color: #64748B;">
        <i class="ri-price-tag-3-line" style="font-size: 3rem; display: block; margin-bottom: 1rem;"></i>
        <p>No categories found. <a href="create.php" style="color: #BB1919;">Create your first category</a></p>
    </div>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th style="width: 20%;">Name</th>
                <th style="width: 20%;">Slug</th>
                <th style="width: 35%;">Description</th>
                <th style="width: 10%;">Articles</th>
                <th style="width: 15%;">Created</th>
                <th style="width: 15%;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categories as $category): ?>
            <tr>
                <td><strong><?= sanitize_output($category['name']) ?></strong></td>
                <td><code style="font-family: var(--font-mono); font-size: 0.875rem;"><?= sanitize_output($category['slug']) ?></code></td>
                <td><?= sanitize_output(truncate($category['description'], 80)) ?></td>
                <td><?= number_format($category['article_count']) ?></td>
                <td><?= time_ago($category['created_at']) ?></td>
                <td>
                    <div class="table-actions">
                        <a href="<?= url('category.php?slug=' . $category['slug']) ?>"  title="View">
                            <i class="ri-eye-line"></i>
                        </a>
                        <a href="edit.php?id=<?= $category['id'] ?>" title="Edit">
                            <i class="ri-edit-line"></i>
                        </a>
                        <form method="POST" action="delete.php" style="display: inline;" class="delete-form" 
                              data-item-name="<?= sanitize_output($category['name']) . ($category['article_count'] > 0 ? ' (and ' . $category['article_count'] . ' article' . ($category['article_count'] > 1 ? 's' : '') . ')' : '') ?>">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="id" value="<?= $category['id'] ?>">
                            <input type="hidden" name="article_count" value="<?= $category['article_count'] ?>">
                            <button type="submit" class="btn-danger" title="Delete">
                                <i class="ri-delete-bin-line"></i>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once dirname(dirname(__DIR__)) . '/includes/admin/footer.php'; ?>