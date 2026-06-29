<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Icons';
$iconTypes = ['section_icon','menu_category_icon','usp_icon','divider_icon','button_icon','branch_icon','social_icon','custom'];
$emptyRecord = [
    'id'=>null,'icon_key'=>'','name'=>'','icon_type'=>'custom','icon_file'=>null,
    'alt_text_en'=>'','alt_text_ar'=>'','width_desktop'=>'','width_tablet'=>'','width_mobile'=>'',
    'height_desktop'=>'','height_tablet'=>'','height_mobile'=>'','status'=>'active',
];
$formData = $emptyRecord;
$error = admin_flash('error');
$success = admin_flash('success');
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add','edit'], true);

function ensureIconsManagementSchema(): void
{
    database()->exec("CREATE TABLE IF NOT EXISTS icons (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        icon_key VARCHAR(100) NOT NULL,
        name VARCHAR(190) NOT NULL,
        icon_type ENUM('section_icon','menu_category_icon','usp_icon','divider_icon','button_icon','branch_icon','social_icon','custom') NOT NULL DEFAULT 'custom',
        icon_file VARCHAR(255) NULL,
        alt_text_en VARCHAR(255) NULL,
        alt_text_ar VARCHAR(255) NULL,
        width_desktop VARCHAR(32) NULL,
        width_tablet VARCHAR(32) NULL,
        width_mobile VARCHAR(32) NULL,
        height_desktop VARCHAR(32) NULL,
        height_tablet VARCHAR(32) NULL,
        height_mobile VARCHAR(32) NULL,
        status ENUM('active','inactive') NOT NULL DEFAULT 'active',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_icons_icon_key (icon_key),
        KEY idx_icons_type_status (icon_type, status),
        KEY idx_icons_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

try {
    ensureIconsManagementSchema();
} catch (Throwable $exception) {
    error_log('Icons schema preparation failed: ' . $exception->getMessage());
    $error = $error ?: 'Icon Manager could not be prepared.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');
    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'delete') {
        try {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('The selected icon is invalid.');
            $find = database()->prepare('SELECT icon_file FROM icons WHERE id = :id LIMIT 1');
            $find->execute(['id'=>$id]);
            $record = $find->fetch();
            if (!$record) throw new RuntimeException('The selected icon could not be found.');
            database()->prepare('DELETE FROM icons WHERE id = :id')->execute(['id'=>$id]);
            delete_uploaded_image($record['icon_file'] ?? null);
            admin_flash('success', 'Icon deleted successfully.');
            redirect('admin/icons.php');
        } catch (PDOException $exception) {
            error_log('Icon delete failed: ' . $exception->getMessage());
            $error = $exception->getCode() === '23000' ? 'This icon is assigned to content. Set it inactive instead.' : 'The icon could not be deleted.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $formData = [
            'id'=>$id,
            'icon_key'=>strtolower(trim((string) ($_POST['icon_key'] ?? ''))),
            'name'=>trim((string) ($_POST['name'] ?? '')),
            'icon_type'=>(string) ($_POST['icon_type'] ?? 'custom'),
            'icon_file'=>null,
            'alt_text_en'=>trim((string) ($_POST['alt_text_en'] ?? '')),
            'alt_text_ar'=>trim((string) ($_POST['alt_text_ar'] ?? '')),
            'width_desktop'=>trim((string) ($_POST['width_desktop'] ?? '')),
            'width_tablet'=>trim((string) ($_POST['width_tablet'] ?? '')),
            'width_mobile'=>trim((string) ($_POST['width_mobile'] ?? '')),
            'height_desktop'=>trim((string) ($_POST['height_desktop'] ?? '')),
            'height_tablet'=>trim((string) ($_POST['height_tablet'] ?? '')),
            'height_mobile'=>trim((string) ($_POST['height_mobile'] ?? '')),
            'status'=>(string) ($_POST['status'] ?? 'active'),
        ];
        if ($formData['icon_key'] === '' && $formData['name'] !== '') $formData['icon_key'] = slugify($formData['name']);
        $formData['icon_key'] = str_replace('-', '_', $formData['icon_key']);

        $sizeFields = ['width_desktop','width_tablet','width_mobile','height_desktop','height_tablet','height_mobile'];
        foreach ($sizeFields as $field) {
            if ($formData[$field] !== '' && cms_font_size($formData[$field]) === null) {
                $error = 'Icon sizes must use valid CSS sizes like 24px, 2rem, or 100%.';
                break;
            }
        }

        if (!$error && !preg_match('/^[a-z0-9_]+$/', $formData['icon_key'])) $error = 'Icon key may contain lowercase letters, numbers, and underscores only.';
        elseif (!$error && $formData['name'] === '') $error = 'Icon name is required.';
        elseif (!$error && !in_array($formData['icon_type'], $iconTypes, true)) $error = 'Please select a valid icon type.';
        elseif (!$error && !in_array($formData['status'], ['active','inactive'], true)) $error = 'Please select a valid status.';

        if (!$error) {
            $newIcon = null;
            try {
                $currentIcon = null;
                if ($id) {
                    $find = database()->prepare('SELECT icon_file FROM icons WHERE id = :id LIMIT 1');
                    $find->execute(['id'=>$id]);
                    $current = $find->fetch();
                    if (!$current) throw new RuntimeException('The selected icon could not be found.');
                    $currentIcon = $current['icon_file'] ?: null;
                }
                $newIcon = upload_image($_FILES['icon_file'] ?? [], 'icons');
                $savedIcon = $newIcon ?: $currentIcon;
                if (!empty($_POST['remove_icon']) && !$newIcon) $savedIcon = null;
                $parameters = $formData;
                $parameters['icon_file'] = $savedIcon;

                if ($id) {
                    $sql = 'UPDATE icons SET icon_key=:icon_key,name=:name,icon_type=:icon_type,icon_file=:icon_file,alt_text_en=:alt_text_en,alt_text_ar=:alt_text_ar,width_desktop=:width_desktop,width_tablet=:width_tablet,width_mobile=:width_mobile,height_desktop=:height_desktop,height_tablet=:height_tablet,height_mobile=:height_mobile,status=:status WHERE id=:id';
                } else {
                    unset($parameters['id']);
                    $sql = 'INSERT INTO icons (icon_key,name,icon_type,icon_file,alt_text_en,alt_text_ar,width_desktop,width_tablet,width_mobile,height_desktop,height_tablet,height_mobile,status) VALUES (:icon_key,:name,:icon_type,:icon_file,:alt_text_en,:alt_text_ar,:width_desktop,:width_tablet,:width_mobile,:height_desktop,:height_tablet,:height_mobile,:status)';
                }
                database()->prepare($sql)->execute($parameters);
                if ($newIcon && $currentIcon) delete_uploaded_image($currentIcon);
                elseif (!$newIcon && !empty($_POST['remove_icon']) && $currentIcon) delete_uploaded_image($currentIcon);
                admin_flash('success', $id ? 'Icon updated successfully.' : 'Icon added successfully.');
                redirect('admin/icons.php');
            } catch (Throwable $exception) {
                if ($newIcon) delete_uploaded_image($newIcon);
                error_log('Icon save failed: ' . $exception->getMessage());
                $error = $exception instanceof RuntimeException ? $exception->getMessage() : ($exception instanceof PDOException && $exception->getCode() === '23000' ? 'That icon key already exists.' : 'The icon could not be saved.');
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action === 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if (!$id) redirect('admin/icons.php');
    $statement = database()->prepare('SELECT * FROM icons WHERE id = :id LIMIT 1');
    $statement->execute(['id'=>$id]);
    $formData = $statement->fetch() ?: $emptyRecord;
    if (!$formData['id']) {
        admin_flash('error', 'The selected icon could not be found.');
        redirect('admin/icons.php');
    }
}

try {
    $statement = database()->prepare('SELECT * FROM icons ORDER BY icon_type ASC, name ASC, id ASC');
    $statement->execute();
    $records = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Icon list failed: ' . $exception->getMessage());
    $records = [];
    $error = $error ?: 'Icons are temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Icons | <?= e(APP_NAME) ?></title>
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
    <div class="admin-panel-heading"><div><span class="admin-kicker">Icon Manager</span><h2><?= $formData['id'] ? 'Edit Icon' : 'Add Icon' ?></h2></div><a class="admin-button admin-button-outline" href="<?= e(admin_url('icons.php')) ?>">Cancel</a></div>
    <form class="admin-form" method="post" action="<?= e(admin_url('icons.php')) ?>" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
        <input type="hidden" name="form_action" value="save">
        <input type="hidden" name="id" value="<?= e($formData['id']) ?>">
        <div class="admin-form-grid admin-form-grid-3">
            <label>Icon Key<input name="icon_key" value="<?= e($formData['icon_key']) ?>" pattern="[a-z0-9_]+" required><small>Example: divider_lotus</small></label>
            <label>Name<input name="name" value="<?= e($formData['name']) ?>" required></label>
            <label>Icon Type<select name="icon_type"><?php foreach ($iconTypes as $type): ?><option value="<?= e($type) ?>" <?= $formData['icon_type'] === $type ? 'selected' : '' ?>><?= e(ucwords(str_replace('_',' ', $type))) ?></option><?php endforeach; ?></select></label>
            <label>Icon File<input type="file" name="icon_file" accept="image/svg+xml,image/png,image/jpeg,image/webp"><small>PNG or SVG preferred. JPG, JPEG, WebP also allowed.</small></label>
            <label>Status<select name="status"><option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
        </div>
        <?php if (!empty($formData['icon_file'])): ?><div class="admin-current-image"><img src="<?= e(url($formData['icon_file'])) ?>" alt=""><label class="admin-checkbox"><input type="checkbox" name="remove_icon" value="1"> Remove current icon file</label></div><?php endif; ?>
        <div class="admin-form-grid admin-form-grid-2">
            <label>Alt Text EN<input name="alt_text_en" value="<?= e($formData['alt_text_en']) ?>"></label>
            <label>Alt Text AR<input name="alt_text_ar" value="<?= e($formData['alt_text_ar']) ?>" dir="rtl"></label>
        </div>
        <details class="admin-subsection" open><summary>Responsive Icon Sizes</summary><div class="admin-form-grid admin-form-grid-3">
            <label>Desktop Width<input name="width_desktop" value="<?= e($formData['width_desktop']) ?>" placeholder="24px"></label>
            <label>Tablet Width<input name="width_tablet" value="<?= e($formData['width_tablet']) ?>" placeholder="22px"></label>
            <label>Mobile Width<input name="width_mobile" value="<?= e($formData['width_mobile']) ?>" placeholder="20px"></label>
            <label>Desktop Height<input name="height_desktop" value="<?= e($formData['height_desktop']) ?>" placeholder="auto or 24px"></label>
            <label>Tablet Height<input name="height_tablet" value="<?= e($formData['height_tablet']) ?>" placeholder="auto or 22px"></label>
            <label>Mobile Height<input name="height_mobile" value="<?= e($formData['height_mobile']) ?>" placeholder="auto or 20px"></label>
        </div></details>
        <div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?= e(admin_url('icons.php')) ?>">Cancel</a><button class="admin-button" type="submit">Save Icon</button></div>
    </form>
</section>
<?php else: ?>
<section class="admin-panel">
    <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Icon Manager</span><h2>Icons</h2><p>Upload and manage reusable icons used across frontend sections, cards, buttons, categories, social links, and branch actions.</p></div><a class="admin-button" href="<?= e(admin_url('icons.php?action=add')) ?>">Add Icon</a></div>
    <div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Preview</th><th>Name</th><th>Key</th><th>Type</th><th>Sizes</th><th>Status</th><th>Updated</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
    <?php if (!$records): ?><tr><td class="admin-empty-state" colspan="8">No icons found.</td></tr><?php else: foreach ($records as $record): ?><tr>
        <td><?php if ($record['icon_file']): ?><img class="admin-table-thumb" src="<?= e(url($record['icon_file'])) ?>" alt=""><?php else: ?><span class="admin-table-placeholder">No file</span><?php endif; ?></td>
        <td><strong><?= e($record['name']) ?></strong><?php if ($record['alt_text_en']): ?><small><?= e($record['alt_text_en']) ?></small><?php endif; ?></td>
        <td><span class="admin-code-label"><?= e($record['icon_key']) ?></span></td>
        <td><?= e(ucwords(str_replace('_',' ', $record['icon_type']))) ?></td>
        <td><small>D: <?= e($record['width_desktop'] ?: 'default') ?></small><small>T: <?= e($record['width_tablet'] ?: 'default') ?></small><small>M: <?= e($record['width_mobile'] ?: 'default') ?></small></td>
        <td><?= statusBadge($record['status']) ?></td>
        <td><?= e(date('d M Y', strtotime($record['updated_at']))) ?></td>
        <td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url('icons.php?action=edit&id=' . (int) $record['id'])) ?>">Edit</a><form method="post" action="<?= e(admin_url('icons.php')) ?>" data-confirm="Delete this icon permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td>
    </tr><?php endforeach; endif; ?></tbody></table></div>
</section>
<?php endif; ?>
</main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
