<?php

declare(strict_types=1);

$adminNavigation = [
    ['label' => 'Dashboard', 'file' => 'index.php', 'icon' => 'DB', 'permission' => 'dashboard'],
    ['label' => 'Page Content', 'file' => 'page-content.php', 'icon' => 'PC', 'permission' => 'page_content'],
    ['label' => 'Icons', 'file' => 'icons.php', 'icon' => 'IC', 'permission' => 'icons'],
    ['label' => 'Navigation', 'file' => 'navigation.php', 'icon' => 'NV', 'permission' => 'navigation'],
    ['label' => 'Menu Categories', 'file' => 'menu-categories.php', 'icon' => 'MC', 'permission' => 'menu_categories'],
    ['label' => 'Menu Items', 'file' => 'menu-items.php', 'icon' => 'MI', 'permission' => 'menu_items'],
    ['label' => 'Noodle Bar Options', 'file' => 'noodle-options.php', 'icon' => 'NO', 'permission' => 'noodle_options'],
    ['label' => 'Branches', 'file' => 'branches.php', 'icon' => 'BR', 'permission' => 'branches'],
    ['label' => 'Offers', 'file' => 'offers.php', 'icon' => 'OF', 'permission' => 'offers'],
    ['label' => 'Catering Packages — Coming Soon', 'file' => 'catering-packages.php', 'icon' => 'CP', 'permission' => 'catering_packages'],
    ['label' => 'Catering Inquiries — Coming Soon', 'file' => 'catering-inquiries.php', 'icon' => 'CI', 'permission' => 'catering_inquiries'],
    ['label' => 'Contact Inquiries', 'file' => 'contact-inquiries.php', 'icon' => 'CO', 'permission' => 'contact_inquiries'],
    ['label' => 'Gallery', 'file' => 'gallery.php', 'icon' => 'GA', 'permission' => 'gallery'],
    ['label' => 'Franchise Inquiries', 'file' => 'franchise-inquiries.php', 'icon' => 'FI', 'permission' => 'franchise_inquiries'],
    ['label' => 'SEO Manager', 'file' => 'seo.php', 'icon' => 'SE', 'permission' => 'seo'],
    ['label' => 'Website Settings', 'file' => 'settings.php', 'icon' => 'WS', 'permission' => 'settings'],
    ['label' => 'Admin Users', 'file' => 'admin-users.php', 'icon' => 'AU', 'permission' => 'admin_users'],
];
?>
<aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar>
    <div class="admin-sidebar-header">
        <a class="admin-brand" href="<?= e(admin_url('index.php')) ?>">
            <img src="<?= e(asset('images/logo/thaifoon-logo.png')) ?>" alt="ThaiFoon by Warinda">
            <span>Management Portal</span>
        </a>
        <button class="admin-sidebar-close" type="button" aria-label="Close navigation" data-sidebar-close>&times;</button>
    </div>

    <nav class="admin-sidebar-nav" aria-label="Admin navigation">
        <?php foreach ($adminNavigation as $item): ?>
            <?php if (!adminCan($item['permission'])) continue; ?>
            <?php $activeFiles = $item['file'] === 'page-content.php' ? ['page-content.php', 'edit-page.php'] : ($item['file'] === 'navigation.php' ? ['navigation.php', 'navigation-items.php'] : $item['file']); ?>
            <a class="<?= e(adminActiveNav($activeFiles)) ?>" href="<?= e(admin_url($item['file'])) ?>" <?= adminActiveNav($activeFiles) ? 'aria-current="page"' : '' ?>>
                <span class="admin-nav-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                <span><?= e($item['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-footer">
        <form method="post" action="<?= e(admin_url('logout.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
            <button class="admin-logout-link" type="submit"><span aria-hidden="true">LO</span> Logout</button>
        </form>
    </div>
</aside>
<button class="admin-sidebar-overlay" type="button" aria-label="Close navigation" data-sidebar-overlay></button>
