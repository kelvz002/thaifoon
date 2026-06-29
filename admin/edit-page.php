<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/page-content-manager.php';

$definitions = pageContentDefinitions();
$pageKey = trim((string) ($_GET['page'] ?? $_POST['page_key'] ?? ''));
if (!isset($definitions[$pageKey])) {
    admin_flash('error', 'The selected page is invalid.');
    redirect('admin/page-content.php');
}

$definition = $definitions[$pageKey];
$requiredSectionKeys = pageContentRequiredSectionKeys($pageKey);
$isStrictSectionPage = pageContentStrictSectionPage($pageKey);
$adminPageTitle = 'Edit ' . $definition['title'] . ' Page';
$error = admin_flash('error');
$success = admin_flash('success');
$newUploads = [];
$oldUploads = [];
$contactFaqs = [];
$faqEdit = null;
$aboutFeatureItems = [];
$aboutFeatureEdit = null;
$aboutFeatureSections = [
    'food_philosophy' => 'Why Choose / Food Philosophy Cards',
    'noodle_bar' => 'Noodle Bar Step Cards',
    'hospitality' => 'Promise / Hospitality Items',
    'inside_thaifoon' => 'Inside ThaiFoon Gallery Items',
    'stats' => 'Stats Counters',
];
$iconOptions = [];

function ensureFaqsTable(): void
{
    database()->exec(
        "CREATE TABLE IF NOT EXISTS faqs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            page_key VARCHAR(100) NOT NULL,
            question_en VARCHAR(255) NOT NULL,
            question_ar VARCHAR(255) NULL,
            answer_en TEXT NOT NULL,
            answer_ar TEXT NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_faqs_page_display (page_key, status, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}

try {
    preparePageContentManager();
    syncPageContentDefinitionSections($pageKey);
    if ($pageKey === 'contact') ensureFaqsTable();
} catch (Throwable $exception) {
    error_log('Edit Page preparation failed: ' . $exception->getMessage());
    $error = $error ?: 'The page editor could not be prepared.';
}

$fileFromGroup = static function (string $group, int $id): array {
    $files = $_FILES[$group] ?? [];
    if (!is_array($files) || !isset($files['name'][$id])) return [];
    return [
        'name'=>$files['name'][$id] ?? '', 'type'=>$files['type'][$id] ?? '',
        'tmp_name'=>$files['tmp_name'][$id] ?? '', 'error'=>$files['error'][$id] ?? UPLOAD_ERR_NO_FILE,
        'size'=>$files['size'][$id] ?? 0,
    ];
};

$textFields = ['admin_label','section_key','title_en','title_ar','subtitle_en','subtitle_ar','body_en','body_ar','button_text_en','button_text_ar','button_link','image_alt_en','image_alt_ar'];

$saveSection = static function (int $id, array $submitted) use ($pageKey, $requiredSectionKeys, $isStrictSectionPage, $fileFromGroup, $textFields, &$newUploads, &$oldUploads): void {
    $find = database()->prepare('SELECT * FROM page_sections WHERE id = :id AND page_key = :page_key LIMIT 1');
    $find->execute(['id'=>$id,'page_key'=>$pageKey]);
    $current = $find->fetch();
    if (!$current) throw new RuntimeException('A section could not be found. Refresh and try again.');

    $values = [];
    foreach ($textFields as $field) $values[$field] = trim((string) ($submitted[$field] ?? ''));
    if ($values['admin_label'] === '') $values['admin_label'] = pageContentAdminLabel($values['section_key'] ?: (string) $current['section_key']);
    if (!preg_match('/^[a-z0-9_]+$/', $values['section_key'])) throw new RuntimeException('Section keys may contain lowercase letters, numbers, and underscores only.');
    if ($isStrictSectionPage) {
        $currentSectionKey = (string) ($current['section_key'] ?? '');
        if (!in_array($currentSectionKey, $requiredSectionKeys, true)) throw new RuntimeException('This section is not used by the frontend and cannot be edited here.');
        $values['section_key'] = $currentSectionKey;
    }
    if (!is_safe_link($values['button_link'])) throw new RuntimeException('The button link in ' . $values['admin_label'] . ' is invalid.');

    $status = (string) ($submitted['status'] ?? 'active');
    if (!in_array($status, ['active','inactive'], true)) throw new RuntimeException('The section status is invalid.');

    $desktopCurrent = trim((string) ($current['desktop_image'] ?: $current['image']));
    $mobileCurrent = trim((string) ($current['mobile_image'] ?: ($current['image_mobile'] ?? '')));
    $backgroundCurrent = trim((string) ($current['background_image'] ?? ''));
    $mobileBackgroundCurrent = trim((string) ($current['mobile_background_image'] ?? ''));
    $desktopNew = upload_image($fileFromGroup('desktop_images', $id), 'page-sections');
    $mobileNew = upload_image($fileFromGroup('mobile_images', $id), 'page-sections');
    $backgroundNew = upload_image($fileFromGroup('background_images', $id), 'page-sections');
    $mobileBackgroundNew = upload_image($fileFromGroup('mobile_background_images', $id), 'page-sections');
    $desktop = $desktopNew ?: ($desktopCurrent ?: null);
    $mobile = $mobileNew ?: ($mobileCurrent ?: null);
    $background = $backgroundNew ?: ($backgroundCurrent ?: null);
    $mobileBackground = $mobileBackgroundNew ?: ($mobileBackgroundCurrent ?: null);
    if ($desktopNew) { $newUploads[]=$desktopNew; if ($desktopCurrent) $oldUploads[]=$desktopCurrent; }
    elseif (!empty($_POST['remove_desktop'][$id])) { $desktop=null; if ($desktopCurrent) $oldUploads[]=$desktopCurrent; }
    if ($mobileNew) { $newUploads[]=$mobileNew; if ($mobileCurrent) $oldUploads[]=$mobileCurrent; }
    elseif (!empty($_POST['remove_mobile'][$id])) { $mobile=null; if ($mobileCurrent) $oldUploads[]=$mobileCurrent; }
    if ($backgroundNew) { $newUploads[]=$backgroundNew; if ($backgroundCurrent) $oldUploads[]=$backgroundCurrent; }
    elseif (!empty($_POST['remove_background'][$id])) { $background=null; if ($backgroundCurrent) $oldUploads[]=$backgroundCurrent; }
    if ($mobileBackgroundNew) { $newUploads[]=$mobileBackgroundNew; if ($mobileBackgroundCurrent) $oldUploads[]=$mobileBackgroundCurrent; }
    elseif (!empty($_POST['remove_mobile_background'][$id])) { $mobileBackground=null; if ($mobileBackgroundCurrent) $oldUploads[]=$mobileBackgroundCurrent; }

    $sql = 'UPDATE page_sections SET admin_label=:admin_label, section_key=:section_key,
            title_en=:title_en,title_ar=:title_ar,subtitle_en=:subtitle_en,subtitle_ar=:subtitle_ar,
            body_en=:body_en,body_ar=:body_ar,button_text_en=:button_text_en,button_text_ar=:button_text_ar,
            button_link=:button_link,desktop_image=:desktop_image,mobile_image=:mobile_image,
            background_image=:background_image,mobile_background_image=:mobile_background_image,
            image=:legacy_image,image_mobile=:legacy_mobile,image_alt_en=:image_alt_en,image_alt_ar=:image_alt_ar,
            sort_order=:sort_order,status=:status WHERE id=:id AND page_key=:page_key';
    $parameters = ['id'=>$id,'page_key'=>$pageKey,'desktop_image'=>$desktop,'mobile_image'=>$mobile,'background_image'=>$background,'mobile_background_image'=>$mobileBackground,'legacy_image'=>$desktop,'legacy_mobile'=>$mobile,'sort_order'=>max(0,min(9999,(int)($submitted['sort_order']??0))),'status'=>$status];
    foreach ($textFields as $field) $parameters[$field] = $values[$field] !== '' ? $values[$field] : null;
    database()->prepare($sql)->execute($parameters);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo = database();
        if ($pageKey === 'about' && ($_POST['feature_action'] ?? '') !== '') {
            if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) throw new RuntimeException('Your session expired. Please try again.');
            $featureAction = (string) ($_POST['feature_action'] ?? '');
            $featureId = filter_var($_POST['feature_id'] ?? null, FILTER_VALIDATE_INT) ?: null;

            if ($featureAction === 'delete') {
                if (!$featureId) throw new RuntimeException('The selected feature item is invalid.');
                $deleteFeature = $pdo->prepare('DELETE FROM section_feature_items WHERE id=:id AND page_key=:page_key');
                $deleteFeature->execute(['id'=>$featureId,'page_key'=>'about']);
                admin_flash('success', 'About feature item deleted successfully.');
            } elseif ($featureAction === 'toggle') {
                if (!$featureId) throw new RuntimeException('The selected feature item is invalid.');
                $toggleFeature = $pdo->prepare("UPDATE section_feature_items SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id=:id AND page_key=:page_key");
                $toggleFeature->execute(['id'=>$featureId,'page_key'=>'about']);
                admin_flash('success', 'About feature item status updated.');
            } elseif ($featureAction === 'save') {
                $sectionKey = trim((string) ($_POST['feature_section_key'] ?? ''));
                if (!isset($aboutFeatureSections[$sectionKey])) throw new RuntimeException('Choose a valid About feature section.');

                $iconImageCurrent = '';
                if ($featureId) {
                    $findFeature = $pdo->prepare('SELECT icon_image FROM section_feature_items WHERE id=:id AND page_key=:page_key LIMIT 1');
                    $findFeature->execute(['id'=>$featureId,'page_key'=>'about']);
                    $iconImageCurrent = trim((string) ($findFeature->fetchColumn() ?: ''));
                }

                $featureUploadFile = [
                    'name'=>$_FILES['feature_icon_image']['name'] ?? '',
                    'type'=>$_FILES['feature_icon_image']['type'] ?? '',
                    'tmp_name'=>$_FILES['feature_icon_image']['tmp_name'] ?? '',
                    'error'=>$_FILES['feature_icon_image']['error'] ?? UPLOAD_ERR_NO_FILE,
                    'size'=>$_FILES['feature_icon_image']['size'] ?? 0,
                ];
                $featureIconNew = upload_image($featureUploadFile, 'icons');
                $featureIconImage = $featureIconNew ?: ($iconImageCurrent ?: null);
                if (!empty($_POST['remove_feature_icon_image'])) {
                    $featureIconImage = null;
                }

                $featureData = [
                    'page_key'=>'about',
                    'section_key'=>$sectionKey,
                    'title_en'=>trim((string)($_POST['feature_title_en']??'')),
                    'title_ar'=>trim((string)($_POST['feature_title_ar']??'')),
                    'description_en'=>trim((string)($_POST['feature_description_en']??'')),
                    'description_ar'=>trim((string)($_POST['feature_description_ar']??'')),
                    'icon_id'=>filter_var($_POST['feature_icon_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
                    'icon_image'=>$featureIconImage,
                    'icon_size_desktop'=>trim((string)($_POST['feature_icon_size_desktop']??'')),
                    'icon_size_tablet'=>trim((string)($_POST['feature_icon_size_tablet']??'')),
                    'icon_size_mobile'=>trim((string)($_POST['feature_icon_size_mobile']??'')),
                    'sort_order'=>max(0,min(9999,(int)($_POST['feature_sort_order']??0))),
                    'status'=>(string)($_POST['feature_status']??'active'),
                ];
                if ($featureData['title_en'] === '') throw new RuntimeException('Feature item title EN is required.');
                if (!in_array($featureData['status'], ['active','inactive'], true)) throw new RuntimeException('Feature item status is invalid.');

                if ($featureId) {
                    $featureData['id'] = $featureId;
                    $saveFeature = $pdo->prepare('UPDATE section_feature_items SET section_key=:section_key,title_en=:title_en,title_ar=:title_ar,description_en=:description_en,description_ar=:description_ar,icon_id=:icon_id,icon_image=:icon_image,icon_size_desktop=:icon_size_desktop,icon_size_tablet=:icon_size_tablet,icon_size_mobile=:icon_size_mobile,sort_order=:sort_order,status=:status WHERE id=:id AND page_key=:page_key');
                    $saveFeature->execute($featureData);
                    admin_flash('success', 'About feature item updated successfully.');
                } else {
                    $saveFeature = $pdo->prepare('INSERT INTO section_feature_items (page_key,section_key,title_en,title_ar,description_en,description_ar,icon_id,icon_image,icon_size_desktop,icon_size_tablet,icon_size_mobile,sort_order,status) VALUES (:page_key,:section_key,:title_en,:title_ar,:description_en,:description_ar,:icon_id,:icon_image,:icon_size_desktop,:icon_size_tablet,:icon_size_mobile,:sort_order,:status)');
                    $saveFeature->execute($featureData);
                    admin_flash('success', 'About feature item added successfully.');
                }
            }
            redirect('admin/edit-page.php?page=about#about-feature-manager');
        } elseif ($pageKey === 'contact' && ($_POST['faq_action'] ?? '') !== '') {
            if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) throw new RuntimeException('Your session expired. Please try again.');
            ensureFaqsTable();
            $faqAction = (string) ($_POST['faq_action'] ?? '');
            $faqId = filter_var($_POST['faq_id'] ?? null, FILTER_VALIDATE_INT) ?: null;
            if ($faqAction === 'delete') {
                if (!$faqId) throw new RuntimeException('The selected FAQ is invalid.');
                $deleteFaq = $pdo->prepare('DELETE FROM faqs WHERE id=:id AND page_key=:page_key');
                $deleteFaq->execute(['id'=>$faqId,'page_key'=>'contact']);
                admin_flash('success', 'FAQ deleted successfully.');
            } elseif ($faqAction === 'toggle') {
                if (!$faqId) throw new RuntimeException('The selected FAQ is invalid.');
                $toggleFaq = $pdo->prepare("UPDATE faqs SET status = CASE WHEN status = 'active' THEN 'inactive' ELSE 'active' END WHERE id=:id AND page_key=:page_key");
                $toggleFaq->execute(['id'=>$faqId,'page_key'=>'contact']);
                admin_flash('success', 'FAQ status updated.');
            } elseif ($faqAction === 'save') {
                $faqData = [
                    'question_en'=>trim((string)($_POST['question_en']??'')),
                    'question_ar'=>trim((string)($_POST['question_ar']??'')),
                    'answer_en'=>trim((string)($_POST['answer_en']??'')),
                    'answer_ar'=>trim((string)($_POST['answer_ar']??'')),
                    'sort_order'=>max(0,min(9999,(int)($_POST['faq_sort_order']??0))),
                    'status'=>(string)($_POST['faq_status']??'active'),
                ];
                if ($faqData['question_en'] === '') throw new RuntimeException('FAQ question EN is required.');
                if ($faqData['answer_en'] === '') throw new RuntimeException('FAQ answer EN is required.');
                if (!in_array($faqData['status'], ['active','inactive'], true)) throw new RuntimeException('FAQ status is invalid.');
                if ($faqId) {
                    $saveFaq = $pdo->prepare('UPDATE faqs SET question_en=:question_en,question_ar=:question_ar,answer_en=:answer_en,answer_ar=:answer_ar,sort_order=:sort_order,status=:status WHERE id=:id AND page_key=:page_key');
                    $faqData['id']=$faqId;$faqData['page_key']='contact';
                    $saveFaq->execute($faqData);
                    admin_flash('success', 'FAQ updated successfully.');
                } else {
                    $saveFaq = $pdo->prepare('INSERT INTO faqs (page_key,question_en,question_ar,answer_en,answer_ar,sort_order,status) VALUES (:page_key,:question_en,:question_ar,:answer_en,:answer_ar,:sort_order,:status)');
                    $faqData['page_key']='contact';
                    $saveFaq->execute($faqData);
                    admin_flash('success', 'FAQ added successfully.');
                }
            }
        } elseif (isset($_POST['delete_section'])) {
            if ($isStrictSectionPage) throw new RuntimeException('Contact page sections are fixed to the frontend layout. Set a section inactive instead of deleting it.');
            $id = filter_var($_POST['delete_section'], FILTER_VALIDATE_INT);
            if (!$id) throw new RuntimeException('The selected section is invalid.');
            $delete = $pdo->prepare('DELETE FROM page_sections WHERE id=:id AND page_key=:page_key');
            $delete->execute(['id'=>$id,'page_key'=>$pageKey]);
            admin_flash('success', 'Section deleted successfully.');
        } elseif (isset($_POST['duplicate_section'])) {
            if ($isStrictSectionPage) throw new RuntimeException('Contact page sections are fixed to the frontend layout and cannot be duplicated.');
            $id = filter_var($_POST['duplicate_section'], FILTER_VALIDATE_INT);
            $find = $pdo->prepare('SELECT * FROM page_sections WHERE id=:id AND page_key=:page_key LIMIT 1');
            $find->execute(['id'=>$id,'page_key'=>$pageKey]);
            $source = $find->fetch();
            if (!$source) throw new RuntimeException('The selected section could not be found.');
            $base = preg_replace('/_copy(?:_\d+)?$/', '', (string)$source['section_key']) . '_copy';
            $newKey=$base;$suffix=2;
            $check=$pdo->prepare('SELECT COUNT(*) FROM page_sections WHERE page_key=:page_key AND section_key=:section_key');
            do { $check->execute(['page_key'=>$pageKey,'section_key'=>$newKey]); if (!(int)$check->fetchColumn()) break; $newKey=$base.'_'.$suffix++; } while ($suffix<100);
            $columns=['page_key','admin_label','section_key','title_en','title_ar','subtitle_en','subtitle_ar','body_en','body_ar','button_text_en','button_text_ar','button_link','image','image_mobile','desktop_image','mobile_image','background_image','mobile_background_image','image_alt_en','image_alt_ar','sort_order','status'];
            $data=[];foreach($columns as $column)$data[$column]=$source[$column]??null;
            $data['section_key']=$newKey;$data['admin_label']=trim((string)$source['admin_label']).' Copy';$data['sort_order']=(int)$source['sort_order']+1;
            $names=implode(',',$columns);$holders=':'.implode(',:',$columns);
            $pdo->prepare("INSERT INTO page_sections ($names) VALUES ($holders)")->execute($data);
            admin_flash('success', 'Section duplicated as ' . $newKey . '.');
        } elseif (($_POST['form_action'] ?? '') === 'create_section') {
            if ($isStrictSectionPage) throw new RuntimeException('Contact page sections are fixed to the frontend layout. New sections are not shown unless they are added to the frontend.');
            $sectionKey=strtolower(trim((string)($_POST['new_section_key']??'')));
            if (!preg_match('/^[a-z0-9_]+$/',$sectionKey)) throw new RuntimeException('Enter a valid new section key.');
            $label=trim((string)($_POST['new_admin_label']??'')) ?: pageContentAdminLabel($sectionKey);
            $insert=$pdo->prepare("INSERT INTO page_sections (page_key,section_key,admin_label,sort_order,status) VALUES (:page_key,:section_key,:admin_label,:sort_order,'active')");
            $insert->execute(['page_key'=>$pageKey,'section_key'=>$sectionKey,'admin_label'=>$label,'sort_order'=>max(0,(int)($_POST['new_sort_order']??100))]);
            admin_flash('success','New section added successfully.');
        } else {
            $submitted=$_POST['sections']??[];
            if (!is_array($submitted)) throw new RuntimeException('No section data was submitted.');
            $ids=[];
            if (isset($_POST['save_section'])) $ids=[(int)$_POST['save_section']];
            elseif (($_POST['form_action']??'')==='save_all') $ids=array_map('intval',array_keys($submitted));
            else throw new RuntimeException('Choose a valid save action.');
            $pdo->beginTransaction();
            foreach($ids as $id){ if($id<1||!isset($submitted[$id]))throw new RuntimeException('A submitted section is invalid.');$saveSection($id,$submitted[$id]); }
            if (($_POST['sort_changed'] ?? '0') === '1') {
                $sortUpdate=$pdo->prepare('UPDATE page_sections SET sort_order=:sort_order WHERE id=:id AND page_key=:page_key');
                foreach($submitted as $submittedId=>$sectionData){if(!is_array($sectionData))continue;$sortUpdate->execute(['sort_order'=>max(0,min(9999,(int)($sectionData['sort_order']??0))),'id'=>(int)$submittedId,'page_key'=>$pageKey]);}
            }
            if (($_POST['form_action']??'')==='save_all') {
                $pageStatus=(string)($_POST['page_status']??'active');
                if(!in_array($pageStatus,['active','inactive'],true))throw new RuntimeException('The page status is invalid.');
                $pdo->prepare('UPDATE pages SET status=:status WHERE page_key=:page_key')->execute(['status'=>$pageStatus,'page_key'=>$pageKey]);
            }
            $pdo->commit();
            $mediaUse=$pdo->prepare('SELECT COUNT(*) FROM page_sections WHERE desktop_image=:p1 OR mobile_image=:p2 OR image=:p3 OR image_mobile=:p4 OR background_image=:p5 OR mobile_background_image=:p6 OR icon=:p7 OR icon_mobile=:p8');
            foreach(array_unique($oldUploads) as $path){$mediaUse->execute(['p1'=>$path,'p2'=>$path,'p3'=>$path,'p4'=>$path,'p5'=>$path,'p6'=>$path,'p7'=>$path,'p8'=>$path]);if(!(int)$mediaUse->fetchColumn())delete_uploaded_image($path);}
            admin_flash('success',count($ids)===1?'Section saved successfully.':'All page changes saved successfully.');
        }
        redirect('admin/edit-page.php?page='.rawurlencode($pageKey));
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
        foreach($newUploads as $path)delete_uploaded_image($path);
        error_log('Edit Page action failed: '.$exception->getMessage());
        $error=$exception instanceof RuntimeException?$exception->getMessage():'The page changes could not be saved.';
    }
}

try {
    $pageStatement=database()->prepare('SELECT * FROM pages WHERE page_key=:page_key LIMIT 1');$pageStatement->execute(['page_key'=>$pageKey]);$page=$pageStatement->fetch();
    if(!$page)throw new RuntimeException('The page record is missing.');
    $sectionStatement=database()->prepare('SELECT * FROM page_sections WHERE page_key=:page_key ORDER BY sort_order,id');$sectionStatement->execute(['page_key'=>$pageKey]);$sections=$sectionStatement->fetchAll();
    if ($isStrictSectionPage) {
        $sectionsByKey = [];
        foreach ($sections as $section) {
            $sectionKey = (string) ($section['section_key'] ?? '');
            if (in_array($sectionKey, $requiredSectionKeys, true) && !isset($sectionsByKey[$sectionKey])) {
                $sectionsByKey[$sectionKey] = $section;
            }
        }
        $sections = [];
        foreach ($requiredSectionKeys as $sectionKey) {
            if (isset($sectionsByKey[$sectionKey])) {
                $sections[] = $sectionsByKey[$sectionKey];
            }
        }
    }
    if ($pageKey === 'contact') {
        ensureFaqsTable();
        $faqStatement=database()->prepare('SELECT * FROM faqs WHERE page_key=:page_key ORDER BY sort_order,id');$faqStatement->execute(['page_key'=>'contact']);$contactFaqs=$faqStatement->fetchAll();
        $faqEditId=filter_input(INPUT_GET,'faq_edit',FILTER_VALIDATE_INT);
        if($faqEditId){foreach($contactFaqs as $candidate){if((int)$candidate['id']===$faqEditId){$faqEdit=$candidate;break;}}}
    }
    if ($pageKey === 'about') {
        $featureStatement=database()->prepare('SELECT * FROM section_feature_items WHERE page_key=:page_key ORDER BY FIELD(section_key, "food_philosophy", "noodle_bar", "hospitality", "inside_thaifoon", "stats"), sort_order, id');
        $featureStatement->execute(['page_key'=>'about']);
        $aboutFeatureItems=$featureStatement->fetchAll();
        $featureEditId=filter_input(INPUT_GET,'feature_edit',FILTER_VALIDATE_INT);
        if($featureEditId){foreach($aboutFeatureItems as $candidate){if((int)$candidate['id']===$featureEditId){$aboutFeatureEdit=$candidate;break;}}}
        $iconStatement=database()->query("SELECT id, icon_key, name FROM icons WHERE status='active' ORDER BY name, icon_key");
        $iconOptions=$iconStatement ? $iconStatement->fetchAll() : [];
    }
    $lastUpdated=(string)($page['updated_at']??'');foreach($sections as $section){if(($section['updated_at']??'')>$lastUpdated)$lastUpdated=$section['updated_at'];}
} catch(Throwable $exception){error_log('Edit Page load failed: '.$exception->getMessage());$sections=[];$page=['id'=>0,'status'=>'inactive'];$lastUpdated='';$error=$error?:'The selected page could not be loaded.';}

$showNew = !$isStrictSectionPage && ($_GET['new'] ?? '') === '1';
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=e($adminPageTitle)?> | <?=e(APP_NAME)?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?=e(admin_url('assets/css/admin.css'))?>"></head>
<body class="admin-body"><?php require __DIR__.'/includes/sidebar.php';?><div class="admin-main"><?php require __DIR__.'/includes/topbar.php';?><main class="admin-content">
<?php if($error):?><div class="admin-alert admin-alert-error" role="alert"><?=e($error)?></div><?php endif;?><?php if($success):?><div class="admin-alert admin-alert-success" role="status"><?=e($success)?></div><?php endif;?>
<div class="admin-page-editor-heading"><div><a class="admin-text-link" href="<?=e(admin_url('page-content.php'))?>">← Back to Page Content</a><span class="admin-kicker">Page editor</span><h1>Edit <?=e($definition['title'])?> Page</h1><p><span class="admin-code-label"><?=e($pageKey)?></span> · <?=statusBadge((string)$page['status'])?> · Updated <?= $lastUpdated?e(date('d M Y',strtotime($lastUpdated))):'—'?></p></div><div class="admin-row-actions"><?php if(!$isStrictSectionPage):?><a class="admin-button admin-button-outline" href="<?=e(admin_url('edit-page.php?page='.rawurlencode($pageKey).'&new=1#new-section'))?>">Add New Section</a><?php endif;?><a class="admin-button admin-button-outline" href="<?=e(url($definition['url']))?>" target="_blank" rel="noopener">View Page</a></div></div>

<?php if($showNew):?><section class="admin-panel admin-form-panel" id="new-section"><div class="admin-panel-heading"><div><span class="admin-kicker">New content block</span><h2>Add New Section</h2></div><a class="admin-button admin-button-outline" href="<?=e(admin_url('edit-page.php?page='.rawurlencode($pageKey)))?>">Cancel</a></div><form class="admin-form" method="post"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="<?=e($pageKey)?>"><input type="hidden" name="form_action" value="create_section"><div class="admin-form-grid admin-form-grid-3"><label>Admin Label<input name="new_admin_label" placeholder="Custom Section"></label><label>Section Key<input name="new_section_key" pattern="[a-z0-9_]+" placeholder="custom_section" required></label><label>Sort Order<input type="number" name="new_sort_order" value="100" min="0" max="9999"></label></div><div class="admin-form-actions"><button class="admin-button" type="submit">Create Section</button></div></form></section><?php endif;?>

<form id="page-editor-form" class="admin-form" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="<?=e($pageKey)?>"><input type="hidden" name="sort_changed" value="0" data-sort-changed><div class="admin-shopify-layout"><div class="admin-section-stack" data-section-sortable>
<?php foreach($sections as $section):$id=(int)$section['id'];$desktop=trim((string)($section['desktop_image']?:$section['image']));$mobile=trim((string)($section['mobile_image']?:($section['image_mobile']??'')));$background=trim((string)($section['background_image']??''));$mobileBackground=trim((string)($section['mobile_background_image']??''));?>
<details class="admin-page-section-editor" data-section-card><summary><span class="admin-drag-handle" draggable="true" role="button" tabindex="0" aria-label="Drag to reorder <?=e($section['admin_label']?:$section['section_key'])?>" title="Drag to reorder">⋮⋮</span><span class="admin-section-summary-label"><strong><?=e($section['admin_label']?:pageContentAdminLabel($section['section_key']))?></strong><small><?=e($section['section_key'])?></small></span><span class="admin-section-summary-meta"><?=statusBadge($section['status'])?> <small data-order-label>Order <?=number_format((int)$section['sort_order'])?></small></span></summary><div class="admin-page-section-body">
<div class="admin-form-grid admin-form-grid-2"><label>Admin Label<input name="sections[<?=$id?>][admin_label]" value="<?=e($section['admin_label'])?>"></label><label>Section Key<input name="sections[<?=$id?>][section_key]" value="<?=e($section['section_key'])?>" pattern="[a-z0-9_]+" required <?=$isStrictSectionPage?'readonly':''?>></label></div>
<div class="admin-language-grid"><fieldset><legend>English Content</legend><label>Title EN<input name="sections[<?=$id?>][title_en]" value="<?=e($section['title_en'])?>"></label><label>Subtitle EN<input name="sections[<?=$id?>][subtitle_en]" value="<?=e($section['subtitle_en'])?>"></label><label>Body EN<textarea name="sections[<?=$id?>][body_en]" rows="6"><?=e($section['body_en'])?></textarea></label><label>Button Text EN<input name="sections[<?=$id?>][button_text_en]" value="<?=e($section['button_text_en'])?>"></label></fieldset><fieldset dir="rtl"><legend>Arabic Content</legend><label>Title AR<input name="sections[<?=$id?>][title_ar]" value="<?=e($section['title_ar'])?>"></label><label>Subtitle AR<input name="sections[<?=$id?>][subtitle_ar]" value="<?=e($section['subtitle_ar'])?>"></label><label>Body AR<textarea name="sections[<?=$id?>][body_ar]" rows="6"><?=e($section['body_ar'])?></textarea></label><label>Button Text AR<input name="sections[<?=$id?>][button_text_ar]" value="<?=e($section['button_text_ar'])?>"></label></fieldset></div>
<label>Button Link<input name="sections[<?=$id?>][button_link]" value="<?=e($section['button_link'])?>" placeholder="menu.php or https://..."></label>
<fieldset><legend>Responsive Images</legend><div class="admin-form-grid admin-form-grid-2"><label>Desktop Image<input type="file" name="desktop_images[<?=$id?>]" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 5 MB.</small></label><label>Mobile Image<input type="file" name="mobile_images[<?=$id?>]" accept="image/jpeg,image/png,image/webp"><small>Leave empty to use the desktop image.</small></label><label>Background Image<input type="file" name="background_images[<?=$id?>]" accept="image/jpeg,image/png,image/webp"><small>Used by banner/background layouts.</small></label><label>Mobile Background Image<input type="file" name="mobile_background_images[<?=$id?>]" accept="image/jpeg,image/png,image/webp"><small>Leave empty to use the desktop background.</small></label></div><div class="admin-media-preview-grid admin-media-preview-grid-2"><div class="admin-media-preview"><strong>Current Desktop Image</strong><?php if($desktop):?><img src="<?=e(url($desktop))?>" alt=""><label class="admin-checkbox"><input type="checkbox" name="remove_desktop[<?=$id?>]" value="1"> Remove desktop image</label><?php else:?><span class="admin-table-placeholder">Not set</span><?php endif;?></div><div class="admin-media-preview"><strong>Current Mobile Image</strong><?php if($mobile):?><img src="<?=e(url($mobile))?>" alt=""><label class="admin-checkbox"><input type="checkbox" name="remove_mobile[<?=$id?>]" value="1"> Remove mobile image</label><?php else:?><span class="admin-table-placeholder">Uses desktop</span><?php endif;?></div><div class="admin-media-preview"><strong>Current Background Image</strong><?php if($background):?><img src="<?=e(url($background))?>" alt=""><label class="admin-checkbox"><input type="checkbox" name="remove_background[<?=$id?>]" value="1"> Remove background image</label><?php else:?><span class="admin-table-placeholder">Not set</span><?php endif;?></div><div class="admin-media-preview"><strong>Current Mobile Background</strong><?php if($mobileBackground):?><img src="<?=e(url($mobileBackground))?>" alt=""><label class="admin-checkbox"><input type="checkbox" name="remove_mobile_background[<?=$id?>]" value="1"> Remove mobile background</label><?php else:?><span class="admin-table-placeholder">Uses desktop background</span><?php endif;?></div></div><div class="admin-form-grid admin-form-grid-2"><label>Image Alt Text EN<input name="sections[<?=$id?>][image_alt_en]" value="<?=e($section['image_alt_en'])?>"></label><label>Image Alt Text AR<input name="sections[<?=$id?>][image_alt_ar]" value="<?=e($section['image_alt_ar'])?>" dir="rtl"></label></div></fieldset>
<div class="admin-form-grid admin-form-grid-2"><label>Sort Order<input type="number" name="sections[<?=$id?>][sort_order]" value="<?=e($section['sort_order'])?>" min="0" max="9999" data-sort-input></label><label>Status<select name="sections[<?=$id?>][status]"><option value="active" <?=$section['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$section['status']==='inactive'?'selected':''?>>Inactive</option></select></label></div>
<div class="admin-form-actions admin-section-actions"><button class="admin-button" type="submit" name="save_section" value="<?=$id?>">Save Section</button><?php if(!$isStrictSectionPage):?><button class="admin-button admin-button-outline" type="submit" name="duplicate_section" value="<?=$id?>">Duplicate Section</button><button class="admin-row-action admin-row-delete" type="submit" name="delete_section" value="<?=$id?>" onclick="return confirm('Delete this section permanently?')">Delete Section</button><?php endif;?></div>
</div></details><?php endforeach;?>
</div><aside class="admin-page-settings"><section class="admin-panel"><span class="admin-kicker">Page settings</span><h2><?=e($definition['title'])?></h2><label>Page Status<select name="page_status"><option value="active" <?=$page['status']==='active'?'selected':''?>>Active</option><option value="inactive" <?=$page['status']==='inactive'?'selected':''?>>Inactive</option></select></label><dl><div><dt>Page Key</dt><dd><span class="admin-code-label"><?=e($pageKey)?></span></dd></div><div><dt>Last Updated</dt><dd><?=$lastUpdated?e(date('d M Y',strtotime($lastUpdated))):'—'?></dd></div><div><dt>Sections</dt><dd><?=number_format(count($sections))?></dd></div></dl><button class="admin-button admin-save-all" type="submit" name="form_action" value="save_all">Save All Changes</button><a class="admin-button admin-button-outline" href="<?=e(url($definition['url']))?>" target="_blank" rel="noopener">View Page</a><?php if(!empty($page['id'])):?><a class="admin-button admin-button-outline" href="<?=e(admin_url('seo.php?action=edit&id='.(int)$page['id']))?>">SEO Settings</a><?php endif;?></section></aside></div></form>
<?php if($pageKey==='about'):$featureForm=$aboutFeatureEdit?:['id'=>null,'section_key'=>'food_philosophy','title_en'=>'','title_ar'=>'','description_en'=>'','description_ar'=>'','icon_id'=>null,'icon_image'=>'','icon_size_desktop'=>'','icon_size_tablet'=>'','icon_size_mobile'=>'','sort_order'=>count($aboutFeatureItems)*10+10,'status'=>'active'];?>
<section class="admin-panel admin-form-panel" id="about-feature-manager"><div class="admin-panel-heading"><div><span class="admin-kicker">About Feature Items</span><h2>Cards, Icons, Steps, Gallery & Stats</h2><p>Manage repeated About page cards without adding extra page sections.</p></div><?php if($aboutFeatureEdit):?><a class="admin-button admin-button-outline" href="<?=e(admin_url('edit-page.php?page=about#about-feature-manager'))?>">Cancel Edit</a><?php endif;?></div>
<form class="admin-form" method="post" enctype="multipart/form-data" action="<?=e(admin_url('edit-page.php?page=about#about-feature-manager'))?>"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="about"><input type="hidden" name="feature_action" value="save"><input type="hidden" name="feature_id" value="<?=e((string)($featureForm['id']??''))?>"><div class="admin-form-grid admin-form-grid-3"><label>Frontend Section<select name="feature_section_key"><?php foreach($aboutFeatureSections as $key=>$label):?><option value="<?=e($key)?>" <?=($featureForm['section_key']??'')===$key?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label><label>Sort Order<input type="number" name="feature_sort_order" value="<?=e((string)($featureForm['sort_order']??0))?>" min="0" max="9999"></label><label>Status<select name="feature_status"><option value="active" <?=($featureForm['status']??'active')==='active'?'selected':''?>>Active</option><option value="inactive" <?=($featureForm['status']??'active')==='inactive'?'selected':''?>>Inactive</option></select></label></div><div class="admin-language-grid"><fieldset><legend>English Item</legend><label>Title EN<input name="feature_title_en" value="<?=e($featureForm['title_en']??'')?>" required></label><label>Description EN<textarea name="feature_description_en" rows="3"><?=e($featureForm['description_en']??'')?></textarea></label></fieldset><fieldset dir="rtl"><legend>Arabic Item</legend><label>Title AR<input name="feature_title_ar" value="<?=e($featureForm['title_ar']??'')?>"></label><label>Description AR<textarea name="feature_description_ar" rows="3"><?=e($featureForm['description_ar']??'')?></textarea></label></fieldset></div><details class="admin-form-collapsible" open><summary>Icon / Image Settings</summary><div class="admin-form-grid admin-form-grid-3"><label>Select Global Icon<select name="feature_icon_id"><option value="">Use uploaded image or fallback</option><?php foreach($iconOptions as $icon):?><option value="<?=(int)$icon['id']?>" <?=((int)($featureForm['icon_id']??0)===(int)$icon['id'])?'selected':''?>><?=e(($icon['name']?:$icon['icon_key']).' — '.$icon['icon_key'])?></option><?php endforeach;?></select></label><label>Upload Icon or Photo<input type="file" name="feature_icon_image" accept="image/jpeg,image/png,image/webp,image/svg+xml"><small>Used first. SVG, PNG, JPG, or WebP.</small></label><label>Current Upload<?php if(!empty($featureForm['icon_image'])):?><img src="<?=e(url((string)$featureForm['icon_image']))?>" alt="" style="display:block;width:72px;height:72px;object-fit:contain;margin:.35rem 0;"><span class="admin-checkbox"><input type="checkbox" name="remove_feature_icon_image" value="1"> Remove upload</span><?php else:?><span class="admin-table-placeholder">Not set</span><?php endif;?></label></div><div class="admin-form-grid admin-form-grid-3"><label>Icon Size Desktop<input name="feature_icon_size_desktop" value="<?=e($featureForm['icon_size_desktop']??'')?>" placeholder="48px"></label><label>Icon Size Tablet<input name="feature_icon_size_tablet" value="<?=e($featureForm['icon_size_tablet']??'')?>" placeholder="44px"></label><label>Icon Size Mobile<input name="feature_icon_size_mobile" value="<?=e($featureForm['icon_size_mobile']??'')?>" placeholder="40px"></label></div></details><div class="admin-form-actions"><button class="admin-button" type="submit"><?= $aboutFeatureEdit?'Update Feature Item':'Add Feature Item' ?></button></div></form>
<div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Section</th><th>Item</th><th>Icon/Image</th><th>Sort</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody><?php if(!$aboutFeatureItems):?><tr><td class="admin-empty-state" colspan="6">No About feature items yet.</td></tr><?php else:foreach($aboutFeatureItems as $item):?><tr><td><span class="admin-code-label"><?=e($item['section_key'])?></span><small><?=e($aboutFeatureSections[$item['section_key']]??'About item')?></small></td><td><strong><?=e($item['title_en'])?></strong><?php if($item['description_en']):?><small><?=e($item['description_en'])?></small><?php endif;?></td><td><?php if(!empty($item['icon_image'])):?><img src="<?=e(url((string)$item['icon_image']))?>" alt="" style="width:42px;height:42px;object-fit:contain;"><?php elseif(!empty($item['icon_id'])):?><span class="admin-code-label">Icon #<?=(int)$item['icon_id']?></span><?php else:?><span class="admin-table-placeholder">Fallback</span><?php endif;?></td><td><?=number_format((int)$item['sort_order'])?></td><td><?=statusBadge((string)$item['status'])?></td><td><div class="admin-row-actions"><a class="admin-row-action" href="<?=e(admin_url('edit-page.php?page=about&feature_edit='.(int)$item['id'].'#about-feature-manager'))?>">Edit</a><form method="post" action="<?=e(admin_url('edit-page.php?page=about#about-feature-manager'))?>"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="about"><input type="hidden" name="feature_action" value="toggle"><input type="hidden" name="feature_id" value="<?=(int)$item['id']?>"><button class="admin-row-action" type="submit"><?= $item['status']==='active'?'Deactivate':'Activate' ?></button></form><form method="post" action="<?=e(admin_url('edit-page.php?page=about#about-feature-manager'))?>" onsubmit="return confirm('Delete this About feature item permanently?')"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="about"><input type="hidden" name="feature_action" value="delete"><input type="hidden" name="feature_id" value="<?=(int)$item['id']?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<?php endif;?>
<?php if($pageKey==='contact'):$faqForm=$faqEdit?:['id'=>null,'question_en'=>'','question_ar'=>'','answer_en'=>'','answer_ar'=>'','sort_order'=>count($contactFaqs)*10+10,'status'=>'active'];?>
<section class="admin-panel admin-form-panel" id="contact-faq-manager"><div class="admin-panel-heading"><div><span class="admin-kicker">Contact FAQ Manager</span><h2>Frequently Asked Questions</h2><p>Add, edit, reorder, activate, or hide Contact page FAQs.</p></div><?php if($faqEdit):?><a class="admin-button admin-button-outline" href="<?=e(admin_url('edit-page.php?page=contact#contact-faq-manager'))?>">Cancel Edit</a><?php endif;?></div>
<form class="admin-form" method="post" action="<?=e(admin_url('edit-page.php?page=contact#contact-faq-manager'))?>"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="contact"><input type="hidden" name="faq_action" value="save"><input type="hidden" name="faq_id" value="<?=e((string)($faqForm['id']??''))?>"><div class="admin-language-grid"><fieldset><legend>English FAQ</legend><label>Question EN<input name="question_en" value="<?=e($faqForm['question_en']??'')?>" required></label><label>Answer EN<textarea name="answer_en" rows="4" required><?=e($faqForm['answer_en']??'')?></textarea></label></fieldset><fieldset dir="rtl"><legend>الأسئلة العربية</legend><label>السؤال بالعربية<input name="question_ar" value="<?=e($faqForm['question_ar']??'')?>"></label><label>الإجابة بالعربية<textarea name="answer_ar" rows="4"><?=e($faqForm['answer_ar']??'')?></textarea></label></fieldset></div><div class="admin-form-grid admin-form-grid-2"><label>Sort Order<input type="number" name="faq_sort_order" value="<?=e((string)($faqForm['sort_order']??0))?>" min="0" max="9999"></label><label>Status<select name="faq_status"><option value="active" <?=($faqForm['status']??'active')==='active'?'selected':''?>>Active</option><option value="inactive" <?=($faqForm['status']??'active')==='inactive'?'selected':''?>>Inactive</option></select></label></div><div class="admin-form-actions"><button class="admin-button" type="submit"><?= $faqEdit?'Update FAQ':'Add FAQ' ?></button></div></form>
<div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Question</th><th>Sort</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody><?php if(!$contactFaqs):?><tr><td class="admin-empty-state" colspan="4">No FAQs yet.</td></tr><?php else:foreach($contactFaqs as $faq):?><tr><td><strong><?=e($faq['question_en'])?></strong><?php if($faq['question_ar']):?><small dir="rtl"><?=e($faq['question_ar'])?></small><?php endif;?></td><td><?=number_format((int)$faq['sort_order'])?></td><td><?=statusBadge((string)$faq['status'])?></td><td><div class="admin-row-actions"><a class="admin-row-action" href="<?=e(admin_url('edit-page.php?page=contact&faq_edit='.(int)$faq['id'].'#contact-faq-manager'))?>">Edit</a><form method="post" action="<?=e(admin_url('edit-page.php?page=contact#contact-faq-manager'))?>"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="contact"><input type="hidden" name="faq_action" value="toggle"><input type="hidden" name="faq_id" value="<?=(int)$faq['id']?>"><button class="admin-row-action" type="submit"><?= $faq['status']==='active'?'Deactivate':'Activate' ?></button></form><form method="post" action="<?=e(admin_url('edit-page.php?page=contact#contact-faq-manager'))?>" onsubmit="return confirm('Delete this FAQ permanently?')"><input type="hidden" name="csrf_token" value="<?=e(admin_csrf_token())?>"><input type="hidden" name="page_key" value="contact"><input type="hidden" name="faq_action" value="delete"><input type="hidden" name="faq_id" value="<?=(int)$faq['id']?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach;endif;?></tbody></table></div></section>
<?php endif;?>
</main></div><script src="<?=e(admin_url('assets/js/admin.js'))?>" defer></script></body></html>
