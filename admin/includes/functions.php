<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/config/database.php';

const ADMIN_SESSION_IDLE_TIMEOUT = 7200;
const ADMIN_SESSION_ABSOLUTE_TIMEOUT = 28800;
const ADMIN_SESSION_ROTATION_INTERVAL = 900;
const ADMIN_LOGIN_MAX_ATTEMPTS = 5;
const ADMIN_LOGIN_WINDOW = 900;

function admin_is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function admin_start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $sitePath = (string) (parse_url(SITE_URL, PHP_URL_PATH) ?: '');
    $cookiePath = rtrim($sitePath, '/') . '/admin';

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.gc_maxlifetime', (string) ADMIN_SESSION_ABSOLUTE_TIMEOUT);
    ini_set('session.sid_length', '48');
    ini_set('session.sid_bits_per_character', '6');

    session_name('thaifoon_admin');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => admin_is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function admin_destroy_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        admin_start_secure_session();
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

function admin_csrf_token(): string
{
    admin_start_secure_session();
    $issuedAt = (int) ($_SESSION['csrf_token_issued_at'] ?? 0);
    if (empty($_SESSION['csrf_token']) || $issuedAt < (time() - 3600)) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_issued_at'] = time();
    }

    return $_SESSION['csrf_token'];
}

function admin_csrf_is_valid(?string $token): bool
{
    admin_start_secure_session();
    return is_string($token)
        && strlen($token) === 64
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function admin_require_valid_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    if (admin_csrf_is_valid(is_scalar($_POST['csrf_token'] ?? null) ? (string) $_POST['csrf_token'] : null)) return;

    admin_flash('error', 'Your session expired. Please try again.');
    $page = current_page();
    redirect('admin/' . (preg_match('/^[a-z0-9-]+\.php$/', $page) ? $page : 'index.php'), 303);
}

function admin_user_agent_hash(): string
{
    return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));
}

function admin_login_rate_key(string $email): string
{
    $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP) ?: 'unknown';
    return hash('sha256', $ip . '|' . strtolower(trim($email)));
}

function admin_login_rate_file(string $email): string
{
    $directory = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'thaifoon-login-rate';
    if (!is_dir($directory)) @mkdir($directory, 0700, true);
    return $directory . DIRECTORY_SEPARATOR . admin_login_rate_key($email) . '.json';
}

function admin_login_rate_attempts(string $email, bool $recordFailure = false, bool $clear = false): array
{
    admin_start_secure_session();
    $now = time();
    $sessionKey = admin_login_rate_key($email);
    $attempts = array_values(array_filter(
        (array) ($_SESSION['_login_attempts'][$sessionKey] ?? []),
        static fn(mixed $attempt): bool => is_int($attempt) && $attempt > ($now - ADMIN_LOGIN_WINDOW)
    ));

    $path = admin_login_rate_file($email);
    $handle = @fopen($path, 'c+');
    if (is_resource($handle) && flock($handle, LOCK_EX)) {
        rewind($handle);
        $stored = json_decode((string) stream_get_contents($handle), true);
        if (is_array($stored)) {
            $attempts = array_values(array_filter(
                $stored,
                static fn(mixed $attempt): bool => is_int($attempt) && $attempt > ($now - ADMIN_LOGIN_WINDOW)
            ));
        }
        if ($clear) $attempts = [];
        elseif ($recordFailure) $attempts[] = $now;
        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($attempts, JSON_THROW_ON_ERROR));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);
        if ($clear) @unlink($path);
    } else {
        if (is_resource($handle)) fclose($handle);
        if ($clear) $attempts = [];
        elseif ($recordFailure) $attempts[] = $now;
    }

    $_SESSION['_login_attempts'][$sessionKey] = $attempts;
    return $attempts;
}

function admin_login_retry_after(string $email): int
{
    $attempts = admin_login_rate_attempts($email);
    if (count($attempts) < ADMIN_LOGIN_MAX_ATTEMPTS) return 0;
    return max(1, ADMIN_LOGIN_WINDOW - (time() - min($attempts)));
}

function admin_record_login_failure(string $email): void
{
    admin_login_rate_attempts($email, true);
}

function admin_clear_login_failures(string $email): void
{
    admin_login_rate_attempts($email, false, true);
}

function admin_url(string $path = ''): string
{
    return url('admin' . ($path !== '' ? '/' . ltrim($path, '/') : ''));
}

function adminRoles(): array
{
    return [
        'super_admin' => 'Super Admin',
        'content_manager' => 'Content Manager',
        'menu_manager' => 'Menu Manager',
        'branch_manager' => 'Branch Manager',
        'inquiry_manager' => 'Inquiry Manager',
    ];
}

function adminRolePermissions(): array
{
    return [
        'super_admin' => ['*'],
        'content_manager' => ['dashboard','page_content','icons','navigation','gallery','catering_packages','seo','settings'],
        'menu_manager' => ['dashboard','menu_categories','menu_items','noodle_options','offers','icons','navigation'],
        'branch_manager' => ['dashboard','branches'],
        'inquiry_manager' => ['dashboard','catering_inquiries','contact_inquiries','franchise_inquiries'],
        'admin' => ['dashboard','page_content','icons','gallery','catering_packages','seo','settings'],
        'editor' => ['dashboard','page_content','icons','gallery','seo'],
    ];
}

function adminCan(string $permission): bool
{
    $role = (string) ($_SESSION['admin_role'] ?? '');
    $permissions = adminRolePermissions()[$role] ?? [];

    return in_array('*', $permissions, true) || in_array($permission, $permissions, true);
}

function admin_flash(string $key, ?string $message = null): ?string
{
    admin_start_secure_session();

    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }

    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);

    return $value;
}

function getCount(string $table, array $conditions = []): int
{
    $allowedColumns = [
        'admin_users' => ['status', 'role'],
        'pages' => ['status'],
        'page_sections' => ['status', 'page_key'],
        'menu_categories' => ['status'],
        'menu_items' => ['status', 'category_id'],
        'noodle_options' => ['status', 'option_type'],
        'branches' => ['status'],
        'offers' => ['status'],
        'catering_packages' => ['status'],
        'catering_inquiries' => ['status'],
        'contact_inquiries' => ['status'],
        'gallery' => ['status', 'category'],
        'franchise_inquiries' => ['status'],
    ];

    if (!isset($allowedColumns[$table])) {
        throw new InvalidArgumentException('Unsupported count table.');
    }

    $where = [];
    $parameters = [];

    foreach ($conditions as $column => $value) {
        if (!in_array($column, $allowedColumns[$table], true)) {
            throw new InvalidArgumentException('Unsupported count condition.');
        }

        $placeholder = 'condition_' . count($parameters);
        $where[] = sprintf('`%s` = :%s', $column, $placeholder);
        $parameters[$placeholder] = $value;
    }

    $sql = sprintf('SELECT COUNT(*) FROM `%s`', $table);

    if ($where !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $statement = database()->prepare($sql);
    $statement->execute($parameters);

    return (int) $statement->fetchColumn();
}

function adminActiveNav(string|array $pages): string
{
    $page = current_page();

    if ($page === 'admin') {
        $page = 'index.php';
    }

    return in_array($page, (array) $pages, true) ? 'is-active' : '';
}

function statusBadge(string $status): string
{
    $normalized = strtolower(trim($status));
    $styles = [
        'active' => 'success',
        'published' => 'success',
        'resolved' => 'success',
        'new' => 'info',
        'contacted' => 'warning',
        'quoted' => 'info',
        'confirmed' => 'success',
        'read' => 'warning',
        'replied' => 'success',
        'qualified' => 'success',
        'in_progress' => 'warning',
        'draft' => 'warning',
        'inactive' => 'muted',
        'closed' => 'muted',
    ];
    $style = $styles[$normalized] ?? 'muted';
    $label = ucwords(str_replace('_', ' ', $normalized));

    return '<span class="admin-badge admin-badge-' . e($style) . '">' . e($label) . '</span>';
}

function ensureNavigationManagementSchema(): void
{
    database()->exec("
        CREATE TABLE IF NOT EXISTS navigation_menus (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            menu_key VARCHAR(100) NOT NULL,
            name VARCHAR(190) NOT NULL,
            description TEXT NULL,
            status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_navigation_menus_key (menu_key),
            KEY idx_navigation_menus_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
    database()->exec("
        CREATE TABLE IF NOT EXISTS navigation_items (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            menu_id BIGINT UNSIGNED NOT NULL,
            parent_id BIGINT UNSIGNED NULL,
            label_en VARCHAR(190) NOT NULL,
            label_ar VARCHAR(190) NULL,
            url VARCHAR(500) NULL,
            page_key VARCHAR(100) NULL,
            target ENUM('_self', '_blank') NOT NULL DEFAULT '_self',
            icon VARCHAR(255) NULL,
            css_class VARCHAR(190) NULL,
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_navigation_items_menu (menu_id, status, sort_order),
            KEY idx_navigation_items_parent (parent_id),
            CONSTRAINT fk_navigation_items_menu FOREIGN KEY (menu_id) REFERENCES navigation_menus (id) ON DELETE CASCADE,
            CONSTRAINT fk_navigation_items_parent FOREIGN KEY (parent_id) REFERENCES navigation_items (id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $menuStatement = database()->prepare(
        'INSERT INTO navigation_menus (menu_key, name, description, status)
         VALUES (:menu_key, :name, :description, :status)
         ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), status = VALUES(status)'
    );
    foreach (navigation_default_menus() as $menuKey => $menu) {
        $menuStatement->execute([
            'menu_key' => $menuKey,
            'name' => $menu['name'],
            'description' => $menu['description'],
            'status' => 'active',
        ]);
    }

    $menuIds = [];
    $menus = database()->query('SELECT id, menu_key FROM navigation_menus')->fetchAll();
    foreach ($menus as $menu) {
        $menuIds[(string) $menu['menu_key']] = (int) $menu['id'];
    }

    $exists = database()->prepare(
        'SELECT COUNT(*) FROM navigation_items WHERE menu_id = :menu_id AND label_en = :label_en AND COALESCE(url, "") = :url'
    );
    $insert = database()->prepare(
        'INSERT INTO navigation_items (menu_id, label_en, label_ar, url, page_key, target, icon, css_class, sort_order, status)
         VALUES (:menu_id, :label_en, :label_ar, :url, :page_key, :target, :icon, :css_class, :sort_order, :status)'
    );

    foreach (array_keys(navigation_default_menus()) as $menuKey) {
        $menuId = $menuIds[$menuKey] ?? 0;
        if ($menuId < 1) continue;
        foreach (navigation_default_items($menuKey) as $item) {
            $url = (string) ($item['url'] ?? '');
            $exists->execute(['menu_id' => $menuId, 'label_en' => $item['label_en'], 'url' => $url]);
            if ((int) $exists->fetchColumn() > 0) continue;
            $insert->execute([
                'menu_id' => $menuId,
                'label_en' => $item['label_en'],
                'label_ar' => $item['label_ar'] ?: null,
                'url' => $url !== '' ? $url : null,
                'page_key' => $item['page_key'] ?: null,
                'target' => $item['target'] ?? '_self',
                'icon' => $item['icon'] ?: null,
                'css_class' => $item['css_class'] ?: null,
                'sort_order' => (int) $item['sort_order'],
                'status' => $item['status'] ?? 'active',
            ]);
        }
    }
}

function getRecentInquiries(int $limit = 8): array
{
    $limit = max(1, min($limit, 25));
    $sql = "
        SELECT 'Contact' AS inquiry_type, id, name, email, phone, status, created_at,
               'contact-inquiries.php' AS detail_page
        FROM contact_inquiries
        UNION ALL
        SELECT 'Catering' AS inquiry_type, id, name, email, phone, status, created_at,
               'catering-inquiries.php' AS detail_page
        FROM catering_inquiries
        UNION ALL
        SELECT 'Franchise' AS inquiry_type, id, name, email, phone, status, created_at,
               'franchise-inquiries.php' AS detail_page
        FROM franchise_inquiries
        ORDER BY created_at DESC
        LIMIT {$limit}
    ";
    $statement = database()->prepare($sql);
    $statement->execute();

    return $statement->fetchAll();
}
