<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

admin_start_secure_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(!empty($_SESSION['admin_user_id']) ? 'admin/index.php' : 'admin/login.php');
}

if (!admin_csrf_is_valid($_POST['csrf_token'] ?? null)) {
    admin_flash('error', 'The logout request could not be verified.');
    redirect('admin/index.php');
}

admin_destroy_session();
redirect('admin/login.php?logged_out=1');
