<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Branches';
$emptyRecord = ['id'=>null,'name_en'=>'','name_ar'=>'','mall_area_en'=>'','mall_area_ar'=>'','address_en'=>'','address_ar'=>'','phone'=>'','opening_hours_en'=>'','opening_hours_ar'=>'','google_maps_link'=>'','order_link'=>'','image'=>null,'sort_order'=>0,'status'=>'active'];
$formData = $emptyRecord;
$error = admin_flash('error');
$success = admin_flash('success');
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add','edit'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');

    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        try {
            if (!$id) throw new RuntimeException('The selected branch is invalid.');
            $find = database()->prepare('SELECT image FROM branches WHERE id = :id LIMIT 1');
            $find->execute(['id'=>$id]);
            $record = $find->fetch();
            if (!$record) throw new RuntimeException('The selected branch could not be found.');
            $delete = database()->prepare('DELETE FROM branches WHERE id = :id');
            $delete->execute(['id'=>$id]);
            delete_uploaded_image($record['image']);
            admin_flash('success', 'Branch deleted successfully.');
            redirect('admin/branches.php');
        } catch (PDOException $exception) {
            error_log('Branch delete failed: '.$exception->getMessage());
            $error = 'The branch could not be deleted.';
        } catch (RuntimeException $exception) { $error = $exception->getMessage(); }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $formData = [
            'id'=>$id,
            'name_en'=>trim((string)($_POST['name_en']??'')), 'name_ar'=>trim((string)($_POST['name_ar']??'')),
            'mall_area_en'=>trim((string)($_POST['mall_area_en']??'')), 'mall_area_ar'=>trim((string)($_POST['mall_area_ar']??'')),
            'address_en'=>trim((string)($_POST['address_en']??'')), 'address_ar'=>trim((string)($_POST['address_ar']??'')),
            'phone'=>trim((string)($_POST['phone']??'')),
            'opening_hours_en'=>trim((string)($_POST['opening_hours_en']??'')), 'opening_hours_ar'=>trim((string)($_POST['opening_hours_ar']??'')),
            'google_maps_link'=>trim((string)($_POST['google_maps_link']??'')), 'order_link'=>trim((string)($_POST['order_link']??'')),
            'image'=>null, 'sort_order'=>max(0,(int)($_POST['sort_order']??0)), 'status'=>(string)($_POST['status']??'active'),
        ];

        if ($formData['name_en']==='') $error = 'Branch Name EN is required.';
        elseif ($formData['google_maps_link']!=='' && !is_safe_http_url($formData['google_maps_link'])) $error = 'Please enter a valid HTTP or HTTPS Google Maps link.';
        elseif ($formData['order_link']!=='' && !is_safe_http_url($formData['order_link'])) $error = 'Please enter a valid HTTP or HTTPS order link.';
        elseif ($formData['sort_order']>9999) $error = 'Sort order must be between 0 and 9999.';
        elseif (!in_array($formData['status'],['active','inactive'],true)) $error = 'Please select a valid status.';
        else {
            $newImage = null;
            try {
                $currentImage = null;
                if ($id) {
                    $find = database()->prepare('SELECT image FROM branches WHERE id = :id LIMIT 1');
                    $find->execute(['id'=>$id]);
                    $currentImage = $find->fetchColumn();
                    if ($currentImage===false) throw new RuntimeException('The selected branch could not be found.');
                    $currentImage = $currentImage ?: null;
                    $formData['image'] = $currentImage;
                }
                $newImage = upload_image($_FILES['image']??[], 'branches');
                $savedImage = $newImage ?: $currentImage;
                if (!empty($_POST['remove_image']) && !$newImage) $savedImage = null;

                $parameters = $formData;
                unset($parameters['id']);
                $parameters['image'] = $savedImage;
                foreach (['name_ar','mall_area_en','mall_area_ar','address_en','address_ar','phone','opening_hours_en','opening_hours_ar','google_maps_link','order_link'] as $field) $parameters[$field] = $parameters[$field] ?: null;

                if ($id) {
                    $statement = database()->prepare('UPDATE branches SET name_en=:name_en,name_ar=:name_ar,mall_area_en=:mall_area_en,mall_area_ar=:mall_area_ar,address_en=:address_en,address_ar=:address_ar,phone=:phone,opening_hours_en=:opening_hours_en,opening_hours_ar=:opening_hours_ar,google_maps_link=:google_maps_link,order_link=:order_link,image=:image,sort_order=:sort_order,status=:status WHERE id=:id');
                    $parameters['id']=$id;
                } else {
                    $statement = database()->prepare('INSERT INTO branches (name_en,name_ar,mall_area_en,mall_area_ar,address_en,address_ar,phone,opening_hours_en,opening_hours_ar,google_maps_link,order_link,image,sort_order,status) VALUES (:name_en,:name_ar,:mall_area_en,:mall_area_ar,:address_en,:address_ar,:phone,:opening_hours_en,:opening_hours_ar,:google_maps_link,:order_link,:image,:sort_order,:status)');
                }
                $statement->execute($parameters);
                if ($newImage && $currentImage) delete_uploaded_image($currentImage);
                elseif (!$newImage && !empty($_POST['remove_image']) && $currentImage) delete_uploaded_image($currentImage);
                admin_flash('success', $id ? 'Branch updated successfully.' : 'Branch added successfully.');
                redirect('admin/branches.php');
            } catch (PDOException $exception) {
                if ($newImage) delete_uploaded_image($newImage);
                error_log('Branch save failed: '.$exception->getMessage());
                $error = 'The branch could not be saved.';
            } catch (RuntimeException $exception) {
                if ($newImage) delete_uploaded_image($newImage);
                $error = $exception->getMessage();
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD']!=='POST' && $action==='edit') {
    $id = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
    if (!$id) redirect('admin/branches.php');
    $statement = database()->prepare('SELECT * FROM branches WHERE id=:id LIMIT 1');
    $statement->execute(['id'=>$id]);
    $formData = $statement->fetch() ?: $emptyRecord;
    if (!$formData['id']) { admin_flash('error','The selected branch could not be found.'); redirect('admin/branches.php'); }
}

try {
    $statement = database()->prepare('SELECT * FROM branches ORDER BY sort_order ASC, id ASC');
    $statement->execute();
    $records = $statement->fetchAll();
    foreach ($records as &$record) $record['order_link'] = safe_href((string) ($record['order_link'] ?? ''), '');
    unset($record);
} catch (PDOException $exception) { error_log('Branch list failed: '.$exception->getMessage()); $records=[]; $error=$error?:'Branches are temporarily unavailable.'; }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Branches | <?= e(APP_NAME) ?></title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>"></head>
<body class="admin-body"><?php require __DIR__.'/includes/sidebar.php'; ?><div class="admin-main"><?php require __DIR__.'/includes/topbar.php'; ?><main class="admin-content">
<?php if($error):?><div class="admin-alert admin-alert-error" role="alert"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="admin-alert admin-alert-success" role="status"><?=e($success)?></div><?php endif;?>
<?php if($showForm):?>
<section class="admin-panel admin-form-panel"><div class="admin-panel-heading"><div><span class="admin-kicker">Locations</span><h2><?=$formData['id']?'Edit branch':'Add branch'?></h2></div><a class="admin-button admin-button-outline" href="<?=e(admin_url('branches.php'))?>">Cancel</a></div>
<form class="admin-form" method="post" action="<?=e(admin_url('branches.php'))?>" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="form_action" value="save"><input type="hidden" name="id" value="<?=e($formData['id'])?>">
<div class="admin-language-grid"><fieldset><legend>English details</legend><label>Branch Name EN<input name="name_en" value="<?=e($formData['name_en'])?>" required></label><label>Mall / Area EN<input name="mall_area_en" value="<?=e($formData['mall_area_en'])?>"></label><label>Address EN<textarea name="address_en" rows="4"><?=e($formData['address_en'])?></textarea></label><label>Opening Hours EN<textarea name="opening_hours_en" rows="3"><?=e($formData['opening_hours_en'])?></textarea></label></fieldset><fieldset dir="rtl"><legend>التفاصيل العربية</legend><label>اسم الفرع بالعربية<input name="name_ar" value="<?=e($formData['name_ar'])?>"></label><label>المول / المنطقة بالعربية<input name="mall_area_ar" value="<?=e($formData['mall_area_ar'])?>"></label><label>العنوان بالعربية<textarea name="address_ar" rows="4"><?=e($formData['address_ar'])?></textarea></label><label>ساعات العمل بالعربية<textarea name="opening_hours_ar" rows="3"><?=e($formData['opening_hours_ar'])?></textarea></label></fieldset></div>
<div class="admin-form-grid admin-form-grid-2"><label>Phone<input type="tel" name="phone" value="<?=e($formData['phone'])?>"></label><label>Branch Image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 5 MB.</small></label><label>Google Maps Link<input type="url" name="google_maps_link" value="<?=e($formData['google_maps_link'])?>"></label><label>Order Link<input type="url" name="order_link" value="<?=e($formData['order_link'])?>"></label></div>
<?php if($formData['image']):?><div class="admin-current-image"><img src="<?=e(url($formData['image']))?>" alt="Current branch image"><label class="admin-checkbox"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div><?php endif;?>
<div class="admin-form-grid admin-form-grid-2"><label>Sort Order<input type="number" name="sort_order" value="<?=e($formData['sort_order'])?>" min="0" max="9999"></label><label>Status<select name="status"><option value="active" <?=$formData['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$formData['status']==='inactive'?'selected':''?>>Inactive</option></select></label></div>
<div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?=e(admin_url('branches.php'))?>">Cancel</a><button class="admin-button" type="submit">Save Branch</button></div></form></section>
<?php else:?>
<section class="admin-panel"><div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Locations</span><h2>Branches</h2><p>Manage branch details, hours, maps, and ordering links.</p></div><a class="admin-button" href="<?=e(admin_url('branches.php?action=add'))?>">Add Branch</a></div><div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Image</th><th>Branch</th><th>Area</th><th>Phone</th><th>Hours</th><th>Order</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
<?php if(!$records):?><tr><td class="admin-empty-state" colspan="8">No branches found.</td></tr><?php else:foreach($records as $record):?><tr><td><?php if($record['image']):?><img class="admin-table-thumb" src="<?=e(url($record['image']))?>" alt=""><?php else:?><span class="admin-table-placeholder">No image</span><?php endif;?></td><td><strong><?=e($record['name_en'])?></strong><?php if($record['name_ar']):?><small dir="rtl"><?=e($record['name_ar'])?></small><?php endif;?></td><td><?=e($record['mall_area_en']?:'—')?></td><td><?=e($record['phone']?:'—')?></td><td><?=e($record['opening_hours_en']?:'—')?></td><td><?php if($record['order_link']):?><a class="admin-row-action" href="<?=e($record['order_link'])?>" target="_blank" rel="noopener">Open</a><?php else:?>—<?php endif;?></td><td><?=statusBadge($record['status'])?></td><td><div class="admin-row-actions"><a class="admin-row-action" href="<?=e(admin_url('branches.php?action=edit&id='.(int)$record['id']))?>">Edit</a><form method="post" action="<?=e(admin_url('branches.php'))?>" data-confirm="Delete this branch permanently?"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?=(int)$record['id']?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<?php endif;?></main></div><script src="<?=e(admin_url('assets/js/admin.js'))?>" defer></script></body></html>
