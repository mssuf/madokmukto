<?php
declare(strict_types=1);

/**
 * News + Activities authenticated HTTP/MySQL runtime acceptance.
 * Uses synthetic content and a disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('CONTENT_CRUD_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('CONTENT_CRUD_TEST_DB_NAME') ?: 'content_crud_http_test';
$user = getenv('CONTENT_CRUD_TEST_DB_USER') ?: 'root';
$password = getenv('CONTENT_CRUD_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'News and Activities HTTP CI',
    'base_url' => 'http://127.0.0.1:18776',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-content-crud-' . getmypid() . '.log';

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
        CONSTRAINT fk_content_crud_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE news_posts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(180) NOT NULL,
        title_bn VARCHAR(255) NOT NULL,
        title_en VARCHAR(255) NULL,
        summary_bn TEXT NULL,
        summary_en TEXT NULL,
        body_bn MEDIUMTEXT NULL,
        body_en MEDIUMTEXT NULL,
        cover_image VARCHAR(500) NULL,
        author_admin_id BIGINT UNSIGNED NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        published_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_news_slug(slug), KEY idx_news_status_date(status,published_at),
        CONSTRAINT fk_news_author FOREIGN KEY(author_admin_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE activities (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        title_bn VARCHAR(255) NOT NULL, title_en VARCHAR(255) NULL,
        description_bn MEDIUMTEXT NULL, description_en MEDIUMTEXT NULL,
        event_date DATE NULL, location VARCHAR(255) NULL,
        status ENUM('planned','completed','cancelled') NOT NULL DEFAULT 'planned',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), KEY idx_activities_date(event_date)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-CONTENT-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insertAdmin = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insertAdmin->execute(['CI Content Editor', 'content-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insertAdmin->execute(['CI Content Accounts', 'content-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18776', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Content CRUD HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18776/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Content CRUD CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Content Editor login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (string $route, array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/' . $route, $cookies);
        if ($page['status'] !== 200) throw new RuntimeException($route . ' page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $route, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: ' . $route . '?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18776/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Content CRUD HTTP server did not become ready.');

    $editor = $login('content-editor@example.invalid');
    $accounts = $login('content-accounts@example.invalid');
    foreach (['news.php','activities.php'] as $route) {
        if ($request('/admin/' . $route)['status'] !== 302) throw new RuntimeException('Unauthenticated ' . $route . ' route was not redirected.');
        if ($request('/admin/' . $route, $accounts)['status'] !== 403) throw new RuntimeException('Accounts unexpectedly accessed ' . $route . '.');
        if ($request('/admin/' . $route, $editor)['status'] !== 200) throw new RuntimeException('Editor could not access ' . $route . '.');
    }

    // News create, public rendering, edit, validation, CSRF and delete.
    list($page, $token) = $pageWithToken('news.php', $editor);
    $created = $request('/admin/news.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'পরীক্ষামূলক সংবাদ CI', 'title_en' => 'CI Runtime News',
        'summary_bn' => 'পরীক্ষামূলক সারসংক্ষেপ', 'summary_en' => 'Synthetic summary',
        'body_bn' => '<script>alert("x")</script> নিরাপদ সংবাদ বিবরণ',
        'body_en' => 'Synthetic news body', 'status' => 'published',
    ]);
    $assertSaved($created, 'news.php', 'News create');
    $news = $pdo->query("SELECT id,slug,title_bn,title_en,status,published_at FROM news_posts WHERE title_en='CI Runtime News'")->fetch();
    if (!$news || !preg_match('/^news-[a-f0-9]{8}$/', $news['slug']) || $news['status'] !== 'published' || empty($news['published_at'])) {
        throw new RuntimeException('News create did not persist the expected published record and generated slug.');
    }
    $newsId = (int) $news['id'];
    $publicNews = $request('/news.php?slug=' . rawurlencode($news['slug']) . '&lang=en');
    if ($publicNews['status'] !== 200 || strpos($publicNews['body'], 'CI Runtime News') === false
        || strpos($publicNews['body'], 'Synthetic news body') === false
        || strpos($publicNews['body'], '<script>alert("x")</script>') !== false) {
        throw new RuntimeException('Published News did not render publicly with escaped content.');
    }

    list($page, $token) = $pageWithToken('news.php', $editor);
    $updated = $request('/admin/news.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $newsId,
        'title_bn' => 'পরীক্ষামূলক সংবাদ সংশোধিত', 'title_en' => 'CI Runtime News Updated',
        'summary_bn' => 'সংশোধিত সারসংক্ষেপ', 'summary_en' => 'Updated summary',
        'body_bn' => 'সংশোধিত সংবাদ বিবরণ', 'body_en' => 'Updated news body', 'status' => 'published',
    ]);
    $assertSaved($updated, 'news.php', 'News update');
    $newsAfter = $pdo->query('SELECT title_en,summary_en,body_en,status FROM news_posts WHERE id=' . $newsId)->fetch();
    if (!$newsAfter || $newsAfter['title_en'] !== 'CI Runtime News Updated'
        || $newsAfter['summary_en'] !== 'Updated summary' || $newsAfter['body_en'] !== 'Updated news body'
        || $newsAfter['status'] !== 'published') {
        throw new RuntimeException('News update did not persist bilingual fields.');
    }

    list($page, $token) = $pageWithToken('news.php', $editor);
    $invalidNews = $request('/admin/news.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => '', 'status' => 'published',
    ]);
    if ($invalidNews['status'] !== 200 || strpos($invalidNews['body'], 'বাংলা শিরোনাম আবশ্যক') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn() !== 1) {
        throw new RuntimeException('Invalid News input was not rejected without persistence.');
    }
    $noCsrfNews = $request('/admin/news.php', $editor, [
        'action' => 'save', 'id' => '0', 'title_bn' => 'CSRF Must Fail News', 'status' => 'draft',
    ]);
    if ($noCsrfNews['status'] !== 200 || strpos($noCsrfNews['body'], 'সেশন যাচাই হয়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn() !== 1) {
        throw new RuntimeException('News create accepted a missing CSRF token.');
    }

    // Activities create, update, date validation, delete and audit persistence.
    list($page, $token) = $pageWithToken('activities.php', $editor);
    $created = $request('/admin/activities.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'পরীক্ষামূলক কার্যক্রম CI', 'title_en' => 'CI Runtime Activity',
        'description_bn' => 'কার্যক্রমের বিবরণ', 'description_en' => 'Activity description',
        'event_date' => '2026-12-20', 'location' => 'Gauripur', 'status' => 'planned',
    ]);
    $assertSaved($created, 'activities.php', 'Activity create');
    $activity = $pdo->query("SELECT id,title_bn,title_en,event_date,location,status FROM activities WHERE title_en='CI Runtime Activity'")->fetch();
    if (!$activity || $activity['title_bn'] !== 'পরীক্ষামূলক কার্যক্রম CI'
        || $activity['event_date'] !== '2026-12-20' || $activity['location'] !== 'Gauripur' || $activity['status'] !== 'planned') {
        throw new RuntimeException('Activity create did not persist expected fields.');
    }
    $activityId = (int) $activity['id'];

    list($page, $token) = $pageWithToken('activities.php', $editor);
    $invalidDate = $request('/admin/activities.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'Invalid Date Activity', 'event_date' => '2026-02-30', 'status' => 'planned',
    ]);
    if ($invalidDate['status'] !== 200 || strpos($invalidDate['body'], 'তারিখ সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM activities')->fetchColumn() !== 1) {
        throw new RuntimeException('Invalid Activity date was not rejected without persistence.');
    }
    list($page, $token) = $pageWithToken('activities.php', $editor);
    $updated = $request('/admin/activities.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $activityId,
        'title_bn' => 'পরীক্ষামূলক কার্যক্রম সংশোধিত', 'title_en' => 'CI Runtime Activity Updated',
        'description_bn' => 'সংশোধিত বিবরণ', 'description_en' => 'Updated description',
        'event_date' => '2026-12-21', 'location' => 'Maoha', 'status' => 'completed',
    ]);
    $assertSaved($updated, 'activities.php', 'Activity update');
    $activityAfter = $pdo->query('SELECT title_en,event_date,location,status FROM activities WHERE id=' . $activityId)->fetch();
    if (!$activityAfter || $activityAfter['title_en'] !== 'CI Runtime Activity Updated'
        || $activityAfter['event_date'] !== '2026-12-21' || $activityAfter['location'] !== 'Maoha'
        || $activityAfter['status'] !== 'completed') {
        throw new RuntimeException('Activity update did not persist all fields.');
    }

    // Required audit events must exist and forced audit failure must roll back each create.
    $expectedAudit = [
        ['news_created', 'news_post', $newsId],
        ['news_updated', 'news_post', $newsId],
        ['activity_created', 'activity', $activityId],
        ['activity_updated', 'activity', $activityId],
    ];
    foreach ($expectedAudit as $expected) {
        $q = $pdo->prepare('SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND action=? AND entity_type=? AND entity_id=?');
        $q->execute([$editorId, $expected[0], $expected[1], $expected[2]]);
        if ((int) $q->fetchColumn() !== 1) throw new RuntimeException('Missing content audit event: ' . $expected[0]);
    }

    $pdo->exec("CREATE TRIGGER content_crud_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('news_created','activity_created') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced content audit failure';
          END IF;
        END");
    $triggerCreated = true;
    list($page, $token) = $pageWithToken('news.php', $editor);
    $beforeNews = (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn();
    $failedNews = $request('/admin/news.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'Rollback News', 'status' => 'draft',
    ]);
    if ($failedNews['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM news_posts')->fetchColumn() !== $beforeNews) {
        throw new RuntimeException('News create was not rolled back after required audit failure.');
    }
    list($page, $token) = $pageWithToken('activities.php', $editor);
    $beforeActivities = (int) $pdo->query('SELECT COUNT(*) FROM activities')->fetchColumn();
    $failedActivity = $request('/admin/activities.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'title_bn' => 'Rollback Activity', 'status' => 'planned',
    ]);
    if ($failedActivity['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM activities')->fetchColumn() !== $beforeActivities) {
        throw new RuntimeException('Activity create was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER content_crud_force_audit_failure');
    $triggerCreated = false;

    // Delete both accepted fixtures after all runtime assertions.
    list($page, $token) = $pageWithToken('news.php', $editor);
    $deletedNews = $request('/admin/news.php', $editor, [
        'csrf' => $token, 'action' => 'delete', 'id' => (string) $newsId,
    ]);
    $assertSaved($deletedNews, 'news.php', 'News delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM news_posts WHERE id=' . $newsId)->fetchColumn() !== 0) {
        throw new RuntimeException('News delete did not remove the synthetic fixture.');
    }
    list($page, $token) = $pageWithToken('activities.php', $editor);
    $deletedActivity = $request('/admin/activities.php', $editor, [
        'csrf' => $token, 'action' => 'delete', 'id' => (string) $activityId,
    ]);
    $assertSaved($deletedActivity, 'activities.php', 'Activity delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM activities WHERE id=' . $activityId)->fetchColumn() !== 0) {
        throw new RuntimeException('Activity delete did not remove the synthetic fixture.');
    }

    echo "PASS: News and Activities authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: role gates, bilingual CRUD, public News rendering, date validation, CSRF, audit persistence, transaction rollback and delete\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS content_crud_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
