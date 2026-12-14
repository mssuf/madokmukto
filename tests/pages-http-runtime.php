<?php
declare(strict_types=1);

/**
 * Public Pages authenticated HTTP/MySQL runtime acceptance.
 * Synthetic page content and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('PAGES_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('PAGES_TEST_DB_NAME') ?: 'pages_http_test';
$user = getenv('PAGES_TEST_DB_USER') ?: 'root';
$password = getenv('PAGES_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $name),
    $user,
    $password,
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
    'app_name' => 'Pages HTTP CI',
    'base_url' => 'http://127.0.0.1:18777',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-pages-' . getmypid() . '.log';

try {
    $pdo->exec("CREATE TABLE admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        role ENUM('super_admin','admin','editor','accounts','reviewer') NOT NULL DEFAULT 'reviewer',
        status ENUM('active','disabled') NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL,
        entity_id BIGINT UNSIGNED NULL, details_json JSON NULL,
        ip_address VARCHAR(45) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id),
        CONSTRAINT fk_pages_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE pages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(160) NOT NULL,
        title_bn VARCHAR(255) NOT NULL,
        title_en VARCHAR(255) NULL,
        body_bn MEDIUMTEXT NULL,
        body_en MEDIUMTEXT NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        published_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_pages_slug(slug), KEY idx_pages_status(status,published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-PAGES-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Pages Editor', 'pages-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Pages Accounts', 'pages-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18777', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Pages HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $options = [
            'method' => $post === null ? 'GET' : 'POST',
            'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 12,
            'header' => implode("\r\n", $headers),
        ];
        if ($post !== null) {
            $options['content'] = http_build_query($post);
            $options['header'] .= ($options['header'] !== '' ? "\r\n" : '') . 'Content-Type: application/x-www-form-urlencoded';
        }
        $body = @file_get_contents('http://127.0.0.1:18777/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Pages CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Pages Editor login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/pages.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Admin Pages page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: pages.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18777/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Pages HTTP server did not become ready.');

    $editor = $login('pages-editor@example.invalid');
    $accounts = $login('pages-accounts@example.invalid');
    if ($request('/admin/pages.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Pages route was not redirected.');
    if ($request('/admin/pages.php', $accounts)['status'] !== 403) throw new RuntimeException('Accounts unexpectedly accessed Pages Management.');

    list($page, $token) = $pageWithToken($editor);
    $created = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'slug' => 'ci-runtime-page', 'title_bn' => 'পরীক্ষামূলক তথ্য পেজ',
        'title_en' => 'CI Runtime Page',
        'body_bn' => '<script>alert("x")</script> বাংলা পেজের বিবরণ',
        'body_en' => 'English page content', 'status' => 'published',
    ]);
    $assertSaved($created, 'Page create');
    $pageRow = $pdo->query("SELECT id,slug,title_bn,title_en,status,published_at FROM pages WHERE slug='ci-runtime-page'")->fetch();
    if (!$pageRow || $pageRow['title_bn'] !== 'পরীক্ষামূলক তথ্য পেজ'
        || $pageRow['title_en'] !== 'CI Runtime Page' || $pageRow['status'] !== 'published'
        || empty($pageRow['published_at'])) {
        throw new RuntimeException('Page create did not persist the expected published bilingual record.');
    }
    $pageId = (int) $pageRow['id'];

    $publicPage = $request('/page.php?slug=ci-runtime-page&lang=en');
    if ($publicPage['status'] !== 200 || strpos($publicPage['body'], 'CI Runtime Page') === false
        || strpos($publicPage['body'], 'English page content') === false
        || strpos($publicPage['body'], '<script>alert("x")</script>') !== false) {
        throw new RuntimeException('Published public Page did not render with escaped content.');
    }

    list($page, $token) = $pageWithToken($editor);
    $updated = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $pageId,
        'slug' => 'ci-runtime-page-updated', 'title_bn' => 'পরীক্ষামূলক পেজ সংশোধিত',
        'title_en' => 'CI Runtime Page Updated',
        'body_bn' => 'সংশোধিত বাংলা বিবরণ', 'body_en' => 'Updated English page content',
        'status' => 'published',
    ]);
    $assertSaved($updated, 'Page update');
    $after = $pdo->query('SELECT slug,title_en,body_en,status FROM pages WHERE id=' . $pageId)->fetch();
    if (!$after || $after['slug'] !== 'ci-runtime-page-updated'
        || $after['title_en'] !== 'CI Runtime Page Updated'
        || $after['body_en'] !== 'Updated English page content' || $after['status'] !== 'published') {
        throw new RuntimeException('Page update did not persist slug and bilingual fields.');
    }
    if ($request('/page.php?slug=ci-runtime-page')['status'] !== 404
        || $request('/page.php?slug=ci-runtime-page-updated&lang=en')['status'] !== 200) {
        throw new RuntimeException('Public Page route did not enforce the updated published slug.');
    }

    list($page, $token) = $pageWithToken($editor);
    $invalidSlug = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'slug' => str_repeat('a', 161), 'title_bn' => 'Too Long Slug',
        'body_bn' => 'Invalid', 'status' => 'draft',
    ]);
    if ($invalidSlug['status'] !== 200 || strpos($invalidSlug['body'], 'শিরোনাম, স্লাগ') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() !== 1) {
        throw new RuntimeException('Overlong Page slug was not rejected without persistence.');
    }
    $noCsrf = $request('/admin/pages.php', $editor, [
        'action' => 'save', 'id' => '0', 'slug' => 'csrf-must-fail',
        'title_bn' => 'CSRF Must Fail', 'status' => 'draft',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() !== 1) {
        throw new RuntimeException('Page create accepted a missing CSRF token.');
    }

    // Duplicate slug is rejected by the unique key and leaves the original record intact.
    list($page, $token) = $pageWithToken($editor);
    $duplicate = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'slug' => 'ci-runtime-page-updated', 'title_bn' => 'Duplicate Page',
        'body_bn' => 'Duplicate slug test', 'status' => 'draft',
    ]);
    if ($duplicate['status'] !== 200
        || (int) $pdo->query("SELECT COUNT(*) FROM pages WHERE slug='ci-runtime-page-updated'")->fetchColumn() !== 1) {
        throw new RuntimeException('Duplicate Page slug created a second record.');
    }

    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND entity_type='page' AND entity_id=? AND action IN ('page_created','page_updated')");
    $audit->execute([$editorId, $pageId]);
    if ((int) $audit->fetchColumn() !== 2) throw new RuntimeException('Page create/update audit events were not both persisted.');

    $pdo->exec("CREATE TRIGGER pages_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('page_created','page_updated') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Pages audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $beforeCount = (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn();
    list($page, $token) = $pageWithToken($editor);
    $failed = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'slug' => 'rollback-page', 'title_bn' => 'Rollback Page', 'status' => 'draft',
    ]);
    if ($failed['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM pages')->fetchColumn() !== $beforeCount
        || (int) $pdo->query("SELECT COUNT(*) FROM pages WHERE slug='rollback-page'")->fetchColumn() !== 0) {
        throw new RuntimeException('Page create was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER pages_force_audit_failure');
    $triggerCreated = false;

    list($page, $token) = $pageWithToken($editor);
    $archived = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $pageId,
        'slug' => 'ci-runtime-page-updated', 'title_bn' => 'পরীক্ষামূলক পেজ সংশোধিত',
        'title_en' => 'CI Runtime Page Updated', 'body_bn' => 'সংশোধিত বাংলা বিবরণ',
        'body_en' => 'Updated English page content', 'status' => 'archived',
    ]);
    $assertSaved($archived, 'Page archive');
    if ($request('/page.php?slug=ci-runtime-page-updated')['status'] !== 404) {
        throw new RuntimeException('Archived Page remained publicly accessible.');
    }
    list($page, $token) = $pageWithToken($editor);
    $deleted = $request('/admin/pages.php', $editor, [
        'csrf' => $token, 'action' => 'delete', 'id' => (string) $pageId,
    ]);
    $assertSaved($deleted, 'Page delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM pages WHERE id=' . $pageId)->fetchColumn() !== 0) {
        throw new RuntimeException('Page delete did not remove the synthetic record.');
    }

    echo "PASS: Public Pages authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, bilingual CRUD, public rendering, slug validation/uniqueness, draft/archive visibility, CSRF, audit and rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS pages_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
