<?php
declare(strict_types=1);

/**
 * Notices authenticated HTTP/MySQL runtime acceptance.
 * Synthetic announcement records and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('NOTICES_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('NOTICES_TEST_DB_NAME') ?: 'notices_http_test';
$user = getenv('NOTICES_TEST_DB_USER') ?: 'root';
$password = getenv('NOTICES_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Notices HTTP CI',
    'base_url' => 'http://127.0.0.1:18778',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-notices-' . getmypid() . '.log';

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
        CONSTRAINT fk_notices_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE notices (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        title_bn VARCHAR(255) NOT NULL,
        title_en VARCHAR(255) NULL,
        body_bn MEDIUMTEXT NOT NULL,
        body_en MEDIUMTEXT NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        published_at DATETIME NULL,
        created_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), KEY idx_notices_status_date(status,published_at),
        CONSTRAINT fk_notices_creator FOREIGN KEY(created_by) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Minimal public sitemap dependencies are isolated fixtures for this runtime.
    $pdo->exec("CREATE TABLE pages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, slug VARCHAR(160) NOT NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        published_at DATETIME NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_pages_slug(slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE news_posts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, slug VARCHAR(180) NOT NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        published_at DATETIME NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_news_slug(slug)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-NOTICES-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Notices Editor', 'notices-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Notices Accounts', 'notices-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18778', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Notices HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18778/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Notices CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Notices Editor login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/notices.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Admin Notices page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: notices.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18778/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Notices HTTP server did not become ready.');

    $editor = $login('notices-editor@example.invalid');
    $accounts = $login('notices-accounts@example.invalid');
    if ($request('/admin/notices.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Notices route was not redirected.');
    if ($request('/admin/notices.php', $accounts)['status'] !== 403) throw new RuntimeException('Accounts unexpectedly accessed Notices Management.');

    list($page, $token) = $pageWithToken($editor);
    if (strpos($page['body'], 'নোটিশ ও ঘোষণা ব্যবস্থাপনা') === false) {
        throw new RuntimeException('Notices management page did not render after table readiness.');
    }
    $created = $request('/admin/notices.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'পরীক্ষামূলক নোটিশ', 'title_en' => 'CI Runtime Notice',
        'body_bn' => '<script>alert("x")</script> বাংলা নোটিশের বিবরণ',
        'body_en' => 'English notice details', 'status' => 'published',
    ]);
    $assertSaved($created, 'Notice create');
    $notice = $pdo->query("SELECT id,title_bn,title_en,body_bn,status,published_at,created_by FROM notices WHERE title_en='CI Runtime Notice'")->fetch();
    if (!$notice || $notice['title_bn'] !== 'পরীক্ষামূলক নোটিশ'
        || $notice['status'] !== 'published' || empty($notice['published_at'])
        || (int) $notice['created_by'] !== $editorId) {
        throw new RuntimeException('Notice create did not persist expected bilingual published data and creator.');
    }
    $noticeId = (int) $notice['id'];

    // Public listing and detail must expose only published, currently visible notices.
    $publicList = $request('/notices.php');
    if ($publicList['status'] !== 200 || strpos($publicList['body'], 'পরীক্ষামূলক নোটিশ') === false
        || strpos($publicList['body'], 'notice.php?id=' . $noticeId) === false) {
        throw new RuntimeException('Public notice listing failed: HTTP ' . $publicList['status'] . '; body=' . substr(strip_tags($publicList['body']), 0, 700));
    }
    $publicDetail = $request('/notice.php?id=' . $noticeId, $publicList['cookies']);
    if ($publicDetail['status'] !== 200 || strpos($publicDetail['body'], 'পরীক্ষামূলক নোটিশ') === false
        || strpos($publicDetail['body'], '&lt;script&gt;') === false
        || strpos($publicDetail['body'], '<script>alert("x")</script>') !== false) {
        throw new RuntimeException('Public notice detail failed bilingual content rendering or HTML escaping.');
    }
    $publicEnglish = $request('/notice.php?id=' . $noticeId . '&lang=en', $publicDetail['cookies']);
    if ($publicEnglish['status'] !== 200 || strpos($publicEnglish['body'], 'CI Runtime Notice') === false) {
        throw new RuntimeException('Public notice detail did not render its English content.');
    }
    $sitemap = $request('/sitemap.php', $publicList['cookies']);
    if ($sitemap['status'] !== 200 || strpos($sitemap['body'], '/notice.php?id=' . $noticeId) === false) {
        throw new RuntimeException('Sitemap did not include the published notice detail URL.');
    }
    require_once $root . '/includes/site_menu.php';
    $publicHeaderMenu = madokmukto_site_menu_items('header');
    $hasPublicNoticeLink = false;
    foreach ($publicHeaderMenu as $menuItem) {
        if ((string)($menuItem['href'] ?? '') === 'notices.php') $hasPublicNoticeLink = true;
    }
    if (!$hasPublicNoticeLink) throw new RuntimeException('Public header menu fallback does not link to the Notices listing.');

    $search = $request('/admin/notices.php?q=' . rawurlencode('CI Runtime Notice') . '&status=published', $editor);
    if ($search['status'] !== 200 || strpos($search['body'], 'পরীক্ষামূলক নোটিশ') === false) {
        throw new RuntimeException('Notice search and published filter did not find the synthetic notice.');
    }

    list($page, $token) = $pageWithToken($editor);
    $updated = $request('/admin/notices.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $noticeId,
        'title_bn' => 'পরীক্ষামূলক নোটিশ সংশোধিত', 'title_en' => 'CI Runtime Notice Updated',
        'body_bn' => 'সংশোধিত বাংলা নোটিশ', 'body_en' => 'Updated English notice',
        'status' => 'archived',
    ]);
    $assertSaved($updated, 'Notice update');
    $after = $pdo->query('SELECT title_bn,title_en,body_bn,body_en,status,published_at FROM notices WHERE id=' . $noticeId)->fetch();
    if (!$after || $after['title_bn'] !== 'পরীক্ষামূলক নোটিশ সংশোধিত'
        || $after['title_en'] !== 'CI Runtime Notice Updated'
        || $after['body_bn'] !== 'সংশোধিত বাংলা নোটিশ'
        || $after['body_en'] !== 'Updated English notice' || $after['status'] !== 'archived'
        || empty($after['published_at'])) {
        throw new RuntimeException('Notice update did not persist bilingual fields and archive state.');
    }

    $archivedList = $request('/notices.php');
    if ($archivedList['status'] !== 200 || strpos($archivedList['body'], 'পরীক্ষামূলক নোটিশ সংশোধিত') !== false) {
        throw new RuntimeException('Archived notice remained visible in the public listing.');
    }
    $archivedDetail = $request('/notice.php?id=' . $noticeId, $archivedList['cookies']);
    if ($archivedDetail['status'] !== 404) throw new RuntimeException('Archived notice detail was not hidden from the public route.');

    list($page, $token) = $pageWithToken($editor);
    $invalid = $request('/admin/notices.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => '', 'body_bn' => '', 'status' => 'published',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'বাংলা শিরোনাম ও বিবরণ আবশ্যক') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn() !== 1) {
        throw new RuntimeException('Invalid Notice content was not rejected without persistence.');
    }
    $noCsrf = $request('/admin/notices.php', $editor, [
        'action' => 'save', 'id' => '0', 'title_bn' => 'CSRF Must Fail',
        'body_bn' => 'Must not persist', 'status' => 'draft',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই করা যায়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn() !== 1) {
        throw new RuntimeException('Notice create accepted a missing CSRF token.');
    }

    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND entity_type='notice' AND entity_id=? AND action IN ('notice_created','notice_updated')");
    $audit->execute([$editorId, $noticeId]);
    if ((int) $audit->fetchColumn() !== 2) throw new RuntimeException('Notice create/update audit events were not both persisted.');

    $pdo->exec("CREATE TRIGGER notices_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('notice_created','notice_updated') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Notices audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $before = (int) $pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn();
    list($page, $token) = $pageWithToken($editor);
    $failed = $request('/admin/notices.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'Rollback Notice', 'body_bn' => 'Rollback details', 'status' => 'draft',
    ]);
    if ($failed['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn() !== $before
        || (int) $pdo->query("SELECT COUNT(*) FROM notices WHERE title_bn='Rollback Notice'")->fetchColumn() !== 0) {
        throw new RuntimeException('Notice create was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER notices_force_audit_failure');
    $triggerCreated = false;

    list($page, $token) = $pageWithToken($editor);
    $deleted = $request('/admin/notices.php', $editor, [
        'csrf' => $token, 'action' => 'delete', 'id' => (string) $noticeId,
    ]);
    $assertSaved($deleted, 'Notice delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM notices WHERE id=' . $noticeId)->fetchColumn() !== 0) {
        throw new RuntimeException('Notice delete did not remove the synthetic fixture.');
    }

    echo "PASS: Notices authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, bilingual create/update/delete, creator attribution, search/filter, validation, CSRF, audit and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS notices_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
