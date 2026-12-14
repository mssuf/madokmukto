<?php
declare(strict_types=1);

/**
 * Authenticated HTTP/MySQL acceptance for Header/Footer Menu Management.
 * Uses only a disposable CI database and synthetic Admin accounts.
 */
$root = dirname(__DIR__);
$host = getenv('SITE_MENU_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('SITE_MENU_TEST_DB_PORT') ?: '3306';
$name = getenv('SITE_MENU_TEST_DB_NAME') ?: 'site_menu_http_test';
$dbUser = getenv('SITE_MENU_TEST_DB_USER') ?: 'root';
$dbPassword = getenv('SITE_MENU_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
    $dbUser,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
$createdConfigDir = false;
if (!is_dir($configDir)) {
    if (!mkdir($configDir, 0755, true) && !is_dir($configDir)) throw new RuntimeException('Could not create isolated CI config directory.');
    $createdConfigDir = true;
}
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Site Menu HTTP CI',
    'base_url' => 'http://127.0.0.1:18770',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $dbUser, 'password' => $dbPassword, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-site-menu-' . getmypid() . '.log';
try {
    $pdo->exec("CREATE TABLE admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        role ENUM('super_admin','admin','editor','accounts','reviewer') NOT NULL DEFAULT 'reviewer',
        status ENUM('active','disabled') NOT NULL DEFAULT 'active', last_login_at DATETIME NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
        details_json JSON NULL, ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migration = file_get_contents($root . '/database/migrations/025_site_menu_management.sql');
    if (!is_string($migration) || trim($migration) === '') throw new RuntimeException('Migration 025 is unavailable.');
    $statements = array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $migration))));
    foreach ($statements as $statement) $pdo->exec($statement);
    $seedCount = (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn();
    foreach ($statements as $statement) $pdo->exec($statement);
    $replayCount = (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn();
    if ($seedCount < 10 || $replayCount !== $seedCount) throw new RuntimeException('Migration 025 replay duplicated or omitted seeded menu records.');

    $password = 'CI-Menu-' . bin2hex(random_bytes(18));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Site Menu Admin', 'menu-admin@example.invalid', $hash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Site Menu Editor', 'menu-editor@example.invalid', $hash, 'editor', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18770', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Site Menu HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = [
            'method' => $post === null ? 'GET' : 'POST',
            'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 10,
            'header' => implode("\r\n", $headers),
        ];
        if ($post !== null) {
            $body = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '')
                . 'Content-Type: application/x-www-form-urlencoded' . "\r\n" . 'Content-Length: ' . strlen($body);
            $options['content'] = $body;
        }
        $body = @file_get_contents('http://127.0.0.1:18770/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $nextCookies = $cookies;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                if ($match[2] === '') unset($nextCookies[$match[1]]);
                else $nextCookies[$match[1]] = $match[2];
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Site Menu CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $password): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], ['csrf' => $csrf($page['body']), 'email' => $email, 'password' => $password]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Site Menu login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $assertPostSuccess = static function (array $response, string $label): void {
        if ($response['status'] !== 200 || strpos($response['body'], 'site-menu-alert success') === false) {
            throw new RuntimeException($label . ' did not render its success state: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 1200));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18770/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Site Menu HTTP server did not become ready.');

    $admin = $login('menu-admin@example.invalid');
    $editor = $login('menu-editor@example.invalid');
    if ($request('/admin/site-menu.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Site Menu route was not redirected.');
    if ($request('/admin/site-menu.php', $editor)['status'] !== 403) throw new RuntimeException('Editor unexpectedly accessed Website Navigation Management.');
    $page = $request('/admin/site-menu.php', $admin);
    if ($page['status'] !== 200 || strpos($page['body'], 'Header / Footer Menu Management') === false) {
        throw new RuntimeException('Authorized Admin could not load Site Menu Management: HTTP ' . $page['status']);
    }

    // Add a valid header link and verify persistence/audit.
    $added = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'add', 'menu_location' => 'header',
        'label_bn' => 'পরীক্ষামূলক লিংক', 'label_en' => 'Runtime Test Link',
        'href' => 'runtime-test.php', 'sort_order' => '125',
    ]);
    $assertPostSuccess($added, 'Site Menu add');
    $item = $pdo->query("SELECT id,menu_location,label_bn,label_en,href,sort_order,is_active,is_cta FROM site_menu_items WHERE href='runtime-test.php'")->fetch();
    if (!$item || $item['menu_location'] !== 'header' || $item['label_bn'] !== 'পরীক্ষামূলক লিংক'
        || $item['label_en'] !== 'Runtime Test Link' || (int) $item['sort_order'] !== 125) {
        throw new RuntimeException('Site Menu add did not persist all expected fields.');
    }
    $itemId = (int) $item['id'];
    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND action='site_menu_item_created' AND entity_type='site_menu_items' AND entity_id=?");
    $audit->execute([$adminId, $itemId]);
    if ((int) $audit->fetchColumn() !== 1) throw new RuntimeException('Site Menu create audit event was not persisted.');

    // Reject unsafe href and invalid location without inserting a row.
    $before = (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn();
    $page = $request('/admin/site-menu.php', $admin);
    $invalid = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'add', 'menu_location' => 'header',
        'label_bn' => 'Unsafe Link', 'label_en' => 'Unsafe Link', 'href' => 'javascript:alert(1)', 'sort_order' => '126',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'নিরাপদ লিংক সঠিক নয়') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn() !== $before) {
        throw new RuntimeException('Unsafe javascript: href was not rejected without persistence.');
    }
    $page = $request('/admin/site-menu.php', $admin);
    $invalidLocation = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'add', 'menu_location' => 'sidebar',
        'label_bn' => 'Invalid Location', 'label_en' => 'Invalid Location', 'href' => 'safe.php', 'sort_order' => '127',
    ]);
    if ($invalidLocation['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn() !== $before) {
        throw new RuntimeException('Invalid menu location was not rejected without persistence.');
    }

    // Update an existing row, order, visibility and CTA flag in one audited save.
    $page = $request('/admin/site-menu.php', $admin);
    $saved = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'save',
        'items' => [
            (string) $itemId => [
                'label_bn' => 'পরীক্ষিত লিংক', 'label_en' => 'Verified Link', 'href' => 'verified-link.php',
                'sort_order' => '130', 'menu_location' => 'header', 'is_active' => '1', 'is_cta' => '1',
            ],
        ],
    ]);
    $assertPostSuccess($saved, 'Site Menu save');
    $updated = $pdo->query('SELECT label_bn,label_en,href,sort_order,is_active,is_cta FROM site_menu_items WHERE id=' . $itemId)->fetch();
    if (!$updated || $updated['label_bn'] !== 'পরীক্ষিত লিংক' || $updated['label_en'] !== 'Verified Link'
        || $updated['href'] !== 'verified-link.php' || (int) $updated['sort_order'] !== 130
        || (int) $updated['is_active'] !== 1 || (int) $updated['is_cta'] !== 1) {
        throw new RuntimeException('Site Menu save did not persist bilingual labels, URL, order, visibility and CTA.');
    }
    $auditUpdate = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND action='site_menu_updated' AND entity_type='site_menu_items'");
    $auditUpdate->execute([$adminId]);
    if ((int) $auditUpdate->fetchColumn() !== 1) throw new RuntimeException('Site Menu save audit event was not persisted.');

    // Missing CSRF must not change a menu record.
    $noCsrf = $request('/admin/site-menu.php', $admin, [
        'action' => 'add', 'menu_location' => 'footer', 'label_bn' => 'No CSRF', 'label_en' => 'No CSRF',
        'href' => 'no-csrf.php', 'sort_order' => '140',
    ]);
    $noCsrfCount = (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn();
    $noCsrfMessageFound = strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') !== false;
    if ($noCsrf['status'] !== 200 || !$noCsrfMessageFound || $noCsrfCount !== $before) {
        throw new RuntimeException('Site Menu missing-CSRF check failed: HTTP ' . $noCsrf['status']
            . '; expected-message=' . ($noCsrfMessageFound ? 'yes' : 'no')
            . '; rows-before=' . $before . '; rows-after=' . $noCsrfCount
            . '; response=' . substr(strip_tags($noCsrf['body']), 0, 900));
    }

    // A later invalid row must roll back an earlier valid update in the same batch.
    $page = $request('/admin/site-menu.php', $admin);
    $validFooter = $pdo->query("SELECT id FROM site_menu_items WHERE menu_location='footer' ORDER BY id LIMIT 1")->fetchColumn();
    if (!$validFooter) throw new RuntimeException('Migration 025 did not seed a Footer menu record.');
    $footerBefore = $pdo->query('SELECT label_en FROM site_menu_items WHERE id=' . (int) $validFooter)->fetchColumn();
    $batch = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'save',
        'items' => [
            (string) $itemId => [
                'label_bn' => 'Should Roll Back', 'label_en' => 'Should Roll Back',
                'href' => 'rollback-link.php', 'sort_order' => '131', 'menu_location' => 'header', 'is_active' => '1',
            ],
            '99999999' => [
                'label_bn' => 'Invalid Row', 'label_en' => 'Invalid Row', 'href' => 'javascript:bad()',
                'sort_order' => '1', 'menu_location' => 'footer', 'is_active' => '1',
            ],
        ],
    ]);
    if ($batch['status'] !== 200 || strpos($batch['body'], 'সঠিক নয়') === false) {
        throw new RuntimeException('Invalid mixed Site Menu batch was not rejected.');
    }
    $rollbackLabel = $pdo->query('SELECT label_en FROM site_menu_items WHERE id=' . $itemId)->fetchColumn();
    $footerAfter = $pdo->query('SELECT label_en FROM site_menu_items WHERE id=' . (int) $validFooter)->fetchColumn();
    if ($rollbackLabel !== 'Verified Link' || $footerAfter !== $footerBefore) {
        throw new RuntimeException('Site Menu batch validation did not preserve transaction atomicity.');
    }

    // Force audit insert failure; the preceding menu mutation must roll back.
    $pdo->exec("CREATE TRIGGER mv_site_menu_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action = 'site_menu_item_created' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $countBeforeAuditFailure = (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn();
    $page = $request('/admin/site-menu.php', $admin);
    $failedAudit = $request('/admin/site-menu.php', $admin, [
        'csrf' => $csrf($page['body']), 'action' => 'add', 'menu_location' => 'footer',
        'label_bn' => 'Audit Rollback', 'label_en' => 'Audit Rollback',
        'href' => 'audit-rollback.php', 'sort_order' => '150',
    ]);
    if ($failedAudit['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM site_menu_items')->fetchColumn() !== $countBeforeAuditFailure
        || (int) $pdo->query("SELECT COUNT(*) FROM site_menu_items WHERE href='audit-rollback.php'")->fetchColumn() !== 0) {
        throw new RuntimeException('Site Menu mutation was not rolled back when its required audit insert failed.');
    }
    $pdo->exec('DROP TRIGGER mv_site_menu_audit_failure');
    $triggerCreated = false;

    // Public homepage must read active DB menu items while preserving inactive records in Admin.
    // Request English explicitly because the public homepage defaults to Bangla.
    $homepage = $request('/?lang=en', []);
    if ($homepage['status'] !== 200 || strpos($homepage['body'], 'Verified Link') === false) {
        $menuHrefFound = strpos($homepage['body'], 'verified-link.php') !== false;
        $navStart = strpos($homepage['body'], '<nav');
        $navExcerpt = $navStart === false ? substr(strip_tags($homepage['body']), 0, 1200) : substr($homepage['body'], $navStart, 1800);
        throw new RuntimeException('Public homepage did not render the active DB-managed menu item: HTTP ' . $homepage['status']
            . '; href-found=' . ($menuHrefFound ? 'yes' : 'no') . '; body-bytes=' . strlen($homepage['body'])
            . '; nav=' . substr(strip_tags($navExcerpt), 0, 1200));
    }
    $page = $request('/admin/site-menu.php', $admin);
    if ($page['status'] !== 200 || strpos($page['body'], 'Verified Link') === false) {
        throw new RuntimeException('Inactive/active Admin menu records were not retained for management.');
    }

    echo "PASS: Site Menu authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, CSRF, add/save, bilingual values, safe URL validation, ordering, visibility, CTA, audit, migration replay and rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS mv_site_menu_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
