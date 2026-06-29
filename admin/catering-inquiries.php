<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Catering Inquiries — Coming Soon';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminPageTitle) ?> | <?= e(APP_NAME) ?></title>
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
        <section class="admin-panel">
            <div class="admin-panel-heading admin-content-heading">
                <div>
                    <span class="admin-kicker">Coming Soon</span>
                    <h2>Catering Inquiries</h2>
                    <p>The public Catering inquiry form is hidden while the Catering section is paused. Inquiry management will be enabled when Catering is relaunched.</p>
                </div>
                <a class="admin-button admin-button-outline" href="<?= e(admin_url('index.php')) ?>">Back to Dashboard</a>
            </div>
            <div class="admin-empty-state">
                Existing inquiry records are preserved in the database, but the Catering inquiry workflow is disabled for now.
            </div>
        </section>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
