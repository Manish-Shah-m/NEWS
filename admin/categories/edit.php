<?php
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

$categoryId = $_GET['id'] ?? 0;

if (!is_numeric($categoryId) || $categoryId <= 0) {
    header('Location: index.php');
    exit;
}

// Fetch category
$stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$categoryId]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: index.php');
    exit;
}

$errors = [];
$formData = $category;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    }
    
    // Collect form data
    $formData = [
        'name' => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? '')
    ];
    
    // Validation
    if (empty($formData['name'])) {
        $errors[] = 'Category name is required.';
    } elseif (mb_strlen($formData['name']) > 100) {
        $errors[] = 'Category name must not exceed 100 characters.';
    }
    
    // If no errors, update category
    if (empty($errors)) {
        try {
            // Generate slug if name changed
            $slug = $category['slug'];
            if ($formData['name'] !== $category['name']) {
                $slug = slug_generate($formData['name'], $pdo, 'categories', $categoryId);
            }
            
            $stmt = $pdo->prepare("
                UPDATE categories 
                SET name = ?, slug = ?, description = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $formData['name'],
                $slug,
                $formData['description'],
                $categoryId
            ]);
            
            header('Location: index.php?success=updated');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Edit Category';

require_once dirname(dirname(__DIR__)) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Edit Category</h1>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary">
            <i class="ri-arrow-left-line"></i> Back to Categories
        </a>
    </div>
</div>

<?php if (!empty($errors)): ?>
<div class="flash-message flash-error">
    <i class="ri-error-warning-line"></i>
    <div>
        <?php foreach ($errors as $error): ?>
            <div><?= sanitize_output($error) ?></div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<form method="POST" class="form-container">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    
    <div class="form-grid">
        <div class="form-group">
            <label class="form-label required" for="nameInput">Category Name</label>
            <input 
                type="text" 
                name="name" 
                id="nameInput"
                class="form-input" 
                maxlength="100"
                value="<?= sanitize_output($formData['name']) ?>"
                required
                autofocus
            >
        </div>
        
        <div class="form-group">
            <label class="form-label">Slug</label>
            <input 
                type="text" 
                id="slugInput"
                class="form-input" 
                value="<?= sanitize_output($category['slug']) ?>"
                readonly
            >
            <div class="form-helper">Current slug: <?= sanitize_output($category['slug']) ?></div>
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label">Description (Optional)</label>
            <textarea 
                name="description" 
                class="form-textarea" 
                rows="4"
                placeholder="Brief description of this category"
            ><?= sanitize_output($formData['description']) ?></textarea>
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <button type="submit" class="btn btn-primary">
                <i class="ri-save-line"></i> Update Category
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="ri-close-line"></i> Cancel
            </a>
        </div>
    </div>
</form>

<script>
// Slug generator for category name
document.getElementById('nameInput').addEventListener('input', function(e) {
    const name = e.target.value;
    const slug = name.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    document.getElementById('slugInput').value = slug;
});
</script>

<?php require_once dirname(dirname(__DIR__)) . '/includes/admin/footer.php'; ?>