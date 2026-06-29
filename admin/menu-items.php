<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$adminPageTitle = 'Menu Items';
$spiceLevels = ['none' => 'None', 'mild' => 'Mild', 'medium' => 'Medium', 'hot' => 'Hot', 'very_hot' => 'Very Hot'];
$emptyRecord = [
    'id' => null,
    'category_id' => null,
    'name_en' => '',
    'name_ar' => '',
    'slug' => '',
    'description_en' => '',
    'description_ar' => '',
    'price' => '',
    'image' => null,
    'spice_level' => 'none',
    'is_best_seller' => 0,
    'is_chefs_pick' => 0,
    'is_vegetarian' => 0,
    'is_new' => 0,
    'is_spicy' => 0,
    'include_in_recommended' => 0,
    'include_in_special_offers' => 0,
    'sort_order' => 0,
    'status' => 'active',
];
$formData = $emptyRecord;
$error = admin_flash('error');
$success = admin_flash('success');
$action = (string) ($_GET['action'] ?? 'list');
$showForm = in_array($action, ['add', 'edit'], true);
$filterCategory = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;

try {
    $categoryStatement = database()->prepare('SELECT id, name_en, name_ar, slug FROM menu_categories ORDER BY sort_order ASC, id ASC');
    $categoryStatement->execute();
    $categories = $categoryStatement->fetchAll();
} catch (PDOException $exception) {
    error_log('Menu item category load failed: ' . $exception->getMessage());
    $categories = [];
    $error = $error ?: 'Menu categories are temporarily unavailable.';
}

$categoryIds = array_map(static fn(array $category): int => (int) $category['id'], $categories);
if ($filterCategory !== null && !in_array($filterCategory, $categoryIds, true)) {
    $filterCategory = null;
}
if (!$formData['category_id'] && $categories) {
    $formData['category_id'] = (int) $categories[0]['id'];
}

function menu_item_import_columns(): array
{
    return [
        'category_id', 'category_slug', 'category_name', 'name_en', 'name_ar', 'slug',
        'description_en', 'description_ar', 'price', 'image', 'spice_level',
        'is_best_seller', 'is_chefs_pick', 'is_vegetarian', 'is_new', 'is_spicy',
        'include_in_recommended', 'include_in_special_offers',
        'sort_order', 'status',
    ];
}

function menu_item_normalize_header(string $header): string
{
    $header = strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? ''));
    $header = preg_replace('/[^a-z0-9]+/', '_', $header) ?? $header;
    return trim($header, '_');
}

function menu_item_bool_value(mixed $value): int
{
    return in_array(strtolower(trim((string) $value)), ['1', 'yes', 'y', 'true', 'on'], true) ? 1 : 0;
}

function menu_item_xml_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
}

function menu_item_csv_rows(string $path): array
{
    $handle = fopen($path, 'rb');
    if (!$handle) throw new RuntimeException('The uploaded CSV file could not be read.');
    $rows = [];
    while (($row = fgetcsv($handle)) !== false) {
        if ($row === [null] || $row === false) continue;
        $rows[] = array_map(static fn(mixed $value): string => trim((string) $value), $row);
    }
    fclose($handle);
    return $rows;
}

function menu_item_excel_xml_rows(string $path): array
{
    $xml = @simplexml_load_file($path);
    if (!$xml) throw new RuntimeException('The uploaded Excel file could not be read. Please upload CSV, Excel XML .xls, or XLSX.');
    $rowNodes = $xml->xpath('//*[local-name()="Row"]') ?: [];
    $rows = [];
    foreach ($rowNodes as $rowNode) {
        $row = [];
        foreach (($rowNode->xpath('./*[local-name()="Cell"]') ?: []) as $cellNode) {
            $data = $cellNode->xpath('./*[local-name()="Data"]');
            $row[] = isset($data[0]) ? trim((string) $data[0]) : '';
        }
        if ($row !== []) $rows[] = $row;
    }
    return $rows;
}

function menu_item_xlsx_column_index(string $cellReference): int
{
    $letters = preg_replace('/[^A-Z]/', '', strtoupper($cellReference)) ?: '';
    $index = 0;
    for ($i = 0, $length = strlen($letters); $i < $length; $i++) {
        $index = ($index * 26) + (ord($letters[$i]) - 64);
    }
    return max(0, $index - 1);
}

function menu_item_xlsx_rows(string $path): array
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('XLSX import requires the PHP ZipArchive extension. Please upload CSV or Excel XML .xls, or enable ZipArchive on the server.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) throw new RuntimeException('The XLSX file could not be opened.');

    $shared = [];
    $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
    if (is_string($sharedXml) && $sharedXml !== '') {
        $sharedDoc = simplexml_load_string($sharedXml);
        if ($sharedDoc) {
            foreach (($sharedDoc->xpath('//*[local-name()="si"]') ?: []) as $si) {
                $text = '';
                $textNodes = $si->xpath('.//*[local-name()="t"]') ?: [];
                foreach ($textNodes as $textNode) {
                    $text .= (string) $textNode;
                }
                $shared[] = $text;
            }
        }
    }

    $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $zip->close();
    if (!is_string($sheetXml) || $sheetXml === '') throw new RuntimeException('The XLSX first worksheet could not be read.');
    $sheet = simplexml_load_string($sheetXml);
    if (!$sheet) throw new RuntimeException('The XLSX worksheet is invalid.');

    $rows = [];
    foreach (($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: []) as $rowNode) {
        $row = [];
        foreach (($rowNode->xpath('./*[local-name()="c"]') ?: []) as $cell) {
            $ref = (string) ($cell['r'] ?? '');
            $colIndex = $ref !== '' ? menu_item_xlsx_column_index($ref) : count($row);
            $type = (string) ($cell['t'] ?? '');
            $value = '';
            if ($type === 's') {
                $valueNode = $cell->xpath('./*[local-name()="v"]');
                $value = $shared[(int) (($valueNode[0] ?? 0))] ?? '';
            } elseif ($type === 'inlineStr') {
                $textNode = $cell->xpath('.//*[local-name()="t"]');
                $value = (string) ($textNode[0] ?? '');
            } else {
                $valueNode = $cell->xpath('./*[local-name()="v"]');
                $value = (string) ($valueNode[0] ?? '');
            }
            $row[$colIndex] = trim($value);
        }
        if ($row) {
            ksort($row);
            $rows[] = array_values($row);
        }
    }
    return $rows;
}

function menu_item_uploaded_rows(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) throw new RuntimeException('Please upload a CSV or Excel file.');
    $tmp = is_string($file['tmp_name'] ?? null) ? $file['tmp_name'] : '';
    if ($tmp === '' || !is_uploaded_file($tmp)) throw new RuntimeException('The uploaded file is invalid.');
    $size = (int) ($file['size'] ?? 0);
    if ($size < 1 || $size > 8 * 1024 * 1024) throw new RuntimeException('The import file must be 8 MB or smaller.');
    $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    return match ($extension) {
        'csv' => menu_item_csv_rows($tmp),
        'xls', 'xml' => menu_item_excel_xml_rows($tmp),
        'xlsx' => menu_item_xlsx_rows($tmp),
        default => throw new RuntimeException('Please upload a CSV, XLS, XML, or XLSX file.'),
    };
}

function menu_item_rows_to_assoc(array $rows): array
{
    if (!$rows) throw new RuntimeException('The import file is empty.');
    $headers = array_map('menu_item_normalize_header', array_shift($rows));
    $allowed = array_flip(menu_item_import_columns());
    $unknown = array_filter($headers, static fn(string $header): bool => $header !== '' && !isset($allowed[$header]));
    if ($unknown) throw new RuntimeException('Unknown column in import file: ' . implode(', ', array_unique($unknown)));
    if (!in_array('name_en', $headers, true)) throw new RuntimeException('The import file must include a name_en column.');
    if (!in_array('price', $headers, true)) throw new RuntimeException('The import file must include a price column.');

    $records = [];
    foreach ($rows as $row) {
        $record = [];
        foreach ($headers as $index => $header) {
            if ($header === '') continue;
            $record[$header] = trim((string) ($row[$index] ?? ''));
        }
        if (implode('', $record) !== '') $records[] = $record;
    }
    return $records;
}

function menu_item_import_process(array $rows, array $categories, array $spiceLevels): array
{
    $pdo = database();
    $categoryById = [];
    $categoryBySlug = [];
    $categoryByName = [];
    foreach ($categories as $category) {
        $categoryById[(string) $category['id']] = (int) $category['id'];
        $categoryBySlug[strtolower((string) $category['slug'])] = (int) $category['id'];
        $categoryByName[strtolower((string) $category['name_en'])] = (int) $category['id'];
    }
    $defaultCategoryId = $categories ? (int) $categories[0]['id'] : 0;
    if (!$defaultCategoryId) throw new RuntimeException('Please create at least one menu category before importing items.');

    $findBySlug = $pdo->prepare('SELECT id, image FROM menu_items WHERE slug = :slug LIMIT 1');
    $insert = $pdo->prepare(
        'INSERT INTO menu_items (category_id, name_en, name_ar, slug, description_en, description_ar, price, image, spice_level, is_best_seller, is_chefs_pick, is_vegetarian, is_new, is_spicy, include_in_recommended, include_in_special_offers, sort_order, status)
         VALUES (:category_id, :name_en, :name_ar, :slug, :description_en, :description_ar, :price, :image, :spice_level, :is_best_seller, :is_chefs_pick, :is_vegetarian, :is_new, :is_spicy, :include_in_recommended, :include_in_special_offers, :sort_order, :status)'
    );
    $update = $pdo->prepare(
        'UPDATE menu_items SET category_id=:category_id, name_en=:name_en, name_ar=:name_ar, description_en=:description_en, description_ar=:description_ar, price=:price, image=:image, spice_level=:spice_level, is_best_seller=:is_best_seller, is_chefs_pick=:is_chefs_pick, is_vegetarian=:is_vegetarian, is_new=:is_new, is_spicy=:is_spicy, include_in_recommended=:include_in_recommended, include_in_special_offers=:include_in_special_offers, sort_order=:sort_order, status=:status WHERE id=:id'
    );

    $created = 0;
    $updated = 0;
    $skipped = [];
    $pdo->beginTransaction();
    try {
        foreach ($rows as $line => $row) {
            $rowNumber = $line + 2;
            $nameEn = trim((string) ($row['name_en'] ?? ''));
            if ($nameEn === '') {
                $skipped[] = 'Row ' . $rowNumber . ': missing name_en.';
                continue;
            }
            $slug = trim((string) ($row['slug'] ?? '')) ?: slugify($nameEn);
            if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
                $skipped[] = 'Row ' . $rowNumber . ': invalid slug.';
                continue;
            }
            $priceRaw = trim((string) ($row['price'] ?? ''));
            $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
            if ($price === false || $price < 0 || $price > 9999999) {
                $skipped[] = 'Row ' . $rowNumber . ': invalid price.';
                continue;
            }
            $categoryId = $defaultCategoryId;
            $categorySlug = strtolower(trim((string) ($row['category_slug'] ?? '')));
            $categoryName = strtolower(trim((string) ($row['category_name'] ?? '')));
            if ($categorySlug !== '' && isset($categoryBySlug[$categorySlug])) $categoryId = $categoryBySlug[$categorySlug];
            elseif ($categoryName !== '' && isset($categoryByName[$categoryName])) $categoryId = $categoryByName[$categoryName];
            elseif (!empty($row['category_id']) && isset($categoryById[(string) $row['category_id']])) $categoryId = $categoryById[(string) $row['category_id']];

            $spiceLevel = strtolower(trim((string) ($row['spice_level'] ?? 'none'))) ?: 'none';
            if (!isset($spiceLevels[$spiceLevel])) $spiceLevel = 'none';
            $status = strtolower(trim((string) ($row['status'] ?? 'active'))) === 'inactive' ? 'inactive' : 'active';
            $sortOrder = max(0, min(9999, (int) ($row['sort_order'] ?? 0)));
            $image = trim((string) ($row['image'] ?? '')) ?: null;

            $parameters = [
                'category_id' => $categoryId,
                'name_en' => $nameEn,
                'name_ar' => trim((string) ($row['name_ar'] ?? '')) ?: null,
                'description_en' => trim((string) ($row['description_en'] ?? '')) ?: null,
                'description_ar' => trim((string) ($row['description_ar'] ?? '')) ?: null,
                'price' => number_format((float) $price, 3, '.', ''),
                'image' => $image,
                'spice_level' => $spiceLevel,
                'is_best_seller' => menu_item_bool_value($row['is_best_seller'] ?? ''),
                'is_chefs_pick' => menu_item_bool_value($row['is_chefs_pick'] ?? ''),
                'is_vegetarian' => menu_item_bool_value($row['is_vegetarian'] ?? ''),
                'is_new' => menu_item_bool_value($row['is_new'] ?? ''),
                'is_spicy' => menu_item_bool_value($row['is_spicy'] ?? ''),
                'include_in_recommended' => menu_item_bool_value($row['include_in_recommended'] ?? ''),
                'include_in_special_offers' => menu_item_bool_value($row['include_in_special_offers'] ?? ''),
                'sort_order' => $sortOrder,
                'status' => $status,
            ];

            $findBySlug->execute(['slug' => $slug]);
            $existing = $findBySlug->fetch();
            if ($existing) {
                if ($image === null) $parameters['image'] = $existing['image'] ?: null;
                $parameters['id'] = (int) $existing['id'];
                $update->execute($parameters);
                $updated++;
            } else {
                $parameters['slug'] = $slug;
                $insert->execute($parameters);
                $created++;
            }
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $exception;
    }

    return ['created' => $created, 'updated' => $updated, 'skipped' => $skipped];
}

function menu_item_export_records(?int $categoryId): array
{
    if ($categoryId) {
        $statement = database()->prepare(
            'SELECT mi.*, mc.name_en AS category_name, mc.slug AS category_slug
             FROM menu_items mi INNER JOIN menu_categories mc ON mc.id = mi.category_id
             WHERE mi.category_id = :category_id
             ORDER BY mc.sort_order ASC, mi.sort_order ASC, mi.id ASC'
        );
        $statement->execute(['category_id' => $categoryId]);
    } else {
        $statement = database()->prepare(
            'SELECT mi.*, mc.name_en AS category_name, mc.slug AS category_slug
             FROM menu_items mi INNER JOIN menu_categories mc ON mc.id = mi.category_id
             ORDER BY mc.sort_order ASC, mi.sort_order ASC, mi.id ASC'
        );
        $statement->execute();
    }
    return $statement->fetchAll();
}

function menu_item_record_export_row(array $record): array
{
    return [
        (int) ($record['category_id'] ?? 0),
        $record['category_slug'] ?? '',
        $record['category_name'] ?? '',
        $record['name_en'] ?? '',
        $record['name_ar'] ?? '',
        $record['slug'] ?? '',
        $record['description_en'] ?? '',
        $record['description_ar'] ?? '',
        isset($record['price']) ? number_format((float) $record['price'], 3, '.', '') : '',
        $record['image'] ?? '',
        $record['spice_level'] ?? 'none',
        (int) ($record['is_best_seller'] ?? 0),
        (int) ($record['is_chefs_pick'] ?? 0),
        (int) ($record['is_vegetarian'] ?? 0),
        (int) ($record['is_new'] ?? 0),
        (int) ($record['is_spicy'] ?? 0),
        (int) ($record['include_in_recommended'] ?? 0),
        (int) ($record['include_in_special_offers'] ?? 0),
        (int) ($record['sort_order'] ?? 0),
        $record['status'] ?? 'active',
    ];
}

function menu_item_export_csv(array $records, string $filename): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'wb');
    fputcsv($output, menu_item_import_columns());
    foreach ($records as $record) fputcsv($output, menu_item_record_export_row($record));
    fclose($output);
    exit;
}

function menu_item_export_excel_xml(array $records, string $filename): void
{
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<?mso-application progid="Excel.Sheet"?>' . "\n";
    echo '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet"><Worksheet ss:Name="Menu Items"><Table>';
    echo '<Row>';
    foreach (menu_item_import_columns() as $column) echo '<Cell><Data ss:Type="String">' . menu_item_xml_escape($column) . '</Data></Cell>';
    echo '</Row>';
    foreach ($records as $record) {
        echo '<Row>';
        foreach (menu_item_record_export_row($record) as $value) echo '<Cell><Data ss:Type="String">' . menu_item_xml_escape($value) . '</Data></Cell>';
        echo '</Row>';
    }
    echo '</Table></Worksheet></Workbook>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['export'])) {
    $export = strtolower((string) $_GET['export']);
    $recordsForExport = menu_item_export_records($filterCategory);
    $stamp = date('Ymd-His');
    if ($export === 'csv') {
        menu_item_export_csv($recordsForExport, 'thaifoon-menu-items-' . $stamp . '.csv');
    } elseif ($export === 'excel') {
        menu_item_export_excel_xml($recordsForExport, 'thaifoon-menu-items-' . $stamp . '.xls');
    } elseif ($export === 'template') {
        menu_item_export_csv([], 'thaifoon-menu-items-template.csv');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');

    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($formAction === 'import') {
        try {
            $rows = menu_item_uploaded_rows($_FILES['menu_import_file'] ?? []);
            $importRecords = menu_item_rows_to_assoc($rows);
            $result = menu_item_import_process($importRecords, $categories, $spiceLevels);
            $message = 'Import complete: ' . (int) $result['created'] . ' created, ' . (int) $result['updated'] . ' updated.';
            if (!empty($result['skipped'])) {
                $message .= ' ' . count($result['skipped']) . ' row(s) skipped: ' . implode(' ', array_slice($result['skipped'], 0, 5));
                if (count($result['skipped']) > 5) $message .= ' ...';
            }
            admin_flash('success', $message);
            redirect('admin/menu-items.php');
        } catch (PDOException $exception) {
            error_log('Menu item import failed: ' . $exception->getMessage());
            $error = $exception->getCode() === '23000'
                ? 'Import failed because one or more slugs conflict with existing data.'
                : 'The menu items could not be imported.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($formAction === 'delete') {
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

        try {
            if (!$id) {
                throw new RuntimeException('The selected menu item is invalid.');
            }

            $find = database()->prepare('SELECT image FROM menu_items WHERE id = :id LIMIT 1');
            $find->execute(['id' => $id]);
            $record = $find->fetch();

            if (!$record) {
                throw new RuntimeException('The selected menu item could not be found.');
            }

            $delete = database()->prepare('DELETE FROM menu_items WHERE id = :id');
            $delete->execute(['id' => $id]);
            delete_uploaded_image($record['image']);
            admin_flash('success', 'Menu item deleted successfully.');
            redirect('admin/menu-items.php');
        } catch (PDOException $exception) {
            error_log('Menu item delete failed: ' . $exception->getMessage());
            $error = 'The menu item could not be deleted.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    } elseif ($formAction === 'save') {
        $showForm = true;
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT) ?: null;
        $priceRaw = trim((string) ($_POST['price'] ?? ''));
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
        $formData = [
            'id' => $id,
            'category_id' => filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT) ?: null,
            'name_en' => trim((string) ($_POST['name_en'] ?? '')),
            'name_ar' => trim((string) ($_POST['name_ar'] ?? '')),
            'slug' => trim((string) ($_POST['slug'] ?? '')),
            'description_en' => trim((string) ($_POST['description_en'] ?? '')),
            'description_ar' => trim((string) ($_POST['description_ar'] ?? '')),
            'price' => $priceRaw,
            'image' => null,
            'spice_level' => (string) ($_POST['spice_level'] ?? 'none'),
            'is_best_seller' => !empty($_POST['is_best_seller']) ? 1 : 0,
            'is_chefs_pick' => !empty($_POST['is_chefs_pick']) ? 1 : 0,
            'is_vegetarian' => !empty($_POST['is_vegetarian']) ? 1 : 0,
            'is_new' => !empty($_POST['is_new']) ? 1 : 0,
            'is_spicy' => !empty($_POST['is_spicy']) ? 1 : 0,
            'include_in_recommended' => !empty($_POST['include_in_recommended']) ? 1 : 0,
            'include_in_special_offers' => !empty($_POST['include_in_special_offers']) ? 1 : 0,
            'sort_order' => max(0, (int) ($_POST['sort_order'] ?? 0)),
            'status' => (string) ($_POST['status'] ?? 'active'),
        ];
        if ($formData['slug'] === '' && $formData['name_en'] !== '') {
            $formData['slug'] = slugify($formData['name_en']);
        }

        if (!in_array((int) $formData['category_id'], $categoryIds, true)) {
            $error = 'Please select a valid category.';
        } elseif ($formData['name_en'] === '') {
            $error = 'Name EN is required.';
        } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $formData['slug'])) {
            $error = 'Slug may contain lowercase letters, numbers, and hyphens only.';
        } elseif ($price === false || $price < 0 || $price > 9999999) {
            $error = 'Please enter a valid price.';
        } elseif (!isset($spiceLevels[$formData['spice_level']])) {
            $error = 'Please select a valid spice level.';
        } elseif ($formData['sort_order'] > 9999) {
            $error = 'Sort order must be between 0 and 9999.';
        } elseif (!in_array($formData['status'], ['active', 'inactive'], true)) {
            $error = 'Please select a valid status.';
        } else {
            $newImage = null;

            try {
                $currentImage = null;

                if ($id) {
                    $find = database()->prepare('SELECT image FROM menu_items WHERE id = :id LIMIT 1');
                    $find->execute(['id' => $id]);
                    $currentImage = $find->fetchColumn();

                    if ($currentImage === false) {
                        throw new RuntimeException('The selected menu item could not be found.');
                    }

                    $currentImage = $currentImage ?: null;
                    $formData['image'] = $currentImage;
                }

                $newImage = upload_image($_FILES['image'] ?? [], 'menu');
                $savedImage = $newImage ?: $currentImage;

                if (!empty($_POST['remove_image']) && !$newImage) {
                    $savedImage = null;
                }

                $parameters = [
                    'category_id' => (int) $formData['category_id'],
                    'name_en' => $formData['name_en'],
                    'name_ar' => $formData['name_ar'] ?: null,
                    'slug' => $formData['slug'],
                    'description_en' => $formData['description_en'] ?: null,
                    'description_ar' => $formData['description_ar'] ?: null,
                    'price' => number_format((float) $price, 3, '.', ''),
                    'image' => $savedImage,
                    'spice_level' => $formData['spice_level'],
                    'is_best_seller' => $formData['is_best_seller'],
                    'is_chefs_pick' => $formData['is_chefs_pick'],
                    'is_vegetarian' => $formData['is_vegetarian'],
                    'is_new' => $formData['is_new'],
                    'is_spicy' => $formData['is_spicy'],
                    'include_in_recommended' => $formData['include_in_recommended'],
                    'include_in_special_offers' => $formData['include_in_special_offers'],
                    'sort_order' => $formData['sort_order'],
                    'status' => $formData['status'],
                ];

                if ($id) {
                    $statement = database()->prepare(
                        'UPDATE menu_items SET category_id = :category_id, name_en = :name_en, name_ar = :name_ar,
                         slug = :slug, description_en = :description_en, description_ar = :description_ar,
                         price = :price, image = :image, spice_level = :spice_level,
                         is_best_seller = :is_best_seller, is_chefs_pick = :is_chefs_pick,
                         is_vegetarian = :is_vegetarian, is_new = :is_new, is_spicy = :is_spicy,
                         include_in_recommended = :include_in_recommended, include_in_special_offers = :include_in_special_offers,
                         sort_order = :sort_order, status = :status WHERE id = :id'
                    );
                    $parameters['id'] = $id;
                } else {
                    $statement = database()->prepare(
                        'INSERT INTO menu_items (
                            category_id, name_en, name_ar, slug, description_en, description_ar, price, image,
                            spice_level, is_best_seller, is_chefs_pick, is_vegetarian, is_new, is_spicy,
                            include_in_recommended, include_in_special_offers, sort_order, status
                         ) VALUES (
                            :category_id, :name_en, :name_ar, :slug, :description_en, :description_ar, :price, :image,
                            :spice_level, :is_best_seller, :is_chefs_pick, :is_vegetarian, :is_new, :is_spicy,
                            :include_in_recommended, :include_in_special_offers, :sort_order, :status
                         )'
                    );
                }

                $statement->execute($parameters);

                if ($newImage && $currentImage) {
                    delete_uploaded_image($currentImage);
                } elseif (!$newImage && !empty($_POST['remove_image']) && $currentImage) {
                    delete_uploaded_image($currentImage);
                }

                admin_flash('success', $id ? 'Menu item updated successfully.' : 'Menu item added successfully.');
                redirect('admin/menu-items.php?category_id=' . (int) $formData['category_id']);
            } catch (PDOException $exception) {
                if ($newImage) {
                    delete_uploaded_image($newImage);
                }

                error_log('Menu item save failed: ' . $exception->getMessage());
                $error = $exception->getCode() === '23000'
                    ? 'That menu item slug already exists.'
                    : 'The menu item could not be saved.';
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
        redirect('admin/menu-items.php');
    }

    $statement = database()->prepare('SELECT * FROM menu_items WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $formData = $statement->fetch() ?: $emptyRecord;

    if (!$formData['id']) {
        admin_flash('error', 'The selected menu item could not be found.');
        redirect('admin/menu-items.php');
    }
}

try {
    if ($filterCategory) {
        $statement = database()->prepare(
            'SELECT menu_items.*, menu_categories.name_en AS category_name
             FROM menu_items
             INNER JOIN menu_categories ON menu_categories.id = menu_items.category_id
             WHERE menu_items.category_id = :category_id
             ORDER BY menu_items.sort_order ASC, menu_items.id ASC'
        );
        $statement->execute(['category_id' => $filterCategory]);
    } else {
        $statement = database()->prepare(
            'SELECT menu_items.*, menu_categories.name_en AS category_name
             FROM menu_items
             INNER JOIN menu_categories ON menu_categories.id = menu_items.category_id
             ORDER BY menu_categories.sort_order ASC, menu_items.sort_order ASC, menu_items.id ASC'
        );
        $statement->execute();
    }

    $records = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log('Menu item list failed: ' . $exception->getMessage());
    $records = [];
    $error = $error ?: 'Menu items are temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Menu Items | <?= e(APP_NAME) ?></title>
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
                <div class="admin-panel-heading"><div><span class="admin-kicker">Menu builder</span><h2><?= $formData['id'] ? 'Edit item' : 'Add item' ?></h2></div><a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-items.php')) ?>">Cancel</a></div>
                <form class="admin-form" method="post" action="<?= e(admin_url('menu-items.php')) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                    <input type="hidden" name="form_action" value="save">
                    <input type="hidden" name="id" value="<?= e($formData['id']) ?>">
                    <div class="admin-form-grid admin-form-grid-3">
                        <label>Category<select name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= (int) $formData['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name_en']) ?></option><?php endforeach; ?></select></label>
                        <label>Slug<input name="slug" value="<?= e($formData['slug']) ?>" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="pad-thai-shrimp" required></label>
                        <label>Price<input type="number" name="price" value="<?= e($formData['price']) ?>" min="0" step="0.001" required></label>
                    </div>
                    <div class="admin-language-grid">
                        <fieldset><legend>English content</legend><label>Name EN<input name="name_en" value="<?= e($formData['name_en']) ?>" required></label><label>Description EN<textarea name="description_en" rows="6"><?= e($formData['description_en']) ?></textarea></label></fieldset>
                        <fieldset dir="rtl"><legend>المحتوى العربي</legend><label>الاسم بالعربية<input name="name_ar" value="<?= e($formData['name_ar']) ?>"></label><label>الوصف بالعربية<textarea name="description_ar" rows="6"><?= e($formData['description_ar']) ?></textarea></label></fieldset>
                    </div>
                    <div class="admin-form-grid admin-form-grid-3">
                        <label>Dish Image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG, or WebP. Maximum 5 MB.</small></label>
                        <label>Spice Level<select name="spice_level"><?php foreach ($spiceLevels as $key => $label): ?><option value="<?= e($key) ?>" <?= $formData['spice_level'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                        <label>Sort Order<input type="number" name="sort_order" value="<?= e($formData['sort_order']) ?>" min="0" max="9999"></label>
                    </div>
                    <?php if ($formData['image']): ?><div class="admin-current-image"><img src="<?= e(url($formData['image'])) ?>" alt="Current menu item image"><label class="admin-checkbox"><input type="checkbox" name="remove_image" value="1"> Remove current image</label></div><?php endif; ?>
                    <div class="admin-form-grid admin-form-grid-3">
                        <label class="admin-checkbox"><input type="checkbox" name="is_best_seller" value="1" <?= $formData['is_best_seller'] ? 'checked' : '' ?>> Best Seller</label>
                        <label class="admin-checkbox"><input type="checkbox" name="is_chefs_pick" value="1" <?= $formData['is_chefs_pick'] ? 'checked' : '' ?>> Chef’s Pick</label>
                        <label class="admin-checkbox"><input type="checkbox" name="is_vegetarian" value="1" <?= $formData['is_vegetarian'] ? 'checked' : '' ?>> Vegetarian</label>
                        <label class="admin-checkbox"><input type="checkbox" name="is_new" value="1" <?= $formData['is_new'] ? 'checked' : '' ?>> New</label>
                        <label class="admin-checkbox"><input type="checkbox" name="is_spicy" value="1" <?= $formData['is_spicy'] ? 'checked' : '' ?>> Spicy</label>
                        <label class="admin-checkbox"><input type="checkbox" name="include_in_recommended" value="1" <?= !empty($formData['include_in_recommended']) ? 'checked' : '' ?>> Also show in Highly Recommended</label>
                        <label class="admin-checkbox"><input type="checkbox" name="include_in_special_offers" value="1" <?= !empty($formData['include_in_special_offers']) ? 'checked' : '' ?>> Also show in ThaiFoon Specials</label>
                        <label>Status<select name="status"><option value="active" <?= $formData['status'] === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $formData['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></label>
                    </div>
                    <div class="admin-form-actions"><a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-items.php')) ?>">Cancel</a><button class="admin-button" type="submit">Save Item</button></div>
                </form>
            </section>
        <?php else: ?>
            <section class="admin-panel">
                <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Menu builder</span><h2>Menu Items</h2><p>Manage dish cards, pricing, badges, spice levels, and images shown on the public menu.</p></div><a class="admin-button" href="<?= e(admin_url('menu-items.php?action=add')) ?>">Add Item</a></div>
                <form class="admin-filter-bar" method="get" action="<?= e(admin_url('menu-items.php')) ?>"><label for="category-filter">Filter by category</label><select id="category-filter" name="category_id"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= $filterCategory === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name_en']) ?></option><?php endforeach; ?></select><button class="admin-button admin-button-outline" type="submit">Filter</button><?php if ($filterCategory): ?><a class="admin-text-link" href="<?= e(admin_url('menu-items.php')) ?>">Clear</a><?php endif; ?></form>
                <div class="admin-import-export-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;margin:1rem 0">
                    <form class="admin-form" method="post" action="<?= e(admin_url('menu-items.php')) ?>" enctype="multipart/form-data" style="margin:0">
                        <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                        <input type="hidden" name="form_action" value="import">
                        <fieldset>
                            <legend>Import Menu Items</legend>
                            <label>CSV or Excel File<input type="file" name="menu_import_file" accept=".csv,.xls,.xml,.xlsx,text/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required><small>Required columns: name_en and price. Use category_slug or category_name to assign categories. Existing items are updated by slug.</small></label>
                            <div class="admin-form-actions"><button class="admin-button" type="submit">Import Items</button></div>
                        </fieldset>
                    </form>
                    <div class="admin-form" style="margin:0">
                        <fieldset>
                            <legend>Export Menu Items</legend>
                            <p class="admin-help">Download the current <?= $filterCategory ? 'filtered' : 'full' ?> menu item list or a blank template for imports.</p>
                            <div class="admin-row-actions">
                                <a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-items.php?export=csv' . ($filterCategory ? '&category_id=' . (int) $filterCategory : ''))) ?>">Export CSV</a>
                                <a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-items.php?export=excel' . ($filterCategory ? '&category_id=' . (int) $filterCategory : ''))) ?>">Export Excel</a>
                                <a class="admin-button admin-button-outline" href="<?= e(admin_url('menu-items.php?export=template')) ?>">Download Template</a>
                            </div>
                        </fieldset>
                    </div>
                </div>
                <div class="admin-table-wrap"><table class="admin-table admin-content-table"><thead><tr><th>Image</th><th>Dish</th><th>Category</th><th>Price</th><th>Spice</th><th>Badges</th><th>Order</th><th>Status</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
                <?php if (!$records): ?><tr><td class="admin-empty-state" colspan="9">No menu items found.</td></tr><?php else: foreach ($records as $record): ?><tr>
                    <td><?php if ($record['image']): ?><img class="admin-table-thumb" src="<?= e(url($record['image'])) ?>" alt=""><?php else: ?><span class="admin-table-placeholder">No image</span><?php endif; ?></td>
                    <td><strong><?= e($record['name_en']) ?></strong><?php if ($record['name_ar']): ?><small dir="rtl"><?= e($record['name_ar']) ?></small><?php endif; ?><small><?= e($record['description_en'] ?: '—') ?></small></td>
                    <td><span class="admin-type-label"><?= e($record['category_name']) ?></span></td>
                    <td><strong><?= e(number_format((float) $record['price'], 2)) ?></strong></td>
                    <td><?= e($spiceLevels[$record['spice_level']] ?? $record['spice_level']) ?></td>
                    <td><div class="admin-row-actions"><?php if ($record['is_best_seller']): ?><span class="admin-badge admin-badge-success">Best Seller</span><?php endif; ?><?php if ($record['is_chefs_pick']): ?><span class="admin-badge admin-badge-info">Chef’s Pick</span><?php endif; ?><?php if ($record['is_vegetarian']): ?><span class="admin-badge admin-badge-success">Vegetarian</span><?php endif; ?><?php if ($record['is_new']): ?><span class="admin-badge admin-badge-warning">New</span><?php endif; ?><?php if ($record['is_spicy']): ?><span class="admin-badge admin-badge-warning">Spicy</span><?php endif; ?><?php if (!empty($record['include_in_recommended'])): ?><span class="admin-badge admin-badge-info">Recommended Category</span><?php endif; ?><?php if (!empty($record['include_in_special_offers'])): ?><span class="admin-badge admin-badge-warning">Specials Category</span><?php endif; ?></div></td>
                    <td><?= number_format((int) $record['sort_order']) ?></td>
                    <td><?= statusBadge($record['status']) ?></td>
                    <td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url('menu-items.php?action=edit&id=' . (int) $record['id'])) ?>">Edit</a><form method="post" action="<?= e(admin_url('menu-items.php')) ?>" data-confirm="Delete this menu item permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $record['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td>
                </tr><?php endforeach; endif; ?></tbody></table></div>
            </section>
        <?php endif; ?>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
