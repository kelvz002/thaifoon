<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/page-content-manager.php';

$adminPageTitle = 'Page Content';
$definitions = pageContentDefinitions();
$error = admin_flash('error');
$success = admin_flash('success');

try {
    preparePageContentManager();
    $statement = database()->query(
        'SELECT p.id, p.page_key, p.title_en, p.status, p.updated_at,
                COUNT(ps.id) AS section_count,
                COALESCE(MAX(ps.updated_at), p.updated_at) AS content_updated_at
         FROM pages p
         LEFT JOIN page_sections ps ON ps.page_key = p.page_key
         GROUP BY p.id, p.page_key, p.title_en, p.status, p.updated_at
         ORDER BY p.id ASC'
    );
    $databasePages = [];
    foreach ($statement->fetchAll() as $page) {
        $databasePages[$page['page_key']] = $page;
    }
} catch (Throwable $exception) {
    error_log('Page Content index failed: ' . $exception->getMessage());
    $databasePages = [];
    $error = $error ?: 'Page content is temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page Content | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<?php require __DIR__ . '/includes/sidebar.php'; ?>
<div class="admin-main">
    <?php require __DIR__ . '/includes/topbar.php'; ?>
    <main class="admin-content">
        <?php if ($error): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="admin-alert admin-alert-success" role="status"><?= e($success) ?></div><?php endif; ?>

        <section class="admin-panel">
            <div class="admin-panel-heading admin-content-heading">
                <div><span class="admin-kicker">Website content</span><h2>Pages</h2><p>Select a page to manage only its sections and media.</p></div>
                <span class="admin-count-pill"><?= number_format(count($definitions)) ?> pages</span>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table admin-content-table">
                    <thead><tr><th>Page</th><th>Page Key</th><th>Sections</th><th>Status</th><th>Last Updated</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($definitions as $pageKey => $definition): $page = $databasePages[$pageKey] ?? null; ?>
                        <tr>
                            <td><strong><?= e($definition['title']) ?></strong><small><?= e($page['title_en'] ?? $definition['title']) ?></small></td>
                            <td><span class="admin-code-label"><?= e($pageKey) ?></span></td>
                            <td><span class="admin-count-pill"><?= number_format((int) ($page['section_count'] ?? 0)) ?></span></td>
                            <td><?= statusBadge((string) ($page['status'] ?? 'inactive')) ?></td>
                            <td><?php if (!empty($page['content_updated_at'])): ?><time datetime="<?= e($page['content_updated_at']) ?>"><?= e(date('d M Y', strtotime($page['content_updated_at']))) ?></time><?php else: ?>—<?php endif; ?></td>
                            <td><div class="admin-row-actions">
                                <a class="admin-row-action" href="<?= e(admin_url('edit-page.php?page=' . rawurlencode($pageKey))) ?>">Edit Page</a>
                                <a class="admin-row-action" href="<?= e(url($definition['url'])) ?>" target="_blank" rel="noopener">View Page</a>
                                <?php if ($page): ?><a class="admin-row-action" href="<?= e(admin_url('seo.php?action=edit&id=' . (int) $page['id'])) ?>">SEO</a><?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
