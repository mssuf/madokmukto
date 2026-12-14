<?php
declare(strict_types=1);

/**
 * Campaigns and Funds authenticated HTTP/MySQL runtime acceptance.
 * Synthetic project/fund rows and disposable CI database only.
 */
$root = dirname(__DIR__);
$host = getenv('CAMPAIGNS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('CAMPAIGNS_TEST_DB_NAME') ?: 'campaigns_http_test';
$user = getenv('CAMPAIGNS_TEST_DB_USER') ?: 'root';
$password = getenv('CAMPAIGNS_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Campaigns HTTP CI',
    'base_url' => 'http://127.0.0.1:18779',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-campaigns-' . getmypid() . '.log';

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
        CONSTRAINT fk_campaigns_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE campaigns (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        campaign_type ENUM('fund','project') NOT NULL DEFAULT 'project',
        slug VARCHAR(100) NOT NULL,
        title_bn VARCHAR(255) NOT NULL,
        title_en VARCHAR(255) NULL,
        description_bn TEXT NULL,
        description_en TEXT NULL,
        target_amount DECIMAL(14,2) NULL,
        starts_on DATE NULL,
        ends_on DATE NULL,
        status ENUM('draft','active','completed','paused') NOT NULL DEFAULT 'draft',
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        sort_order INT NOT NULL DEFAULT 0,
        created_by BIGINT UNSIGNED NULL,
        updated_by BIGINT UNSIGNED NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_campaign_slug(slug),
        KEY idx_campaign_status_order(status,sort_order),
        CONSTRAINT fk_campaign_creator FOREIGN KEY(created_by) REFERENCES admin_users(id) ON DELETE SET NULL,
        CONSTRAINT fk_campaign_updater FOREIGN KEY(updated_by) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $syntheticPassword = 'CI-CAMPAIGNS-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Campaign Editor', 'campaigns-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Campaign Accounts', 'campaigns-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18779', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Campaigns HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18779/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Campaigns CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Campaign Editor login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/campaigns.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Campaigns page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $assertSaved = static function (array $response, string $label): void {
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: campaigns.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not complete its expected redirect: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 500));
        }
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18779/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Campaigns HTTP server did not become ready.');

    $editor = $login('campaigns-editor@example.invalid');
    $accounts = $login('campaigns-accounts@example.invalid');
    if ($request('/admin/campaigns.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Campaigns route was not redirected.');
    if ($request('/admin/campaigns.php', $accounts)['status'] !== 403) throw new RuntimeException('Accounts unexpectedly accessed Campaigns Management.');

    list($page, $token) = $pageWithToken($editor);
    $created = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'campaign_type' => 'fund', 'slug' => 'ci-winter-support',
        'title_bn' => 'পরীক্ষামূলক শীত সহায়তা তহবিল', 'title_en' => 'CI Winter Support Fund',
        'description_bn' => 'শীতার্ত মানুষের সহায়তা', 'description_en' => 'Support for people in winter',
        'target_amount' => '25000.00', 'starts_on' => '2026-12-15', 'ends_on' => '2027-01-15',
        'status' => 'active', 'is_featured' => '1', 'sort_order' => '7',
    ]);
    $assertSaved($created, 'Campaign create');
    $campaign = $pdo->query("SELECT id,campaign_type,slug,title_bn,title_en,target_amount,starts_on,ends_on,status,is_featured,sort_order,created_by,updated_by FROM campaigns WHERE slug='ci-winter-support'")->fetch();
    if (!$campaign || $campaign['campaign_type'] !== 'fund' || $campaign['title_en'] !== 'CI Winter Support Fund'
        || (float) $campaign['target_amount'] !== 25000.00 || $campaign['starts_on'] !== '2026-12-15'
        || $campaign['ends_on'] !== '2027-01-15' || $campaign['status'] !== 'active'
        || (int) $campaign['is_featured'] !== 1 || (int) $campaign['sort_order'] !== 7
        || (int) $campaign['created_by'] !== $editorId || (int) $campaign['updated_by'] !== $editorId) {
        throw new RuntimeException('Campaign create did not persist the expected fund, target, schedule and creator fields.');
    }
    $campaignId = (int) $campaign['id'];

    list($page, $token) = $pageWithToken($editor);
    $invalidDates = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'campaign_type' => 'project', 'slug' => 'ci-invalid-dates',
        'title_bn' => 'Invalid dates', 'starts_on' => '2027-01-15', 'ends_on' => '2027-01-14',
        'status' => 'draft', 'sort_order' => '0',
    ]);
    if ($invalidDates['status'] !== 200 || strpos($invalidDates['body'], 'শেষের তারিখ শুরুর তারিখের আগে') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn() !== 1) {
        throw new RuntimeException('Campaign end-before-start validation was not enforced.');
    }
    list($page, $token) = $pageWithToken($editor);
    $invalidTarget = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'campaign_type' => 'fund', 'slug' => 'ci-invalid-target',
        'title_bn' => 'Invalid target', 'target_amount' => '-1',
        'status' => 'draft', 'sort_order' => '0',
    ]);
    if ($invalidTarget['status'] !== 200 || strpos($invalidTarget['body'], 'লক্ষ্যমাত্রার পরিমাণ সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn() !== 1) {
        throw new RuntimeException('Negative Campaign target was not rejected.');
    }
    $noCsrf = $request('/admin/campaigns.php', $editor, [
        'action' => 'save', 'id' => '0', 'campaign_type' => 'project',
        'slug' => 'ci-csrf-fail', 'title_bn' => 'CSRF Must Fail',
        'status' => 'draft', 'sort_order' => '0',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn() !== 1) {
        throw new RuntimeException('Campaign create accepted a missing CSRF token.');
    }

    list($page, $token) = $pageWithToken($editor);
    $updated = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => (string) $campaignId,
        'campaign_type' => 'project', 'slug' => 'ci-winter-support-updated',
        'title_bn' => 'পরীক্ষামূলক শীত সহায়তা প্রকল্প', 'title_en' => 'CI Winter Support Project',
        'description_bn' => 'সংশোধিত বিবরণ', 'description_en' => 'Updated project details',
        'target_amount' => '30000.00', 'starts_on' => '2026-12-16', 'ends_on' => '2027-01-20',
        'status' => 'paused', 'sort_order' => '9',
    ]);
    $assertSaved($updated, 'Campaign update');
    $after = $pdo->query('SELECT campaign_type,slug,title_en,target_amount,starts_on,ends_on,status,is_featured,sort_order FROM campaigns WHERE id=' . $campaignId)->fetch();
    if (!$after || $after['campaign_type'] !== 'project' || $after['slug'] !== 'ci-winter-support-updated'
        || $after['title_en'] !== 'CI Winter Support Project' || (float) $after['target_amount'] !== 30000.00
        || $after['starts_on'] !== '2026-12-16' || $after['ends_on'] !== '2027-01-20'
        || $after['status'] !== 'paused' || (int) $after['is_featured'] !== 0 || (int) $after['sort_order'] !== 9) {
        throw new RuntimeException('Campaign update did not persist all changed project fields.');
    }

    $audit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=? AND entity_type='campaign' AND entity_id=? AND action IN ('campaign_created','campaign_updated')");
    $audit->execute([$editorId, $campaignId]);
    if ((int) $audit->fetchColumn() !== 2) throw new RuntimeException('Campaign create/update audit events were not both persisted.');

    $pdo->exec("CREATE TRIGGER campaigns_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('campaign_created','campaign_updated') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced Campaigns audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $beforeCount = (int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn();
    list($page, $token) = $pageWithToken($editor);
    $failed = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'save', 'id' => '0',
        'campaign_type' => 'project', 'slug' => 'ci-rollback-project',
        'title_bn' => 'Rollback project', 'status' => 'draft', 'sort_order' => '0',
    ]);
    if ($failed['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM campaigns')->fetchColumn() !== $beforeCount
        || (int) $pdo->query("SELECT COUNT(*) FROM campaigns WHERE slug='ci-rollback-project'")->fetchColumn() !== 0) {
        throw new RuntimeException('Campaign create was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER campaigns_force_audit_failure');
    $triggerCreated = false;

    list($page, $token) = $pageWithToken($editor);
    $deleted = $request('/admin/campaigns.php', $editor, [
        'csrf' => $token, 'action' => 'delete', 'id' => (string) $campaignId,
    ]);
    $assertSaved($deleted, 'Campaign delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM campaigns WHERE id=' . $campaignId)->fetchColumn() !== 0) {
        throw new RuntimeException('Campaign delete did not remove the synthetic record.');
    }

    echo "PASS: Campaigns and Funds authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: RBAC, fund/project CRUD, target and date validation, featured/order fields, CSRF, audit and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS campaigns_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
