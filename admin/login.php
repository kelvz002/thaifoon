<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once dirname(__DIR__) . '/config/database.php';

admin_start_secure_session();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!empty($_SESSION['admin_user_id'])) {
    redirect('admin/index.php');
}

$error = admin_flash('error');
$success = isset($_GET['logged_out']) ? 'You have been signed out securely.' : null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');

    if (!admin_csrf_is_valid($token)) {
        $error = 'Your session expired. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter your email address and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (($retryAfter = admin_login_retry_after($email)) > 0) {
        header('Retry-After: ' . $retryAfter);
        $error = 'Too many sign-in attempts. Please wait a few minutes and try again.';
    } else {
        try {
            $statement = database()->prepare(
                'SELECT id, name, email, password, role, status
                 FROM admin_users
                 WHERE email = :email
                 LIMIT 1'
            );
            $statement->execute(['email' => $email]);
            $adminUser = $statement->fetch();

            if (
                $adminUser
                && $adminUser['status'] === 'active'
                && password_verify($password, $adminUser['password'])
            ) {
                admin_clear_login_failures($email);
                session_regenerate_id(true);
                $_SESSION['admin_user_id'] = (int) $adminUser['id'];
                $_SESSION['admin_name'] = $adminUser['name'];
                $_SESSION['admin_email'] = $adminUser['email'];
                $_SESSION['admin_role'] = $adminUser['role'];
                $_SESSION['admin_last_activity'] = time();
                $_SESSION['admin_session_started'] = time();
                $_SESSION['admin_session_rotated_at'] = time();
                $_SESSION['admin_user_agent'] = admin_user_agent_hash();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['csrf_token_issued_at'] = time();
                redirect('admin/index.php');
            }

            admin_record_login_failure($email);
            usleep(350000);
            $error = 'The email or password is incorrect, or the account is unavailable.';
        } catch (PDOException $exception) {
            error_log('Admin login failed: ' . $exception->getMessage());
            admin_record_login_failure($email);
            usleep(350000);
            $error = 'We could not sign you in right now. Please try again shortly.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(admin_url('assets/css/admin.css')) ?>">
</head>
<body class="admin-login-page">
<main class="admin-login-shell">
    <section class="admin-login-card" aria-labelledby="login-title">
        <a class="admin-login-logo" href="<?= e(url('index.php')) ?>" aria-label="Return to ThaiFoon website">
            <img src="<?= e(asset('images/logo/thaifoon-logo.png')) ?>" alt="ThaiFoon by Warinda">
        </a>
        <div class="admin-login-heading">
            <span class="admin-kicker">Restaurant management</span>
            <h1 id="login-title">Welcome back</h1>
            <p>Sign in to manage ThaiFoon content.</p>
        </div>

        <?php if ($error): ?><div class="admin-alert admin-alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="admin-alert admin-alert-success" role="status"><?= e($success) ?></div><?php endif; ?>

        <form method="post" action="<?= e(admin_url('login.php')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e(admin_csrf_token()) ?>">
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="username" inputmode="email" required autofocus>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button class="admin-button admin-login-submit" type="submit">Sign in</button>
        </form>
        <p class="admin-login-help">Authorized ThaiFoon team members only.</p>
    </section>
</main>
</body>
</html>
