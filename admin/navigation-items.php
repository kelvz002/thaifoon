<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$menuKey = trim((string) ($_GET['menu'] ?? $_POST['menu_key'] ?? ''));
$adminPageTitle = 'Navigation Items';
$error = admin_flash('error');
$success = admin_flash('success');
$menu = null;
$items = [];
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add', 'edit'], true);
$pageOptions = navigationPageUrlMap() + ['custom' => ''];
$targets = ['_self' => 'Same Window', '_blank' => 'New Tab'];
$emptyRecord = [
    'id' => null,
    'menu_id' => null,
    'parent_id' => null,
    'label_en' => '',
    'label_ar' => '',
    'url' => '',
    'page_key' => '',
    'target' => '_self',
    'icon' => '',
    'css_class' => '',
    'sort_order' => 0,
    'status' => 'active',
];
$formData = $emptyRecord;

try {
    ensureNavigationManagementSchema();
    if ($menuKey === '') throw new RuntimeException('Please select a navigation menu.');
    $menuStatement = database()->prepare('SELECT * FROM navigation_menus WHERE menu_key = :menu_key LIMIT 1');
    $menuStatement->execute(['menu_key' => $menuKey]);
    $menu = $menuStatement->fetch();
    if (!$menu) throw new RuntimeException('The selected navigation menu could not be found.');
} catch (Throwable $exception) {
    error_log('Navigation item menu load failed: ' . $exception->getMessage());
    admin_flash('error', $exception->getMessage());
    redirect('admin/navigation.php');
}

$menuId = (int) $menu['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');
    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$id) throw new RuntimeException('The selected navigation item is invalid.');
            $delete = database()->prepare('DELETE FROM navigation_items WHERE id = :id AND menu_id = :menu_id');
            $delete->execute(['id' => $id, 'menu_id' => $menuId]);
            admin_flash('success', 'Navigation item deleted successfully.');
            redirect('admin/navigation-items.php?menu=' . rawurlencode($menuKey));
        } catch (Throwable $exception) {
            error_log('Navigation item delete failed: ' . $exception->getMessage());
            $error = 'Unable to delete the navigation item. Please try again.';
        }
    } elseif ($formAction === 'toggle') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$id) throw new RuntimeException('The selected navigation item is invalid.');
            $toggle = database()->prepare("UPDATE navigation_items SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id = :id AND menu_id = :menu_id");
            $toggle->execute(['id' => $id, 'menu_id' => $menuId]);
            admin_flash('success', 'Navigation item status updated.');
            redirect('admin/navigation-items.php?menu=' . rawurlencode($menuKey));
        } catch (Throwable $exception) {
            error_log('Navigation item status update failed: ' . $exception->getMessage());
            $error = 'Unable to update the navigation item status. Please try again.';
        }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $pageKey = trim((string) ($_POST['page_key'] ?? ''));
        $url = trim((string) ($_POST['url'] ?? ''));
        if ($pageKey !== '' && $pageKey !== 'custom' && $url === '') {
            $url = navigationUrlForPageKey($pageKey);
        }
        if ($pageKey === 'custom') $pageKey = '';

        $formData = [
            'id' => $id,
            'menu_id' => $menuId,
            'parent_id' => filter_var($_POST['parent_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'label_en' => trim((string) ($_POST['label_en'] ?? '')),
            'label_ar' => trim((string) ($_POST['label_ar'] ?? '')),
            'url' => $url,
            'page_key' => $pageKey,
            'target' => (string) ($_POST['target'] ?? '_self'),
            'icon' => trim((string) ($_POST['icon'] ?? '')),
            'css_class' => trim((string) ($_POST['css_class'] ?? '')),
            'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];

        try {
            if ($formData['label_en'] === '') throw new RuntimeException('Label EN is required.');
            if ($formData['url'] === '' && $formData['page_key'] === '') throw new RuntimeException('Please enter a URL or choose a page key.');
            if (!is_safe_link($formData['url'])) throw new RuntimeException('Please enter a safe URL.');
            if (!in_array($formData['target'], ['_self', '_blank'], true)) throw new RuntimeException('Please select a valid target.');
            if (!in_array($formData['status'], ['active', 'inactive'], true)) throw new RuntimeException('Please select a valid status.');
            if ($formData['parent_id'] && $formData['parent_id'] === $id) throw new RuntimeException('An item cannot be its own parent.');
            if ($formData['parent_id']) {
                $parentCheck = database()->prepare('SELECT COUNT(*) FROM navigation_items WHERE id = :id AND menu_id = :menu_id');
                $parentCheck->execute(['id' => $formData['parent_id'], 'menu_id' => $menuId]);
                if ((int) $parentCheck->fetchColumn() < 1) throw new RuntimeException('Please select a valid parent item.');
            }

            $parameters = [
                'menu_id' => $menuId,
                'parent_id' => $formData['parent_id'],
                'label_en' => $formData['label_en'],
                'label_ar' => $formData['label_ar'] !== '' ? $formData['label_ar'] : null,
                'url' => $formData['url'] !== '' ? $formData['url'] : null,
                'page_key' => $formData['page_key'] !== '' ? $formData['page_key'] : null,
                'target' => $formData['target'],
                'icon' => $formData['icon'] !== '' ? $formData['icon'] : null,
                'css_class' => $formData['css_class'] !== '' ? $formData['css_class'] : null,
                'sort_order' => $formData['sort_order'],
                'status' => $formData['status'],
            ];

            if ($id) {
                $statement = database()->prepare(
                    'UPDATE navigation_items SET parent_id=:parent_id,label_en=:label_en,label_ar=:label_ar,url=:url,page_key=:page_key,target=:target,icon=:icon,css_class=:css_class,sort_order=:sort_order,status=:status WHERE id=:id AND menu_id=:menu_id'
                );
                $parameters['id'] = $id;
            } else {
                $statement = database()->prepare(
                    'INSERT INTO navigation_items (menu_id,parent_id,label_en,label_ar,url,page_key,target,icon,css_class,sort_order,status)
                     VALUES (:menu_id,:parent_id,:label_en,:label_ar,:url,:page_key,:target,:icon,:css_class,:sort_order,:status)'
                );
            }

            $statement->execute($parameters);
            admin_flash('success', $id ? 'Navigation item updated successfully.' : 'Navigation item added successfully.');
            redirect('admin/navigation-items.php?menu=' . rawurlencode($menuKey));
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Navigation item save failed: ' . $exception->getMessage());
            $error = 'Unable to save navigation changes. Please check the fields and try again.';
        }
    }
}

try {
    $itemsStatement = database()->prepare('SELECT * FROM navigation_items WHERE menu_id = :menu_id ORDER BY COALESCE(parent_id, 0), sort_order ASC, id ASC');
    $itemsStatement->execute(['menu_id' => $menuId]);
    $items = $itemsStatement->fetchAll();
} catch (Throwable $exception) {
    error_log('Navigation item list failed: ' . $exception->getMessage());
    $items = [];
    $error = $error ?: 'Navigation items could not be loaded.';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action === 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) redirect('admin/navigation-items.php?menu=' . rawurlencode($menuKey));
    foreach ($items as $item) {
        if ((int) $item['id'] === $id) {
            $formData = array_merge($emptyRecord, $item);
            break;
        }
    }
    if (!$formData['id']) {
        admin_flash('error', 'The selected navigation item could not be found.');
        redirect('admin/navigation-items.php?menu=' . rawurlencode($menuKey));
    }
}

$parentOptions = array_filter($items, static fn(array $item): bool => (int) $item['id'] !== (int) ($formData['id'] ?? 0));
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($menu['name']) ?> Items | <?= e(APP_NAME) ?></title>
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

        <div class="admin-page-editor-heading">
            <div>
                <a class="admin-text-link" href="<?= e(admin_url('navigation.php')) ?>">← Back to Navigation</a>
                <span class="admin-kicker">Navigation items</span>
                <h1><?= e($menu['name']) ?></h1>
                <p><span class="admin-code-label"><?= e($menu['menu_key']) ?></span> · <?= statusBadge((string) $menu['status']) ?> · <?= e($menu['description'] ?: 'No description') ?></p>
            </div>
            <a class="admin-button" href="<?= e(admin_url('navigation-items.php?menu=' . rawurlencode($menuKey) . '&action=add')) ?>">Add Item</a>
        </div>

        <?php if ($showForm): ?>
            <section class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><span class="admin-kicker">Menu item</span><h2><?= $formData['id'] ? 'Edit item' : 'Add item' ?></h2></div><a class="admin-button admin-button-outline" href="<?= e(admin_url('navigation-items.php?menu=' . rawurlencode($menuKey))) ?>">Cancel</a></div>
                <form class="admin-form" method="post" action="<?= e(admin_url('navigation-items.php')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save">
                    <input type="hidden" name="menu_key" value="<?= e($menuKey) ?>">
                    <input type="hidden" name="id" value="<?= e($formData['id']) ?>">
                    <div class="admin-language-grid">
                        <fieldset><legend>English</legend><label>Label EN<input name="label_en" value="<?= e($formData['label_en']) ?>" required></label></fieldset>
                        <fieldset dir="rtl"><legend>Arabic</legend><label>Label AR<input name="label_ar" value="<?= e($formData['label_ar']) ?>"></label></fieldset>
                    </div>
                    <div class="admin-form-grid admin-form-grid-3">
                        <label>Page Key<select name="page_key" data-navigation-page-key><option value="custom">Custom</option><?php foreach ($pageOptions as $key => $path): if ($key === 'custom') continue; ?><option value="<?= e($key) ?>" <?= (string) $formData['page_key'] === $key ? 'selected' : '' ?>><?= e($key) ?></option><?php endforeach; ?></select><small>Choose a page or use Custom with a URL.</small></label>
                        <label>URL<input name="url" value="<?= e($formData['url']) ?>" data-navigation-url placeholder="menu.php or https://..."></label>
                        <label>Parent Item<select name="parent_id"><option value="">No parent</option><?php foreach ($parentOptions as $parent): ?><option value="<?= (int) $parent['id'] ?>" <?= (int) ($formData['parent_id'] ?? 0) === (int) $parent['id'] ? 'selected' : '' ?>><?= e($parent['label_en']) ?></option><?php endforeach; ?></select></label>
                        <label>Target<select name="target"><?php foreach ($targets as $value => $label): ?><option value="<?= e($value) ?>" <?= (string) $formData['target'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                        <label>Icon<input name="icon" value="<?= e($formData['icon']) ?>" placeholder="Optional icon text/class"></label>
                        <label>CSS Class<input name="css_class" value="<?= e($formData['css_class']) ?>" placeholder="Optional CSS class"></label>
                    </div>
                    <div class="admin-form-grid admin-form-grid-2">
                        <label>Sort Order<input type="number" name="sort_order" value="<?= e($formData['sort_order']) ?>" min="0" max="9999"></label>
                        <label>Status<select name="status"><option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
                    </div>
                    <div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?= e(admin_url('navigation-items.php?menu=' . rawurlencode($menuKey))) ?>">Cancel</a><button class="admin-button" type="submit">Save Item</button></div>
                </form>
            </section>
        <?php endif; ?>

        <section class="admin-panel">
            <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Items</span><h2><?= e($menu['name']) ?> Items</h2><p>Use sort order to control display order. Parent items are reserved for future dropdown support.</p></div></div>
            <div class="admin-table-wrap">
                <table class="admin-table admin-content-table">
                    <thead><tr><th>Label</th><th>URL</th><th>Page Key</th><th>Parent</th><th>Target</th><th>Order</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    <?php if (!$items): ?>
                        <tr><td class="admin-empty-state" colspan="8">No navigation items found.</td></tr>
                    <?php else: $names = array_column($items, 'label_en', 'id'); foreach ($items as $item): ?>
                        <tr>
                            <td><strong><?= e($item['label_en']) ?></strong><?php if ($item['label_ar']): ?><small dir="rtl"><?= e($item['label_ar']) ?></small><?php endif; ?></td>
                            <td><?= e($item['url'] ?: '—') ?></td>
                            <td><?= $item['page_key'] ? '<span class="admin-code-label">' . e($item['page_key']) . '</span>' : '—' ?></td>
                            <td><?= e($names[$item['parent_id']] ?? '—') ?></td>
                            <td><?= e($targets[$item['target']] ?? $item['target']) ?></td>
                            <td><?= number_format((int) $item['sort_order']) ?></td>
                            <td><?= statusBadge((string) $item['status']) ?></td>
                            <td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url('navigation-items.php?menu=' . rawurlencode($menuKey) . '&action=edit&id=' . (int) $item['id'])) ?>">Edit</a><form method="post" action="<?= e(admin_url('navigation-items.php')) ?>"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="toggle"><input type="hidden" name="menu_key" value="<?= e($menuKey) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="admin-row-action" type="submit"><?= $item['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form><form method="post" action="<?= e(admin_url('navigation-items.php')) ?>" data-confirm="Delete this navigation item permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="menu_key" value="<?= e($menuKey) ?>"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
<script>
const navigationPageUrls = <?= json_encode(navigationPageUrlMap(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;
document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-navigation-page-key]')) return;
    const form = event.target.closest('form');
    const urlInput = form ? form.querySelector('[data-navigation-url]') : null;
    const value = event.target.value;
    if (urlInput && value !== 'custom' && urlInput.value.trim() === '') {
        urlInput.value = navigationPageUrls[value] || '';
    }
});
</script>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
