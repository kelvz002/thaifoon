<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Offers';
$emptyRecord = ['id'=>null,'title_en'=>'','title_ar'=>'','description_en'=>'','description_ar'=>'','price'=>'','original_price'=>'','badge'=>'','valid_from'=>'','valid_to'=>'','image'=>null,'order_link'=>'','sort_order'=>0,'status'=>'active'];
$formData=$emptyRecord; $error=admin_flash('error'); $success=admin_flash('success');
$action=(string)($_GET['action']??'list'); $showForm=in_array($action,['add','edit'],true);

if($_SERVER['REQUEST_METHOD']==='POST'){
    $formAction=(string)($_POST['form_action']??'');
    if(!admin_csrf_is_valid($_POST['csrf_token']??null)) $error='Your session expired. Please try again.';
    elseif($formAction==='delete'){
        $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT);
        try{
            if(!$id) throw new RuntimeException('The selected offer is invalid.');
            $find=database()->prepare('SELECT image FROM offers WHERE id=:id LIMIT 1'); $find->execute(['id'=>$id]); $record=$find->fetch();
            if(!$record) throw new RuntimeException('The selected offer could not be found.');
            $delete=database()->prepare('DELETE FROM offers WHERE id=:id'); $delete->execute(['id'=>$id]); delete_uploaded_image($record['image']);
            admin_flash('success','Offer deleted successfully.'); redirect('admin/offers.php');
        }catch(PDOException $exception){error_log('Offer delete failed: '.$exception->getMessage());$error='The offer could not be deleted.';}catch(RuntimeException $exception){$error=$exception->getMessage();}
    }elseif($formAction==='save'){
        $showForm=true; $id=filter_var($_POST['id']??null,FILTER_VALIDATE_INT)?:null;
        $priceRaw=trim((string)($_POST['price']??'')); $originalRaw=trim((string)($_POST['original_price']??''));
        $price=$priceRaw===''?null:filter_var($priceRaw,FILTER_VALIDATE_FLOAT); $originalPrice=$originalRaw===''?null:filter_var($originalRaw,FILTER_VALIDATE_FLOAT);
        $formData=['id'=>$id,'title_en'=>trim((string)($_POST['title_en']??'')),'title_ar'=>trim((string)($_POST['title_ar']??'')),'description_en'=>trim((string)($_POST['description_en']??'')),'description_ar'=>trim((string)($_POST['description_ar']??'')),'price'=>$priceRaw,'original_price'=>$originalRaw,'badge'=>trim((string)($_POST['badge']??'')),'valid_from'=>trim((string)($_POST['valid_from']??'')),'valid_to'=>trim((string)($_POST['valid_to']??'')),'image'=>null,'order_link'=>trim((string)($_POST['order_link']??'')),'sort_order'=>max(0,(int)($_POST['sort_order']??0)),'status'=>(string)($_POST['status']??'active')];
        if($formData['title_en']==='')$error='Title EN is required.';
        elseif($price===false||($price!==null&&($price<0||$price>9999999)))$error='Please enter a valid price.';
        elseif($originalPrice===false||($originalPrice!==null&&($originalPrice<0||$originalPrice>9999999)))$error='Please enter a valid original price.';
        elseif($formData['valid_from']!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$formData['valid_from']))$error='Please enter a valid start date.';
        elseif($formData['valid_to']!==''&&!preg_match('/^\d{4}-\d{2}-\d{2}$/',$formData['valid_to']))$error='Please enter a valid end date.';
        elseif($formData['valid_from']&&$formData['valid_to']&&$formData['valid_to']<$formData['valid_from'])$error='Valid To must be on or after Valid From.';
        elseif($formData['order_link']!==''&&!is_safe_http_url($formData['order_link']))$error='Please enter a valid HTTP or HTTPS order link.';
        elseif($formData['sort_order']>9999)$error='Sort order must be between 0 and 9999.';
        elseif(!in_array($formData['status'],['active','inactive'],true))$error='Please select a valid status.';
        else{
            $newImage=null;
            try{
                $currentImage=null;
                if($id){$find=database()->prepare('SELECT image FROM offers WHERE id=:id LIMIT 1');$find->execute(['id'=>$id]);$currentImage=$find->fetchColumn();if($currentImage===false)throw new RuntimeException('The selected offer could not be found.');$currentImage=$currentImage?:null;$formData['image']=$currentImage;}
                $newImage=upload_image($_FILES['image']??[],'offers');$savedImage=$newImage?:$currentImage;if(!empty($_POST['remove_image'])&&!$newImage)$savedImage=null;
                $parameters=['title_en'=>$formData['title_en'],'title_ar'=>$formData['title_ar']?:null,'description_en'=>$formData['description_en']?:null,'description_ar'=>$formData['description_ar']?:null,'price'=>$price===null?null:number_format((float)$price,3,'.',''),'original_price'=>$originalPrice===null?null:number_format((float)$originalPrice,3,'.',''),'badge'=>$formData['badge']?:null,'valid_from'=>$formData['valid_from']?:null,'valid_to'=>$formData['valid_to']?:null,'image'=>$savedImage,'order_link'=>$formData['order_link']?:null,'sort_order'=>$formData['sort_order'],'status'=>$formData['status']];
                if($id){$statement=database()->prepare('UPDATE offers SET title_en=:title_en,title_ar=:title_ar,description_en=:description_en,description_ar=:description_ar,price=:price,original_price=:original_price,badge=:badge,valid_from=:valid_from,valid_to=:valid_to,image=:image,order_link=:order_link,sort_order=:sort_order,status=:status WHERE id=:id');$parameters['id']=$id;}
                else{$statement=database()->prepare('INSERT INTO offers (title_en,title_ar,description_en,description_ar,price,original_price,badge,valid_from,valid_to,image,order_link,sort_order,status) VALUES (:title_en,:title_ar,:description_en,:description_ar,:price,:original_price,:badge,:valid_from,:valid_to,:image,:order_link,:sort_order,:status)');}
                $statement->execute($parameters);
                if($newImage&&$currentImage)delete_uploaded_image($currentImage);elseif(!$newImage&&!empty($_POST['remove_image'])&&$currentImage)delete_uploaded_image($currentImage);
                admin_flash('success',$id?'Offer updated successfully.':'Offer added successfully.');redirect('admin/offers.php');
            }catch(PDOException $exception){if($newImage)delete_uploaded_image($newImage);error_log('Offer save failed: '.$exception->getMessage());$error='The offer could not be saved.';}catch(RuntimeException $exception){if($newImage)delete_uploaded_image($newImage);$error=$exception->getMessage();}
        }
    }
}

if($_SERVER['REQUEST_METHOD']!=='POST'&&$action==='edit'){$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);if(!$id)redirect('admin/offers.php');$statement=database()->prepare('SELECT * FROM offers WHERE id=:id LIMIT 1');$statement->execute(['id'=>$id]);$formData=$statement->fetch()?:$emptyRecord;if(!$formData['id']){admin_flash('error','The selected offer could not be found.');redirect('admin/offers.php');}}
try{$statement=database()->prepare('SELECT * FROM offers ORDER BY sort_order ASC,id ASC');$statement->execute();$records=$statement->fetchAll();}catch(PDOException $exception){error_log('Offer list failed: '.$exception->getMessage());$records=[];$error=$error?:'Offers are temporarily unavailable.';}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Offers | <?=e(APP_NAME)?></title><link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=e(admin_url('assets/css/admin.css'))?>"></head>
<body class="admin-body"><?php require __DIR__.'/includes/sidebar.php';?><div class="admin-main"><?php require __DIR__.'/includes/topbar.php';?><main class="admin-content">
<?php if($error):?><div class="admin-alert admin-alert-error" role="alert"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="admin-alert admin-alert-success" role="status"><?=e($success)?></div><?php endif;?>
<?php if($showForm):?><section class="admin-panel admin-form-panel"><div class="admin-panel-heading"><div><span class="admin-kicker">Promotions</span><h2><?=$formData['id']?'Edit offer':'Add offer'?></h2></div><a class="admin-button admin-button-outline" href="<?=e(admin_url('offers.php'))?>">Cancel</a></div>
<form class="admin-form" method="post" action="<?=e(admin_url('offers.php'))?>" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="form_action" value="save"><input type="hidden" name="id" value="<?=e($formData['id'])?>">
<div class="admin-language-grid"><fieldset><legend>English content</legend><label>Title EN<input name="title_en" value="<?=e($formData['title_en'])?>" required></label><label>Description EN<textarea name="description_en" rows="6"><?=e($formData['description_en'])?></textarea></label></fieldset><fieldset dir="rtl"><legend>المحتوى العربي</legend><label>العنوان بالعربية<input name="title_ar" value="<?=e($formData['title_ar'])?>"></label><label>الوصف بالعربية<textarea name="description_ar" rows="6"><?=e($formData['description_ar'])?></textarea></label></fieldset></div>
<div class="admin-form-grid admin-form-grid-3"><label>Price<input type="number" name="price" value="<?=e($formData['price'])?>" min="0" step="0.001"></label><label>Original Price<input type="number" name="original_price" value="<?=e($formData['original_price'])?>" min="0" step="0.001"></label><label>Badge<input name="badge" value="<?=e($formData['badge'])?>" placeholder="Best Value"></label><label>Valid From<input type="date" name="valid_from" value="<?=e($formData['valid_from'])?>"></label><label>Valid To<input type="date" name="valid_to" value="<?=e($formData['valid_to'])?>"></label><label>Offer Image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 5 MB.</small></label></div>
<div class="admin-form-grid admin-form-grid-2"><label>Order Link<input type="url" name="order_link" value="<?=e($formData['order_link'])?>"></label><label>Sort Order<input type="number" name="sort_order" value="<?=e($formData['sort_order'])?>" min="0" max="9999"></label></div>
<?php if($formData['image']):?><div class="admin-current-image"><img src="<?=e(url($formData['image']))?>" alt="Current offer image"><label class="admin-checkbox"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div><?php endif;?><label>Status<select name="status"><option value="active" <?=$formData['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$formData['status']==='inactive'?'selected':''?>>Inactive</option></select></label><div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?=e(admin_url('offers.php'))?>">Cancel</a><button class="admin-button" type="submit">Save Offer</button></div></form></section>
<?php else:?><section class="admin-panel"><div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Promotions</span><h2>Offers</h2><p>Manage promotional pricing, validity dates, badges, and ordering links.</p></div><a class="admin-button" href="<?=e(admin_url('offers.php?action=add'))?>">Add Offer</a></div><div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Image</th><th>Offer</th><th>Price</th><th>Original</th><th>Badge</th><th>Validity</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
<?php if(!$records):?><tr><td class="admin-empty-state" colspan="8">No offers found.</td></tr><?php else:foreach($records as $record):?><tr><td><?php if($record['image']):?><img class="admin-table-thumb" src="<?=e(url($record['image']))?>" alt=""><?php else:?><span class="admin-table-placeholder">No image</span><?php endif;?></td><td><strong><?=e($record['title_en'])?></strong><?php if($record['title_ar']):?><small dir="rtl"><?=e($record['title_ar'])?></small><?php endif;?></td><td><?= $record['price']!==null?'QAR '.e(number_format((float)$record['price'],2)):'—'?></td><td><?= $record['original_price']!==null?'QAR '.e(number_format((float)$record['original_price'],2)):'—'?></td><td><?=e($record['badge']?:'—')?></td><td><small><?=e($record['valid_from']?:'Open')?> → <?=e($record['valid_to']?:'Open')?></small></td><td><?=statusBadge($record['status'])?></td><td><div class="admin-row-actions"><a class="admin-row-action" href="<?=e(admin_url('offers.php?action=edit&id='.(int)$record['id']))?>">Edit</a><form method="post" action="<?=e(admin_url('offers.php'))?>" data-confirm="Delete this offer permanently?"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?=(int)$record['id']?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach;endif;?></tbody></table></div></section><?php endif;?></main></div><script src="<?=e(admin_url('assets/js/admin.js'))?>" defer></script></body></html>
