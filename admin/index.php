<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Dashboard';
$dashboardError = null;
$statistics = [
    ['label' => 'Total menu items', 'value' => 0, 'icon' => 'MI', 'tone' => 'purple'],
    ['label' => 'Active menu items', 'value' => 0, 'icon' => 'AM', 'tone' => 'green'],
    ['label' => 'Total branches', 'value' => 0, 'icon' => 'BR', 'tone' => 'gold'],
    ['label' => 'Active offers', 'value' => 0, 'icon' => 'OF', 'tone' => 'red'],
    ['label' => 'New contact inquiries', 'value' => 0, 'icon' => 'CI', 'tone' => 'purple'],
    ['label' => 'New catering inquiries', 'value' => 0, 'icon' => 'CT', 'tone' => 'green'],
    ['label' => 'New franchise inquiries', 'value' => 0, 'icon' => 'FI', 'tone' => 'gold'],
    ['label' => 'Gallery images', 'value' => 0, 'icon' => 'GI', 'tone' => 'red'],
];
$recentInquiries = [];

try {
    $statistics[0]['value'] = getCount('menu_items');
    $statistics[1]['value'] = getCount('menu_items', ['status' => 'active']);
    $statistics[2]['value'] = getCount('branches');
    $statistics[3]['value'] = getCount('offers', ['status' => 'active']);
    $statistics[4]['value'] = getCount('contact_inquiries', ['status' => 'new']);
    $statistics[5]['value'] = getCount('catering_inquiries', ['status' => 'new']);
    $statistics[6]['value'] = getCount('franchise_inquiries', ['status' => 'new']);
    $statistics[7]['value'] = getCount('gallery');
    $recentInquiries = getRecentInquiries(8);
} catch (PDOException $exception) {
    error_log('Dashboard data load failed: ' . $exception->getMessage());
    $dashboardError = 'Dashboard data is temporarily unavailable. Please refresh in a moment.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | <?= e(APP_NAME) ?></title>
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
        <?php if ($dashboardError): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($dashboardError) ?></div><?php endif; ?>

        <section class="admin-stats" aria-label="Website statistics">
            <?php foreach ($statistics as $statistic): ?>
                <article class="admin-stat-card">
                    <div><span class="admin-stat-label"><?= e($statistic['label']) ?></span><strong><?= number_format((int) $statistic['value']) ?></strong><small>Current database total</small></div>
                    <span class="admin-stat-icon admin-stat-icon-<?= e($statistic['tone']) ?>" aria-hidden="true"><?= e($statistic['icon']) ?></span>
                </article>
            <?php endforeach; ?>
        </section>

        <section class="admin-panel admin-inquiries-panel">
            <div class="admin-panel-heading">
                <div><span class="admin-kicker">Latest activity</span><h2>Recent inquiries</h2></div>
                <a class="admin-text-link" href="<?= e(admin_url('contact-inquiries.php')) ?>">View all inquiries →</a>
            </div>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Type</th><th>Name</th><th>Contact</th><th>Status</th><th>Received</th><th><span class="admin-sr-only">Action</span></th></tr></thead>
                    <tbody>
                    <?php if ($recentInquiries === []): ?>
                        <tr><td class="admin-empty-state" colspan="6">No inquiries have been received yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentInquiries as $inquiry): ?>
                            <tr>
                                <td><span class="admin-type-label"><?= e($inquiry['inquiry_type']) ?></span></td>
                                <td><strong><?= e($inquiry['name']) ?></strong></td>
                                <td><a href="mailto:<?= e($inquiry['email']) ?>"><?= e($inquiry['email']) ?></a><?php if ($inquiry['phone']): ?><small><?= e($inquiry['phone']) ?></small><?php endif; ?></td>
                                <td><?= statusBadge($inquiry['status']) ?></td>
                                <td><time datetime="<?= e($inquiry['created_at']) ?>"><?= e(date('d M Y', strtotime($inquiry['created_at']))) ?><small><?= e(date('g:i A', strtotime($inquiry['created_at']))) ?></small></time></td>
                                <td><a class="admin-row-action" href="<?= e(admin_url($inquiry['detail_page'] . '?id=' . (int) $inquiry['id'])) ?>">View</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
