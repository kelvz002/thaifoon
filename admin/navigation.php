<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Navigation';
$error = admin_flash('error');
$success = admin_flash('success');
$menus = [];

try {
    ensureNavigationManagementSchema();
    $statement = database()->query(
        "SELECT nm.*,
                COALESCE(SUM(CASE WHEN ni.status = 'active' THEN 1 ELSE 0 END), 0) AS active_items,
                COUNT(ni.id) AS total_items
         FROM navigation_menus nm
         LEFT JOIN navigation_items ni ON ni.menu_id = nm.id
         GROUP BY nm.id
         ORDER BY FIELD(nm.menu_key, 'header_main','mobile_main','footer_quick_links','footer_menu_links','footer_legal_links','cta_links'), nm.name"
    );
    $menus = $statement->fetchAll();
} catch (Throwable $exception) {
    error_log('Navigation manager load failed: ' . $exception->getMessage());
    $error = $error ?: 'Navigation menus could not be loaded.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Navigation | <?= e(APP_NAME) ?></title>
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
        <div class="admin-panel-heading admin-content-heading">
            <div>
                <span class="admin-kicker">Website menus</span>
                <h1>Navigation</h1>
                <p>Manage header, mobile, footer, legal, and CTA navigation groups.</p>
            </div>
        </div>

        <section class="admin-panel">
            <div class="admin-table-wrap">
                <table class="admin-table admin-content-table">
                    <thead>
                        <tr>
                            <th>Menu Name</th>
                            <th>Menu Key</th>
                            <th>Description</th>
                            <th>Items</th>
                            <th>Status</th>
                            <th><span class="admin-sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$menus): ?>
                        <tr><td class="admin-empty-state" colspan="6">No navigation groups found.</td></tr>
                    <?php else: foreach ($menus as $menu): ?>
                        <tr>
                            <td><strong><?= e($menu['name']) ?></strong></td>
                            <td><span class="admin-code-label"><?= e($menu['menu_key']) ?></span></td>
                            <td><?= e($menu['description'] ?: '—') ?></td>
                            <td><?= number_format((int) $menu['active_items']) ?> active / <?= number_format((int) $menu['total_items']) ?> total</td>
                            <td><?= statusBadge((string) $menu['status']) ?></td>
                            <td><a class="admin-button admin-button-outline" href="<?= e(admin_url('navigation-items.php?menu=' . rawurlencode((string) $menu['menu_key']))) ?>">Manage Items</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
