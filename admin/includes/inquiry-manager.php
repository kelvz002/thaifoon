<?php

declare(strict_types=1);

if (!isset($inquiryConfig) || !is_array($inquiryConfig)) {
    throw new RuntimeException('Inquiry manager configuration is missing.');
}

$allowedTables = ['catering_inquiries', 'contact_inquiries', 'franchise_inquiries'];
$table = (string) ($inquiryConfig['table'] ?? '');
$managerFile = (string) ($inquiryConfig['file'] ?? '');
$statuses = (array) ($inquiryConfig['statuses'] ?? []);
$detailFields = (array) ($inquiryConfig['fields'] ?? []);

if (!in_array($table, $allowedTables, true) || !preg_match('/^[a-z-]+\.php$/', $managerFile)) {
    throw new RuntimeException('Inquiry manager configuration is invalid.');
}

$adminPageTitle = (string) $inquiryConfig['title'];
$error = admin_flash('error');
$success = admin_flash('success');
$filterStatus = (string) ($_GET['status'] ?? '');
$action = (string) ($_GET['action'] ?? (isset($_GET['id']) ? 'view' : 'list'));
$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;

if ($filterStatus !== '' && !isset($statuses[$filterStatus])) {
    $filterStatus = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formAction = (string) ($_POST['form_action'] ?? '');
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } elseif (!$id) {
        $error = 'The selected inquiry is invalid.';
    } elseif ($formAction === 'update') {
        $status = (string) ($_POST['status'] ?? '');
        $internalNotes = trim((string) ($_POST['internal_notes'] ?? ''));

        if (!isset($statuses[$status])) {
            $error = 'Please select a valid status.';
        } else {
            try {
                $statement = database()->prepare(
                    "UPDATE `{$table}` SET status = :status, internal_notes = :internal_notes WHERE id = :id"
                );
                $statement->execute([
                    'status' => $status,
                    'internal_notes' => $internalNotes ?: null,
                    'id' => $id,
                ]);

                if ($statement->rowCount() === 0) {
                    $check = database()->prepare("SELECT id FROM `{$table}` WHERE id = :id LIMIT 1");
                    $check->execute(['id' => $id]);
                    if (!$check->fetchColumn()) {
                        throw new RuntimeException('The selected inquiry could not be found.');
                    }
                }

                admin_flash('success', 'Inquiry updated successfully.');
                redirect('admin/' . $managerFile . '?action=view&id=' . $id);
            } catch (PDOException $exception) {
                error_log($table . ' update failed: ' . $exception->getMessage());
                $error = 'The inquiry could not be updated.';
            } catch (RuntimeException $exception) {
                $error = $exception->getMessage();
            }
        }
    } elseif ($formAction === 'delete') {
        try {
            $statement = database()->prepare("DELETE FROM `{$table}` WHERE id = :id");
            $statement->execute(['id' => $id]);

            if ($statement->rowCount() === 0) {
                throw new RuntimeException('The selected inquiry could not be found.');
            }

            admin_flash('success', 'Inquiry deleted successfully.');
            redirect('admin/' . $managerFile);
        } catch (PDOException $exception) {
            error_log($table . ' delete failed: ' . $exception->getMessage());
            $error = 'The inquiry could not be deleted.';
        } catch (RuntimeException $exception) {
            $error = $exception->getMessage();
        }
    }
}

$record = null;

if ($action === 'view') {
    if (!$recordId && isset($_POST['id'])) {
        $recordId = filter_var($_POST['id'], FILTER_VALIDATE_INT) ?: null;
    }

    if (!$recordId) {
        redirect('admin/' . $managerFile);
    }

    try {
        $statement = database()->prepare("SELECT * FROM `{$table}` WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $recordId]);
        $record = $statement->fetch();

        if (!$record) {
            admin_flash('error', 'The selected inquiry could not be found.');
            redirect('admin/' . $managerFile);
        }
    } catch (PDOException $exception) {
        error_log($table . ' view failed: ' . $exception->getMessage());
        $error = 'The inquiry is temporarily unavailable.';
    }
}

try {
    if ($filterStatus !== '') {
        $statement = database()->prepare("SELECT * FROM `{$table}` WHERE status = :status ORDER BY created_at DESC");
        $statement->execute(['status' => $filterStatus]);
    } else {
        $statement = database()->prepare("SELECT * FROM `{$table}` ORDER BY created_at DESC");
        $statement->execute();
    }
    $records = $statement->fetchAll();
} catch (PDOException $exception) {
    error_log($table . ' list failed: ' . $exception->getMessage());
    $records = [];
    $error = $error ?: 'Inquiries are temporarily unavailable.';
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminPageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<?php require dirname(__DIR__) . '/includes/sidebar.php'; ?>
<div class="admin-main">
    <?php require dirname(__DIR__) . '/includes/topbar.php'; ?>
    <main class="admin-content">
        <?php if ($error): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="admin-alert admin-alert-success" role="status"><?= e($success) ?></div><?php endif; ?>

        <?php if ($action === 'view' && $record): ?>
            <section class="admin-panel admin-inquiry-detail">
                <div class="admin-panel-heading">
                    <div><span class="admin-kicker"><?= e($inquiryConfig['singular']) ?></span><h2><?= e($record['name']) ?></h2><p>Received <?= e(date('d M Y, g:i A', strtotime($record['created_at']))) ?></p></div>
                    <a class="admin-button admin-button-outline" href="<?= e(admin_url($managerFile)) ?>">Back to List</a>
                </div>

                <div class="admin-inquiry-layout">
                    <div class="admin-inquiry-information">
                        <dl class="admin-detail-grid">
                            <?php foreach ($detailFields as $field => $label): ?>
                                <div class="<?= in_array($field, ['message'], true) ? 'admin-detail-wide' : '' ?>">
                                    <dt><?= e($label) ?></dt>
                                    <dd>
                                        <?php if ($field === 'email' && $record[$field]): ?><a href="mailto:<?= e($record[$field]) ?>"><?= e($record[$field]) ?></a>
                                        <?php elseif ($field === 'phone' && $record[$field]): ?><a href="tel:<?= e($record[$field]) ?>"><?= e($record[$field]) ?></a>
                                        <?php elseif ($field === 'message'): ?><div class="admin-message-box"><?= nl2br(e($record[$field] ?: 'No message provided.')) ?></div>
                                        <?php elseif ($field === 'event_date' && $record[$field]): ?><?= e(date('d M Y', strtotime($record[$field]))) ?>
                                        <?php else: ?><?= e($record[$field] ?: '—') ?><?php endif; ?>
                                    </dd>
                                </div>
                            <?php endforeach; ?>
                        </dl>
                    </div>

                    <aside class="admin-inquiry-workflow">
                        <form class="admin-form" method="post" action="<?= e(admin_url($managerFile . '?action=view&id=' . (int) $record['id'])) ?>">
                            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                            <input type="hidden" name="form_action" value="update">
                            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                            <label>Status<select name="status"><?php foreach ($statuses as $value => $label): ?><option value="<?= e($value) ?>" <?= $record['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
                            <label>Internal Notes<textarea name="internal_notes" rows="9" placeholder="Visible to administrators only"><?= e($record['internal_notes']) ?></textarea></label>
                            <button class="admin-button" type="submit">Save Changes</button>
                        </form>
                        <form method="post" action="<?= e(admin_url($managerFile)) ?>" data-confirm="Delete this inquiry permanently?">
                            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
                            <input type="hidden" name="form_action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                            <button class="admin-button admin-danger-button" type="submit">Delete Inquiry</button>
                        </form>
                    </aside>
                </div>
            </section>
        <?php else: ?>
            <section class="admin-panel">
                <div class="admin-panel-heading admin-content-heading"><div><span class="admin-kicker">Inbox</span><h2><?= e($adminPageTitle) ?></h2><p>Review incoming requests, update progress, and keep private notes.</p></div><span class="admin-count-pill"><?= number_format(count($records)) ?> records</span></div>
                <form class="admin-filter-bar" method="get" action="<?= e(admin_url($managerFile)) ?>"><label for="status-filter">Filter by status</label><select id="status-filter" name="status"><option value="">All statuses</option><?php foreach ($statuses as $value => $label): ?><option value="<?= e($value) ?>" <?= $filterStatus === $value ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select><button class="admin-button admin-button-outline" type="submit">Filter</button><?php if ($filterStatus): ?><a class="admin-text-link" href="<?= e(admin_url($managerFile)) ?>">Clear</a><?php endif; ?></form>
                <div class="admin-table-wrap"><table class="admin-table admin-inquiry-table"><thead><tr><th>Name</th><th>Contact</th><th><?= e($inquiryConfig['summary_label']) ?></th><th>Status</th><th>Received</th><th><span class="admin-sr-only">Actions</span></th></tr></thead><tbody>
                    <?php if ($records === []): ?><tr><td class="admin-empty-state" colspan="6">No inquiries found.</td></tr>
                    <?php else: foreach ($records as $item): ?><tr><td><strong><?= e($item['name']) ?></strong><?php if (!empty($item['company'])): ?><small><?= e($item['company']) ?></small><?php endif; ?></td><td><a href="mailto:<?= e($item['email']) ?>"><?= e($item['email']) ?></a><?php if ($item['phone']): ?><small><?= e($item['phone']) ?></small><?php endif; ?></td><td><?= e($item[$inquiryConfig['summary_field']] ?: '—') ?></td><td><?= statusBadge($item['status']) ?></td><td><time datetime="<?= e($item['created_at']) ?>"><?= e(date('d M Y', strtotime($item['created_at']))) ?><small><?= e(date('g:i A', strtotime($item['created_at']))) ?></small></time></td><td><div class="admin-row-actions"><a class="admin-row-action" href="<?= e(admin_url($managerFile . '?action=view&id=' . (int) $item['id'])) ?>">View</a><form method="post" action="<?= e(admin_url($managerFile)) ?>" data-confirm="Delete this inquiry permanently?"><input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>"><input type="hidden" name="form_action" value="delete"><input type="hidden" name="id" value="<?= (int) $item['id'] ?>"><button class="admin-row-action admin-row-delete" type="submit">Delete</button></form></div></td></tr><?php endforeach; endif; ?>
                </tbody></table></div>
            </section>
        <?php endif; ?>
    </main>
</div>
<script src="<?= e(admin_url('assets/js/admin.js')) ?>" defer></script>
</body>
</html>
