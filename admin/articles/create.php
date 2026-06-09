<?php
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

$errors = [];
$formData = [];

// Fetch categories for dropdown
$categoriesStmt = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC");
$categories = $categoriesStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    }
    
    // Collect form data
    $formData = [
        'title' => trim($_POST['title'] ?? ''),
        'category_id' => $_POST['category_id'] ?? '',
        'status' => $_POST['status'] ?? 'published',
        'excerpt' => trim($_POST['excerpt'] ?? ''),
        'content' => $_POST['content'] ?? ''
    ];
    
    // Validation
    if (empty($formData['title'])) {
        $errors[] = 'Title is required.';
    } elseif (mb_strlen($formData['title']) > 255) {
        $errors[] = 'Title must not exceed 255 characters.';
    }
    
    if (empty($formData['category_id']) || !is_numeric($formData['category_id'])) {
        $errors[] = 'Please select a valid category.';
    }
    
    if (empty($formData['content'])) {
        $errors[] = 'Content is required.';
    }
    
    if (!empty($formData['excerpt']) && mb_strlen($formData['excerpt']) > 500) {
        $errors[] = 'Excerpt must not exceed 500 characters.';
    }
    
    if (!in_array($formData['status'], ['published', 'draft'])) {
        $formData['status'] = 'published';
    }
    
    // Handle image upload
    $imagePath = null;
    if (!empty($_FILES['featured_image']['name'])) {
        $file = $_FILES['featured_image'];
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB
        
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Error uploading image.';
        } elseif (!in_array($file['type'], $allowedTypes)) {
            $errors[] = 'Invalid image type. Only JPEG, PNG, GIF, and WebP are allowed.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'Image size must not exceed 5MB.';
        } else {
            $uploadDir = dirname(dirname(__DIR__)) . '/assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $extension;
            $uploadPath = $uploadDir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $imagePath = 'assets/uploads/' . $filename;
            } else {
                $errors[] = 'Failed to save uploaded image.';
            }
        }
    }
    
    // If no errors, insert article
    if (empty($errors)) {
        try {
            // Generate unique slug
            $slug = slug_generate($formData['title'], $pdo, 'articles');
            
            $stmt = $pdo->prepare("
                INSERT INTO articles 
                (title, slug, content, excerpt, featured_image, category_id, author_id, status, views)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
            ");
            
            $stmt->execute([
                $formData['title'],
                $slug,
                $formData['content'],
                $formData['excerpt'],
                $imagePath,
                $formData['category_id'],
                $_SESSION['admin_id'],
                $formData['status']
            ]);
            
            header('Location: index.php?success=created');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Create Article';

require_once dirname(dirname(__DIR__)) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Create New Article</h1>
    <div class="page-actions">
        <a href="index.php" class="btn btn-secondary">
            <i class="ri-arrow-left-line"></i> Back to Articles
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

<form method="POST" enctype="multipart/form-data" class="form-container">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    
    <div class="form-grid">
        <div class="form-group">
            <label class="form-label required" for="titleInput">Title</label>
            <input 
                type="text" 
                name="title" 
                id="titleInput"
                class="form-input" 
                maxlength="255"
                data-char-limit="255"
                data-counter="titleCounter"
                value="<?= sanitize_output($formData['title'] ?? '') ?>"
                required
                autofocus
            >
            <div class="char-counter" id="titleCounter">0 / 255</div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Slug (auto-generated)</label>
            <input 
                type="text" 
                id="slugInput"
                class="form-input" 
                value=""
                readonly
            >
            <div class="form-helper">The URL-friendly version of the title will be auto-generated</div>
        </div>
        
        <div class="form-group">
            <label class="form-label required">Category</label>
            <select name="category_id" class="form-select" required>
                <option value="">Select a category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= (isset($formData['category_id']) && $formData['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                    <?= sanitize_output($cat['name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label class="form-label required">Status</label>
            <div class="radio-group">
                <label class="radio-label">
                    <input 
                        type="radio" 
                        name="status" 
                        value="published"
                        <?= (!isset($formData['status']) || $formData['status'] === 'published') ? 'checked' : '' ?>
                    >
                    Published
                </label>
                <label class="radio-label">
                    <input 
                        type="radio" 
                        name="status" 
                        value="draft"
                        <?= (isset($formData['status']) && $formData['status'] === 'draft') ? 'checked' : '' ?>
                    >
                    Draft
                </label>
            </div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Excerpt (Optional)</label>
            <textarea 
                name="excerpt" 
                class="form-textarea" 
                maxlength="500"
                rows="3"
                data-char-limit="500"
                data-counter="excerptCounter"
                placeholder="A brief summary of the article (max 500 characters)"
            ><?= sanitize_output($formData['excerpt'] ?? '') ?></textarea>
            <div class="char-counter" id="excerptCounter">0 / 500</div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Featured Image (Optional)</label>
            <div class="file-input-wrapper">
                <label class="file-input-label">
                    <i class="ri-upload-2-line"></i>
                    Choose Image (JPEG, PNG, GIF, WebP - Max 5MB)
                    <input 
                        type="file" 
                        name="featured_image" 
                        id="imageInput"
                        accept="image/jpeg,image/png,image/gif,image/webp"
                    >
                </label>
            </div>
            <div class="image-preview" id="imagePreview" style="display: none;"></div>
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label required">Content</label>
            <div id="contentEditor" class="editor-container"></div>
            <input type="hidden" name="content" id="contentInput" value="<?= sanitize_output($formData['content'] ?? '') ?>">
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <button type="submit" class="btn btn-primary">
                <i class="ri-save-line"></i> Create Article
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="ri-close-line"></i> Cancel
            </a>
        </div>
    </div>
</form>

<?php require_once dirname(dirname(__DIR__)) . '/includes/admin/footer.php'; ?>