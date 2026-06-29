<?php

declare(strict_types=1);
?>
<header class="admin-topbar">
    <div class="admin-topbar-title">
        <button class="admin-menu-toggle" type="button" aria-label="Open navigation" aria-controls="admin-sidebar" aria-expanded="false" data-sidebar-toggle>
            <span></span><span></span><span></span>
        </button>
        <div>
            <span class="admin-kicker">ThaiFoon management</span>
            <h1><?= e($adminPageTitle ?? 'Dashboard') ?></h1>
        </div>
    </div>
    <div class="admin-topbar-actions">
        <a class="admin-view-site" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">View website ↗</a>
        <div class="admin-user-summary">
            <span class="admin-avatar" aria-hidden="true"><?= e(strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1))) ?></span>
            <div><strong><?= e($_SESSION['admin_name'] ?? 'Administrator') ?></strong><small><?= e(ucwords(str_replace('_', ' ', $_SESSION['admin_role'] ?? 'admin'))) ?></small></div>
        </div>
    </div>
</header>
