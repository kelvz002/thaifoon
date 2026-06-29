<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Noodle Bar Options';
$optionTypes = [
    'noodle' => 'Noodles',
    'protein' => 'Proteins',
    'sauce' => 'Sauces',
    'soup' => 'Soups',
    'spice' => 'Spice Levels',
];
$emptyOption = [
    'id' => null,
    'option_type' => 'noodle',
    'name_en' => '',
    'name_ar' => '',
    'description_en' => '',
    'description_ar' => '',
    'image' => null,
    'price_adjustment' => '0.000',
    'sort_order' => 0,
    'status' => 'active',
];
$formData = $emptyOption;
$error = admin_flash('error');
$success = admin_flash('success');
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add', 'edit'], true);
$filterType = (string) ($_GET['option_type'] ?? '');

if ($filterType !== '' && !isset($optionTypes[$filterType])) {
    $filterType = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');

    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            $error = 'The selected option is invalid.';
        } else {
            try {
                $statement = database()->prepare('SELECT image FROM noodle_options WHERE id = :id LIMIT 1');
                $statement->execute(['id' => $id]);
                $option = $statement->fetch();

                if (!$option) {
                    throw new RuntimeException('The selected option could not be found.');
                }

                $delete = database()->prepare('DELETE FROM noodle_options WHERE id = :id');
                $delete->execute(['id' => $id]);
                delete_uploaded_image($option['image']);
                admin_flash('success', 'Noodle Bar option deleted successfully.');
                redirect('admin/noodle-options.php');
            } catch (PDOException $exception) {
                error_log('Noodle option delete failed: ' . $exception->getMessage());
                $error = 'The option could not be deleted.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $priceAdjustment = filter_var($_POST['price_adjustment'] ?? '0', FILTER_VALIDATE_FLOAT);
        $formData = [
            'id' => $id,
            'option_type' => (string) ($_POST['option_type'] ?? ''),
            'name_en' => trim((string) ($_POST['name_en'] ?? '')),
            'name_ar' => trim((string) ($_POST['name_ar'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'description_ar' => trim((string) ($_POST['description_ar'] ?? '')),
            'image' => null,
            'price_adjustment' => $priceAdjustment === false ? (string) ($_POST['price_adjustment'] ?? '') : number_format((float) $priceAdjustment, 3, '.', ''),
            'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];

        if (!isset($optionTypes[$formData['option_type']])) {
            $error = 'Please select a valid option type.';
        } elseif ($formData['name_en'] === '') {
            $error = 'Name EN is required.';
        } elseif ($priceAdjustment === false || $priceAdjustment < -99999 || $priceAdjustment > 99999) {
            $error = 'Price adjustment must be a valid amount between -99,999 and 99,999.';
        } elseif ($formData['sort_order'] > 9999) {
            $error = 'Sort order must be between 0 and 9999.';
        } elseif (!in_array($formData['status'], ['active', 'inactive'], true)) {
            $error = 'Please select a valid status.';
        } else {
            $newImage = null;

            try {
                $currentImage = null;

                if ($id) {
                    $currentRecord = database()->prepare('SELECT image FROM noodle_options WHERE id = :id LIMIT 1');
                    $currentRecord->execute(['id' => $id]);
                    $currentImage = $currentRecord->fetchColumn();

                    if ($currentImage === false) {
                        throw new RuntimeException('The selected option could not be found.');
                    }

                    $currentImage = $currentImage ?: null;
                    $formData['image'] = $currentImage;
                }

                $newImage = upload_image($_FILES['image'] ?? [], 'menu');
                $savedImage = $newImage ?: $currentImage;

                if (!empty($_POST['remove_image']) && !$newImage) {
                    $savedImage = null;
                }

                if ($id) {
                    $statement = database()->prepare(
                        'UPDATE noodle_options SET
                            option_type = :option_type, name_en = :name_en, name_ar = :name_ar,
                            description_en = :description_en, description_ar = :description_ar,
                            image = :image, price_adjustment = :price_adjustment,
                            sort_order = :sort_order, status = :status
                         WHERE id = :id'
                    );
                } else {
                    $statement = database()->prepare(
                        'INSERT INTO noodle_options (
                            option_type, name_en, name_ar, description_en, description_ar,
                            image, price_adjustment, sort_order, status
                         ) VALUES (
                            :option_type, :name_en, :name_ar, :description_en, :description_ar,
                            :image, :price_adjustment, :sort_order, :status
                         )'
                    );
                }

                $parameters = [
                    'option_type' => $formData['option_type'],
                    'name_en' => $formData['name_en'],
                    'name_ar' => $formData['name_ar'] ?: null,
                    'description_en' => $formData['description_en'] ?: null,
                    'description_ar' => $formData['description_ar'] ?: null,
                    'image' => $savedImage,
                    'price_adjustment' => number_format((float) $priceAdjustment, 3, '.', ''),
                    'sort_order' => $formData['sort_order'],
                    'status' => $formData['status'],
                ];

                if ($id) {
                    $parameters['id'] = $id;
                }

                $statement->execute($parameters);

                if ($newImage && $currentImage && $currentImage !== $newImage) {
                    delete_uploaded_image($currentImage);
                } elseif (!$newImage && !empty($_POST['remove_image']) && $currentImage) {
                    delete_uploaded_image($currentImage);
                }

                admin_flash('success', $id ? 'Noodle Bar option updated successfully.' : 'Noodle Bar option added successfully.');
                redirect('admin/noodle-options.php?option_type=' . urlencode($formData['option_type']));
            } catch (PDOException $exception) {
                if ($newImage) {
                    delete_uploaded_image($newImage);
                }

                error_log('Noodle option save failed: ' . $exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'An option with that English name already exists in this type.'
                    : 'The Noodle Bar option could not be saved.';
            } catch (RuntimeException $exception) {
                if ($newImage) {
                    delete_uploaded_image($newImage);
                }

                $error = $exception->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $action === 'edit') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

    if (!$id) {
        redirect('admin/noodle-options.php');
    }

    $statement = database()->prepare('SELECT * FROM noodle_options WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $option = $statement->fetch();

    if (!$option) {
        admin_flash('error', 'The selected option could not be found.');
        redirect('admin/noodle-options.php');
    }

    $formData = $option;
}

try {
    if ($filterType !== '') {
        $statement = database()->prepare(
            'SELECT * FROM noodle_options WHERE option_type = :option_type ORDER BY sort_order ASC, id ASC'
        );
        $statement->execute(['option_type' => $filterType]);
    } else {
        $statement = database()->prepare(
            "SELECT * FROM noodle_options
             ORDER BY FIELD(option_type, 'noodle', 'protein', 'sauce', 'soup', 'spice'), sort_order ASC, id ASC"
        );
        $statement->execute();
    }

    $options = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Noodle option list failed: ' . $exception->getMessage());
    $options = [];
    $error = $error ?: 'Noodle Bar options are temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Noodle Bar Options | <?= e(APP_NAME) ?></title>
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
                <div class="admin-panel-heading"><div><span class="admin-kicker">Noodle Bar builder</span><h2><?= $formData['id'] ? 'Edit option' : 'Add option' ?></h2></div><a class="admin-button admin-button-outline" href="<?= e(admin_url('noodle-options.php')) ?>">Cancel</a></div>
                <form class="admin-form" method="post" action="<?= e(admin_url('noodle-options.php')) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save">
                    <input type="hidden" name="id" value="<?= e($formData['id']) ?>">

                    <div class="admin-form-grid admin-form-grid-2">
                        <label>Option Type<select name="option_type" required><?php foreach ($optionTypes as $key => $label): ?><option value="<?= e($key) ?>" <?= $formData['option_type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                        <label>Image or Icon<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 5 MB.</small></label>
                    </div>

                    <div class="admin-language-grid">
                        <fieldset><legend>English content</legend><label>Name EN<input type="text" name="name_en" value="<?= e($formData['name_en']) ?>" required></label><label>Description EN<textarea name="description_en" rows="5"><?= e($formData['description_en']) ?></textarea></label></fieldset>
                        <fieldset dir="rtl"><legend>المحتوى العربي</legend><label>الاسم بالعربية<input type="text" name="name_ar" value="<?= e($formData['name_ar']) ?>"></label><label>الوصف بالعربية<textarea name="description_ar" rows="5"><?= e($formData['description_ar']) ?></textarea></label></fieldset>
                    </div>

                    <?php if ($formData['image']): ?><div class="admin-current-image"><img src="<?= e(url($formData['image'])) ?>" alt="Current option image"><label class="admin-checkbox"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div><?php endif; ?>

                    <div class="admin-form-grid admin-form-grid-3">
                        <label>Price Adjustment<input type="number" name="price_adjustment" value="<?= e($formData['price_adjustment']) ?>" min="-99999" max="99999" step="0.001"><small>Use 0 when there is no additional charge.</small></label>
                        <label>Sort Order<input type="number" name="sort_order" value="<?= e($formData['sort_order']) ?>" min="0" max="9999"></label>
                        <label>Status<select name="status"><option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
                    </div>

                    <div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?= e(admin_url('noodle-options.php')) ?>">Cancel</a><button class="admin-button" type="submit">Save Option</button></div>
                </form>
            </section>
        <?php else: ?>
            <section class="admin-panel">
                <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Noodle Bar builder</span><h2>Options</h2><p>Manage the ingredients and choices shown in the frontend bowl builder.</p></div><a class="admin-button" href="<?= e(admin_url('noodle-options.php?action=add')) ?>">Add Option</a></div>

                <form class="admin-filter-bar" method="get" action="<?= e(admin_url('noodle-options.php')) ?>"><label for="type-filter">Filter by type</label><select id="type-filter" name="option_type"><option value="">All option types</option><?php foreach ($optionTypes as $key => $label): ?><option value="<?= e($key) ?>" <?= $filterType === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="admin-button admin-button-outline" type="submit">Filter</button><?php if ($filterType): ?><a class="admin-text-link" href="<?= e(admin_url('noodle-options.php')) ?>">Clear</a><?php endif; ?></form>

                <div class="admin-table-wrap">
                    <table class="admin-table admin-content-table">
                        <thead><tr><th>Image</th><th>Type</th><th>Name</th><th>Description</th><th>Adjustment</th><th>Order</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead>
                        <tbody>
                        <?php if ($options === []): ?><tr><td class="admin-empty-state" colspan="8">No Noodle Bar options found.</td></tr><?php else: ?>
                            <?php foreach ($options as $option): ?><tr>
                                <td><?php if ($option['image']): ?><img class="admin-table-thumb" src="<?= e(url($option['image'])) ?>" alt=""><?php else: ?><span class="admin-table-placeholder">No image</span><?php endif; ?></td>
                                <td><span class="admin-type-label"><?= e($optionTypes[$option['option_type']] ?? $option['option_type']) ?></span></td>
                                <td><strong><?= e($option['name_en']) ?></strong><?php if ($option['name_ar']): ?><small dir="rtl"><?= e($option['name_ar']) ?></small><?php endif; ?></td>
                                <td><?= e($option['description_en'] ?: '—') ?></td>
                                <td><strong><?= (float) $option['price_adjustment'] > 0 ? '+' : '' ?><?= e(number_format((float) $option['price_adjustment'], 3)) ?></strong></td>
                                <td><?= number_format((int) $option['sort_order']) ?></td>
                                <td><?= statusBadge($option['status']) ?></td>
                                <td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url('noodle-options.php?action=edit&id=' . (int) $option['id'])) ?>">Edit</a><form method="post" action="<?= e(admin_url('noodle-options.php')) ?>" data-confirm="Delete this Noodle Bar option permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $option['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td>
                            </tr><?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        <?php endif; ?>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
