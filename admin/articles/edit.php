<?php
require_once dirname(dirname(__DIR__)) . '/config.php';
require_once dirname(dirname(__DIR__)) . '/includes/auth.php';
require_admin();

require_once dirname(dirname(__DIR__)) . '/includes/db.php';
require_once dirname(dirname(__DIR__)) . '/includes/helpers.php';

init_csrf();
$pdo = get_pdo();

$articleId = $_GET['id'] ?? 0;

if (!is_numeric($articleId) || $articleId <= 0) {
    header('Location: index.php');
    exit;
}

// Fetch article
$stmt = $pdo->prepare("SELECT * FROM articles WHERE id = ?");
$stmt->execute([$articleId]);
$article = $stmt->fetch();

if (!$article) {
    header('Location: index.php');
    exit;
}

$errors = [];
$formData = $article;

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
        'content' => $_POST['content'] ?? '',
        'featured_image' => $article['featured_image'] // Keep existing by default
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
    
    // Handle "Remove Image" checkbox
    if (isset($_POST['remove_image']) && $_POST['remove_image'] == '1') {
        // Delete old image file
        if ($article['featured_image'] && file_exists(dirname(dirname(__DIR__)) . '/' . $article['featured_image'])) {
            unlink(dirname(dirname(__DIR__)) . '/' . $article['featured_image']);
        }
        $formData['featured_image'] = null;
    }
    
    // Handle new image upload (only if not removing)
    if (!isset($_POST['remove_image']) && !empty($_FILES['featured_image']['name'])) {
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
                // Delete old image
                if ($article['featured_image'] && file_exists(dirname(dirname(__DIR__)) . '/' . $article['featured_image'])) {
                    unlink(dirname(dirname(__DIR__)) . '/' . $article['featured_image']);
                }
                $formData['featured_image'] = 'assets/uploads/' . $filename;
            } else {
                $errors[] = 'Failed to save uploaded image.';
            }
        }
    }
    
    // If no errors, update article
    if (empty($errors)) {
        try {
            // Generate slug if title changed
            $slug = $article['slug'];
            if ($formData['title'] !== $article['title']) {
                $slug = slug_generate($formData['title'], $pdo, 'articles', $articleId);
            }
            
            $stmt = $pdo->prepare("
                UPDATE articles 
                SET title = ?, slug = ?, content = ?, excerpt = ?, 
                    featured_image = ?, category_id = ?, status = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $formData['title'],
                $slug,
                $formData['content'],
                $formData['excerpt'],
                $formData['featured_image'],
                $formData['category_id'],
                $formData['status'],
                $articleId
            ]);
            
            header('Location: index.php?success=updated');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Database error: ' . $e->getMessage();
        }
    }
}

$pageTitle = 'Edit Article';

require_once dirname(dirname(__DIR__)) . '/includes/admin/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Edit Article</h1>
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
                value="<?= sanitize_output($formData['title']) ?>"
                required
                autofocus
            >
            <div class="char-counter" id="titleCounter">0 / 255</div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Slug</label>
            <input 
                type="text" 
                id="slugInput"
                class="form-input" 
                value="<?= sanitize_output($article['slug']) ?>"
                readonly
            >
            <div class="form-helper">Current slug: <code><?= sanitize_output($article['slug']) ?></code></div>
        </div>
        
        <div class="form-group">
            <label class="form-label required">Category</label>
            <select name="category_id" class="form-select" required>
                <option value="">Select a category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $formData['category_id'] == $cat['id'] ? 'selected' : '' ?>>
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
                        <?= $formData['status'] === 'published' ? 'checked' : '' ?>
                    >
                    Published
                </label>
                <label class="radio-label">
                    <input 
                        type="radio" 
                        name="status" 
                        value="draft"
                        <?= $formData['status'] === 'draft' ? 'checked' : '' ?>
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
            ><?= sanitize_output($formData['excerpt']) ?></textarea>
            <div class="char-counter" id="excerptCounter">0 / 500</div>
        </div>
        
        <div class="form-group">
            <label class="form-label">Featured Image</label>
            
            <?php if ($formData['featured_image']): ?>
            <div class="current-image-preview" id="currentImagePreview">
                <img src="<?= url($formData['featured_image']) ?>" alt="Current featured image" style="max-width: 100%; border-radius: 6px; margin-bottom: 1rem;">
                <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 1rem;">
                    <label class="radio-label" style="margin: 0;">
                        <input 
                            type="checkbox" 
                            name="remove_image" 
                            id="removeImageCheckbox"
                            value="1"
                            style="width: 18px; height: 18px;"
                        >
                        <span style="color: #DC2626; font-weight: 600;">Remove this image</span>
                    </label>
                </div>
            </div>
            <?php endif; ?>
            
            <div id="uploadImageSection">
                <div class="file-input-wrapper">
                    <label class="file-input-label">
                        <i class="ri-upload-2-line"></i>
                        <?= $formData['featured_image'] ? 'Upload New Image (replaces current)' : 'Choose Image' ?> 
                        <span style="font-size: 0.875rem; opacity: 0.8;">(JPEG, PNG, GIF, WebP - Max 5MB)</span>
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
            
            <div class="form-helper" style="margin-top: 0.75rem;">
                <?php if ($formData['featured_image']): ?>
                    <strong>Options:</strong><br>
                    • Keep current image: Do nothing<br>
                    • Replace image: Upload a new image above<br>
                    • Remove image: Check the "Remove this image" box
                <?php else: ?>
                    Upload an image to use as the featured image for this article.
                <?php endif; ?>
            </div>
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <label class="form-label required">Content</label>
            <div id="contentEditor" class="editor-container"></div>
            <input type="hidden" name="content" id="contentInput" value="<?= sanitize_output($formData['content']) ?>">
        </div>
        
        <div class="form-group" style="grid-column: 1 / -1;">
            <button type="submit" class="btn btn-primary">
                <i class="ri-save-line"></i> Update Article
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="ri-close-line"></i> Cancel
            </a>
        </div>
    </div>
</form>

<script>
// Handle remove image checkbox
document.addEventListener('DOMContentLoaded', function() {
    const removeCheckbox = document.getElementById('removeImageCheckbox');
    const uploadSection = document.getElementById('uploadImageSection');
    const imageInput = document.getElementById('imageInput');
    const currentPreview = document.getElementById('currentImagePreview');
    
    if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function() {
            if (this.checked) {
                // Disable file upload when removing
                if (imageInput) imageInput.disabled = true;
                if (uploadSection) uploadSection.style.opacity = '0.5';
                if (currentPreview) {
                    currentPreview.querySelector('img').style.opacity = '0.3';
                    currentPreview.querySelector('img').style.filter = 'grayscale(1)';
                }
            } else {
                // Re-enable file upload
                if (imageInput) imageInput.disabled = false;
                if (uploadSection) uploadSection.style.opacity = '1';
                if (currentPreview) {
                    currentPreview.querySelector('img').style.opacity = '1';
                    currentPreview.querySelector('img').style.filter = 'none';
                }
            }
        });
    }
});
</script>

<?php require_once dirname(dirname(__DIR__)) . '/includes/admin/footer.php'; ?>