<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

admin_start_secure_session();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (empty($_SESSION['admin_user_id'])) {
    admin_flash('error', 'Please sign in to access the dashboard.');
    redirect('admin/login.php');
}

$lastActivity = (int) ($_SESSION['admin_last_activity'] ?? 0);
$sessionStarted = (int) ($_SESSION['admin_session_started'] ?? 0);
$expectedAgent = (string) ($_SESSION['admin_user_agent'] ?? '');

if (($lastActivity > 0 && (time() - $lastActivity) > ADMIN_SESSION_IDLE_TIMEOUT)
    || ($sessionStarted > 0 && (time() - $sessionStarted) > ADMIN_SESSION_ABSOLUTE_TIMEOUT)
    || ($expectedAgent !== '' && !hash_equals($expectedAgent, admin_user_agent_hash()))) {
    admin_destroy_session();
    admin_start_secure_session();
    admin_flash('error', 'Your session expired. Please sign in again.');
    redirect('admin/login.php');
}

try {
    $statement = database()->prepare(
        'SELECT id, name, email, role, status
         FROM admin_users
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute(['id' => (int) $_SESSION['admin_user_id']]);
    $adminUser = $statement->fetch();
} catch (PDOException $exception) {
    error_log('Admin authentication check failed: ' . $exception->getMessage());
    admin_destroy_session();
    admin_start_secure_session();
    admin_flash('error', 'We could not verify your session. Please sign in again.');
    redirect('admin/login.php');
}

if (!$adminUser || $adminUser['status'] !== 'active') {
    admin_destroy_session();
    admin_start_secure_session();
    admin_flash('error', 'Your account is unavailable. Please contact an administrator.');
    redirect('admin/login.php');
}

$_SESSION['admin_name'] = $adminUser['name'];
$_SESSION['admin_email'] = $adminUser['email'];
$_SESSION['admin_role'] = $adminUser['role'];
$_SESSION['admin_last_activity'] = time();
$_SESSION['admin_session_started'] = $sessionStarted > 0 ? $sessionStarted : time();
$_SESSION['admin_user_agent'] = $expectedAgent !== '' ? $expectedAgent : admin_user_agent_hash();

$lastRotation = (int) ($_SESSION['admin_session_rotated_at'] ?? 0);
if ($lastRotation < (time() - ADMIN_SESSION_ROTATION_INTERVAL)) {
    session_regenerate_id(true);
    $_SESSION['admin_session_rotated_at'] = time();
}

$routePermissions = [
    'index.php' => 'dashboard',
    'navigation.php' => 'navigation',
    'navigation-items.php' => 'navigation',
    'icons.php' => 'icons',
    'page-content.php' => 'page_content',
    'edit-page.php' => 'page_content',
    'menu-categories.php' => 'menu_categories',
    'menu-items.php' => 'menu_items',
    'noodle-options.php' => 'noodle_options',
    'branches.php' => 'branches',
    'offers.php' => 'offers',
    'catering-packages.php' => 'catering_packages',
    'catering-inquiries.php' => 'catering_inquiries',
    'contact-inquiries.php' => 'contact_inquiries',
    'gallery.php' => 'gallery',
    'franchise-inquiries.php' => 'franchise_inquiries',
    'seo.php' => 'seo',
    'settings.php' => 'settings',
    'admin-users.php' => 'admin_users',
];
$currentAdminPage = current_page();

if (isset($routePermissions[$currentAdminPage]) && !adminCan($routePermissions[$currentAdminPage])) {
    render_approved_error(403);
}

admin_require_valid_csrf();
