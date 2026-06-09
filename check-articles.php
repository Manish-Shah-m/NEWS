<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

$pdo = get_pdo();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Article Debug Check</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #BB1919; color: white; }
        tr:nth-child(even) { background: #f9f9f9; }
        .published { color: green; font-weight: bold; }
        .draft { color: orange; font-weight: bold; }
        h1 { color: #BB1919; }
        .stats { background: #f0f0f0; padding: 15px; margin: 20px 0; border-radius: 5px; }
        .stats strong { color: #BB1919; }
        a { color: #BB1919; }
    </style>
</head>
<body>
    <h1>📊 Article Database Check</h1>
    
    <?php
    // Get statistics
    $totalCount = $pdo->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $publishedCount = $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'published'")->fetchColumn();
    $draftCount = $pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'draft'")->fetchColumn();
    ?>
    
    <div class="stats">
        <p><strong>Total Articles:</strong> <?= $totalCount ?></p>
        <p><strong>Published:</strong> <?= $publishedCount ?></p>
        <p><strong>Drafts:</strong> <?= $draftCount ?></p>
    </div>

    <h2>All Articles (Ordered by Newest First)</h2>
    
    <?php
    $articles = $pdo->query("
        SELECT 
            a.id,
            a.title,
            a.slug,
            a.status,
            a.views,
            a.created_at,
            c.name as category_name
        FROM articles a
        LEFT JOIN categories c ON c.id = a.category_id
        ORDER BY a.created_at DESC
    ")->fetchAll();
    ?>
    
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Views</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($articles as $article): ?>
            <tr>
                <td><?= $article['id'] ?></td>
                <td><?= htmlspecialchars($article['title']) ?></td>
                <td><?= htmlspecialchars($article['category_name']) ?></td>
                <td class="<?= $article['status'] ?>"><?= strtoupper($article['status']) ?></td>
                <td><?= number_format($article['views']) ?></td>
                <td><?= $article['created_at'] ?></td>
                <td>
                    <a href="article.php?slug=<?= $article['slug'] ?>" target="_blank">View</a> |
                    <a href="admin/articles/edit.php?id=<?= $article['id'] ?>">Edit</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Hero Section Preview (Top 3 Newest)</h2>
    <?php
    $heroArticles = $pdo->query("
        SELECT id, title, created_at 
        FROM articles 
        WHERE status = 'published' 
        ORDER BY created_at DESC 
        LIMIT 3
    ")->fetchAll();
    ?>
    <ul>
        <?php foreach ($heroArticles as $hero): ?>
        <li><strong><?= htmlspecialchars($hero['title']) ?></strong> (<?= $hero['created_at'] ?>)</li>
        <?php endforeach; ?>
    </ul>

    <h2>Latest Grid (Next 9 Newest)</h2>
    <?php
    $latestArticles = $pdo->query("
        SELECT id, title, created_at 
        FROM articles 
        WHERE status = 'published' 
        ORDER BY created_at DESC 
        LIMIT 9 OFFSET 3
    ")->fetchAll();
    ?>
    <ul>
        <?php foreach ($latestArticles as $latest): ?>
        <li><?= htmlspecialchars($latest['title']) ?> (<?= $latest['created_at'] ?>)</li>
        <?php endforeach; ?>
    </ul>

    <hr>
    <p><a href="index.php">← Back to Homepage</a> | <a href="admin/articles/index.php">Admin Panel</a></p>
</body>
</html>