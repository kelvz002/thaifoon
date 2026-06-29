<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Menu Categories';
$emptyRecord = [
    'id' => null,
    'name_en' => '',
    'name_ar' => '',
    'slug' => '',
    'description_en' => '',
    'description_ar' => '',
    'image' => null,
    'image_mobile' => null,
    'icon_id' => null,
    'icon_image' => null,
    'icon_size_desktop' => '',
    'icon_size_tablet' => '',
    'icon_size_mobile' => '',
    'sort_order' => 0,
    'show_on_homepage' => 1,
    'status' => 'active',
];
$formData = $emptyRecord;
$error = admin_flash('error');
$success = admin_flash('success');
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add', 'edit'], true);
$availableIcons = [];

try {
    $columns = database()->query('SHOW COLUMNS FROM menu_categories')->fetchAll();
    $columnNames = array_column($columns, 'Field');
    if (!in_array('image_mobile', $columnNames, true)) {
        database()->exec('ALTER TABLE menu_categories ADD COLUMN image_mobile VARCHAR(255) NULL AFTER image');
    }
    $extraColumns = [
        'icon_id' => 'BIGINT UNSIGNED NULL AFTER image_mobile',
        'icon_image' => 'VARCHAR(255) NULL AFTER icon_id',
        'icon_size_desktop' => 'VARCHAR(32) NULL AFTER icon_image',
        'icon_size_tablet' => 'VARCHAR(32) NULL AFTER icon_size_desktop',
        'icon_size_mobile' => 'VARCHAR(32) NULL AFTER icon_size_tablet',
        'show_on_homepage' => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER sort_order',
    ];
    foreach ($extraColumns as $column => $definition) {
        if (!in_array($column, $columnNames, true)) {
            database()->exec('ALTER TABLE menu_categories ADD COLUMN ' . $column . ' ' . $definition);
            $columnNames[] = $column;
        }
    }
    try {
        $iconStatement = database()->prepare('SELECT id, icon_key, name FROM icons WHERE status=:status ORDER BY icon_type,name,id');
        $iconStatement->execute(['status'=>'active']);
        $availableIcons = $iconStatement->fetchAll();
    } catch (PDOException $iconException) {
        $availableIcons = [];
    }
} catch (PDOException $exception) {
    error_log('Menu category mobile image column check failed: ' . $exception->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');

    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if (!$id) {
                throw new RuntimeException('The selected category is invalid.');
            }

            $find = database()->prepare('SELECT image, image_mobile, icon_image FROM menu_categories WHERE id = :id LIMIT 1');
            $find->execute(['id' => $id]);
            $record = $find->fetch();

            if (!$record) {
                throw new RuntimeException('The selected category could not be found.');
            }

            $delete = database()->prepare('DELETE FROM menu_categories WHERE id = :id');
            $delete->execute(['id' => $id]);
            delete_uploaded_image($record['image']);
            delete_uploaded_image($record['image_mobile']);
            delete_uploaded_image($record['icon_image']);
            admin_flash('success', 'Menu category deleted successfully.');
            redirect('admin/menu-categories.php');
        } catch (PDOException $exception) {
            error_log('Menu category delete failed: ' . $exception->getMessage());
            $error = $exception->getCode() === '23000'
                ? 'This category is used by menu items and cannot be deleted yet.'
                : 'The menu category could not be deleted.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $formData = [
            'id' => $id,
            'name_en' => trim((string) ($_POST['name_en'] ?? '')),
            'name_ar' => trim((string) ($_POST['name_ar'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'description_ar' => trim((string) ($_POST['description_ar'] ?? '')),
            'image' => null,
            'image_mobile' => null,
            'icon_id' => filter_var($_POST['icon_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'icon_image' => null,
            'icon_size_desktop' => trim((string) ($_POST['icon_size_desktop'] ?? '')),
            'icon_size_tablet' => trim((string) ($_POST['icon_size_tablet'] ?? '')),
            'icon_size_mobile' => trim((string) ($_POST['icon_size_mobile'] ?? '')),
            'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
            'show_on_homepage' => !empty($_POST['show_on_homepage']) ? 1 : 0,
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];
        if ($formData['slug'] === '' && $formData['name_en'] !== '') {
            $formData['slug'] = slugify($formData['name_en']);
        }

        if ($formData['name_en'] === '') {
            $error = 'Name EN is required.';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $formData['slug'])) {
            $error = 'Slug may contain lowercase letters, numbers, and hyphens only.';
        } elseif ($formData['sort_order'] > 9999) {
            $error = 'Sort order must be between 0 and 9999.';
        } elseif (($formData['icon_size_desktop'] !== '' && cms_font_size($formData['icon_size_desktop']) === null)
            || ($formData['icon_size_tablet'] !== '' && cms_font_size($formData['icon_size_tablet']) === null)
            || ($formData['icon_size_mobile'] !== '' && cms_font_size($formData['icon_size_mobile']) === null)) {
            $error = 'Icon sizes must use valid CSS sizes like 24px, 2rem, or 100%.';
        } elseif (!in_array($formData['status'], ['active', 'inactive'], true)) {
            $error = 'Please select a valid status.';
        } else {
            $newImage = null;
            $newMobileImage = null;
            $newIconImage = null;

            try {
                $currentImage = null;
                $currentMobileImage = null;
                $currentIconImage = null;

                if ($id) {
                    $find = database()->prepare('SELECT image, image_mobile, icon_image FROM menu_categories WHERE id = :id LIMIT 1');
                    $find->execute(['id' => $id]);
                    $currentRow = $find->fetch();

                    if (!$currentRow) {
                        throw new RuntimeException('The selected category could not be found.');
                    }

                    $currentImage = $currentRow['image'] ?: null;
                    $currentMobileImage = $currentRow['image_mobile'] ?: null;
                    $currentIconImage = $currentRow['icon_image'] ?: null;
                    $formData['image'] = $currentImage;
                    $formData['image_mobile'] = $currentMobileImage;
                    $formData['icon_image'] = $currentIconImage;
                }

                $newImage = upload_image($_FILES['image'] ?? [], 'menu');
                $newMobileImage = upload_image($_FILES['image_mobile'] ?? [], 'menu');
                $newIconImage = upload_image($_FILES['icon_image'] ?? [], 'icons');
                $savedImage = $newImage ?: $currentImage;
                $savedMobileImage = $newMobileImage ?: $currentMobileImage;
                $savedIconImage = $newIconImage ?: $currentIconImage;

                if (!empty($_POST['remove_image']) && !$newImage) {
                    $savedImage = null;
                }
                if (!empty($_POST['remove_image_mobile']) && !$newMobileImage) {
                    $savedMobileImage = null;
                }
                if (!empty($_POST['remove_icon_image']) && !$newIconImage) {
                    $savedIconImage = null;
                }

                $parameters = [
                    'name_en' => $formData['name_en'],
                    'name_ar' => $formData['name_ar'] ?: null,
                    'slug' => $formData['slug'],
                    'description_en' => $formData['description_en'] ?: null,
                    'description_ar' => $formData['description_ar'] ?: null,
                    'image' => $savedImage,
                    'image_mobile' => $savedMobileImage,
                    'icon_id' => $formData['icon_id'],
                    'icon_image' => $savedIconImage,
                    'icon_size_desktop' => cms_font_size($formData['icon_size_desktop']),
                    'icon_size_tablet' => cms_font_size($formData['icon_size_tablet']),
                    'icon_size_mobile' => cms_font_size($formData['icon_size_mobile']),
                    'sort_order' => $formData['sort_order'],
                    'show_on_homepage' => $formData['show_on_homepage'],
                    'status' => $formData['status'],
                ];

                if ($id) {
                    $statement = database()->prepare(
                        'UPDATE menu_categories SET name_en = :name_en, name_ar = :name_ar, slug = :slug,
                         description_en = :description_en, description_ar = :description_ar, image = :image, image_mobile = :image_mobile,
                         icon_id = :icon_id, icon_image = :icon_image, icon_size_desktop = :icon_size_desktop,
                         icon_size_tablet = :icon_size_tablet, icon_size_mobile = :icon_size_mobile,
                         sort_order = :sort_order, show_on_homepage = :show_on_homepage, status = :status WHERE id = :id'
                    );
                    $parameters['id'] = $id;
                } else {
                    $statement = database()->prepare(
                        'INSERT INTO menu_categories (name_en, name_ar, slug, description_en, description_ar, image, image_mobile, icon_id, icon_image, icon_size_desktop, icon_size_tablet, icon_size_mobile, sort_order, show_on_homepage, status)
                         VALUES (:name_en, :name_ar, :slug, :description_en, :description_ar, :image, :image_mobile, :icon_id, :icon_image, :icon_size_desktop, :icon_size_tablet, :icon_size_mobile, :sort_order, :show_on_homepage, :status)'
                    );
                }

                $statement->execute($parameters);

                if ($newImage && $currentImage) {
                    delete_uploaded_image($currentImage);
                } elseif (!$newImage && !empty($_POST['remove_image']) && $currentImage) {
                    delete_uploaded_image($currentImage);
                }
                if ($newMobileImage && $currentMobileImage) {
                    delete_uploaded_image($currentMobileImage);
                } elseif (!$newMobileImage && !empty($_POST['remove_image_mobile']) && $currentMobileImage) {
                    delete_uploaded_image($currentMobileImage);
                }
                if ($newIconImage && $currentIconImage) {
                    delete_uploaded_image($currentIconImage);
                } elseif (!$newIconImage && !empty($_POST['remove_icon_image']) && $currentIconImage) {
                    delete_uploaded_image($currentIconImage);
                }

                admin_flash('success', $id ? 'Menu category updated successfully.' : 'Menu category added successfully.');
                redirect('admin/menu-categories.php');
            } catch (PDOException $exception) {
                if ($newImage) {
                    delete_uploaded_image($newImage);
                }
                if ($newMobileImage) {
                    delete_uploaded_image($newMobileImage);
                }
                if ($newIconImage) {
                    delete_uploaded_image($newIconImage);
                }

                error_log('Menu category save failed: ' . $exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'That category slug already exists.'
                    : 'The menu category could not be saved.';
            } catch (RuntimeException $exception) {
                if ($newImage) {
                    delete_uploaded_image($newImage);
                }
                if ($newMobileImage) {
                    delete_uploaded_image($newMobileImage);
                }
                if ($newIconImage) {
                    delete_uploaded_image($newIconImage);
                }

                $error = $exception->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action === 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) {
        redirect('admin/menu-categories.php');
    }

    $statement = database()->prepare('SELECT * FROM menu_categories WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $formData = $statement->fetch() ?: $emptyRecord;

    if (!$formData['id']) {
        admin_flash('error', 'The selected category could not be found.');
        redirect('admin/menu-categories.php');
    }
}

try {
    $statement = database()->prepare('SELECT * FROM menu_categories ORDER BY sort_order ASC, id ASC');
    $statement->execute();
    $records = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Menu category list failed: ' . $exception->getMessage());
    $records = [];
    $error = $error ?: 'Menu categories are temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu Categories | <?= e(APP_NAME) ?></title>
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

        <?php if ($showForm): ?>
            <section class="admin-panel admin-form-panel">
                <div class="admin-panel-heading"><div><span class="admin-kicker">Menu builder</span><h2><?= $formData['id'] ? 'Edit category' : 'Add category' ?></h2></div><a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-categories.php')) ?>">Cancel</a></div>
                <form class="admin-form" method="post" action="<?= e(admin_url('menu-categories.php')) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save">
                    <input type="hidden" name="id" value="<?= e($formData['id']) ?>">
                    <div class="admin-language-grid">
                        <fieldset><legend>English content</legend><label>Name EN<input name="name_en" value="<?= e($formData['name_en']) ?>" required></label><label>Description EN<textarea name="description_en" rows="6"><?= e($formData['description_en']) ?></textarea></label></fieldset>
                        <fieldset dir="rtl"><legend>المحتوى العربي</legend><label>الاسم بالعربية<input name="name_ar" value="<?= e($formData['name_ar']) ?>"></label><label>الوصف بالعربية<textarea name="description_ar" rows="6"><?= e($formData['description_ar']) ?></textarea></label></fieldset>
                    </div>
                    <div class="admin-form-grid admin-form-grid-3">
                        <label>Slug<input name="slug" value="<?= e($formData['slug']) ?>" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="rice-dishes" required></label>
                        <label>Desktop Category Image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>Used at 768px and above.</small></label>
                        <label>Mobile Category Image<input type="file" name="image_mobile" accept="image/jpeg,image/png,image/webp"><small>Used at 767px and below.</small></label>
                        <label>Sort Order<input type="number" name="sort_order" value="<?= e($formData['sort_order']) ?>" min="0" max="9999"></label>
                        <label class="admin-switch"><input type="checkbox" name="show_on_homepage" value="1" <?= !empty($formData['show_on_homepage']) ? 'checked' : '' ?>><span><strong>Featured on Homepage</strong><small>Show this category in the homepage Explore Our Menu section.</small></span></label>
                    </div>
                    <?php if ($formData['image']): ?><div class="admin-current-image"><img src="<?= e(url($formData['image'])) ?>" alt="Current category image"><label class="admin-checkbox"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div><?php endif; ?>
                    <?php if ($formData['image_mobile']): ?><div class="admin-current-image"><img src="<?= e(url($formData['image_mobile'])) ?>" alt="Current mobile category image"><label class="admin-checkbox"><input type="checkbox" name="remove_image_mobile" value="1"> Remove mobile image</label></div><?php endif; ?>
                    <details class="admin-subsection" open><summary>Icon Settings</summary><div class="admin-form-grid admin-form-grid-3">
                        <label>Select Icon<select name="icon_id"><option value="">Use uploaded/fallback icon</option><?php foreach($availableIcons as $iconOption):?><option value="<?=(int)$iconOption['id']?>" <?=((int)($formData['icon_id']??0)===(int)$iconOption['id'])?'selected':''?>><?=e($iconOption['name'].' — '.$iconOption['icon_key'])?></option><?php endforeach;?></select></label>
                        <label>Upload Category Icon<input type="file" name="icon_image" accept="image/svg+xml,image/jpeg,image/png,image/webp"><small>Overrides selected global icon in menu tabs.</small></label>
                        <label>Desktop Icon Size<input name="icon_size_desktop" value="<?=e($formData['icon_size_desktop']??'')?>" placeholder="32px"></label>
                        <label>Tablet Icon Size<input name="icon_size_tablet" value="<?=e($formData['icon_size_tablet']??'')?>" placeholder="28px"></label>
                        <label>Mobile Icon Size<input name="icon_size_mobile" value="<?=e($formData['icon_size_mobile']??'')?>" placeholder="24px"></label>
                    </div><?php if (!empty($formData['icon_image'])): ?><div class="admin-current-image"><img src="<?= e(url($formData['icon_image'])) ?>" alt="Current category icon"><label class="admin-checkbox"><input type="checkbox" name="remove_icon_image" value="1"> Remove category icon</label></div><?php endif; ?></details>
                    <label>Status<select name="status"><option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
                    <div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-categories.php')) ?>">Cancel</a><button class="admin-button" type="submit">Save Category</button></div>
                </form>
            </section>
        <?php else: ?>
            <section class="admin-panel">
                <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Menu builder</span><h2>Menu Categories</h2><p>Manage the category tabs and cards shown across the public menu pages.</p></div><a class="admin-button" href="<?= e(admin_url('menu-categories.php?action=add')) ?>">Add Category</a></div>
                <div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Image</th><th>Icon</th><th>Category</th><th>Slug</th><th>Description</th><th>Order</th><th>Homepage</th><th>Status</th><th>Updated</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
                <?php if (!$records): ?><tr><td class="admin-empty-state" colspan="10">No menu categories found.</td></tr><?php else: foreach ($records as $record): ?><tr>
                    <td><?php if ($record['image']): ?><img class="admin-table-thumb" src="<?= e(url($record['image'])) ?>" alt=""><?php else: ?><span class="admin-table-placeholder">No image</span><?php endif; ?></td>
                    <td><?php if (!empty($record['icon_image'])): ?><img class="admin-table-thumb" src="<?= e(url($record['icon_image'])) ?>" alt=""><?php elseif (!empty($record['icon_id'])): ?><span class="admin-code-label">Icon #<?= (int) $record['icon_id'] ?></span><?php else: ?><span class="admin-table-placeholder">Fallback</span><?php endif; ?></td>
                    <td><strong><?= e($record['name_en']) ?></strong><?php if ($record['name_ar']): ?><small dir="rtl"><?= e($record['name_ar']) ?></small><?php endif; ?></td>
                    <td><span class="admin-code-label"><?= e($record['slug']) ?></span></td>
                    <td><?= e($record['description_en'] ?: '—') ?></td>
                    <td><?= number_format((int) $record['sort_order']) ?></td>
                    <td><?= !empty($record['show_on_homepage']) ? statusBadge('active') : statusBadge('inactive') ?></td>
                    <td><?= statusBadge($record['status']) ?></td>
                    <td><?= e(date('d M Y', strtotime($record['updated_at']))) ?></td>
                    <td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url('menu-categories.php?action=edit&id=' . (int) $record['id'])) ?>">Edit</a><form method="post" action="<?= e(admin_url('menu-categories.php')) ?>" data-confirm="Delete this menu category permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td>
                </tr><?php endforeach; endif; ?></tbody></table></div>
            </section>
        <?php endif; ?>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
