<?php
declare(strict_types=1);

/**
 * Visitor Analytics authenticated HTTP/MySQL runtime acceptance.
 * Uses disposable CI MySQL and synthetic Admin/public visitor identities only.
 */
$root = dirname(__DIR__);
$host = getenv('ANALYTICS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('ANALYTICS_TEST_DB_NAME') ?: 'visitor_analytics_http_test';
$user = getenv('ANALYTICS_TEST_DB_USER') ?: 'root';
$password = getenv('ANALYTICS_TEST_DB_PASSWORD') ?: '';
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
    if (!mkdir($configDir, 0755, true) && !is_dir($configDir)) {
        throw new RuntimeException('Could not create isolated CI config directory.');
    }
    $createdConfigDir = true;
}
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Visitor Analytics HTTP CI',
    'base_url' => 'http://127.0.0.1:18773',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-analytics-' . getmypid() . '.log';
$geoipDir = $root . '/storage/geoip';
$createdGeoipDir = false;
$geoipBinary = $geoipDir . '/dbip-bangladesh.bin';
$geoipVersion = $geoipDir . '/dbip-bangladesh.version';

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
        PRIMARY KEY(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migration = file_get_contents($root . '/database/migrations/024_visitor_analytics.sql');
    if (!is_string($migration) || trim($migration) === '') throw new RuntimeException('Visitor Analytics migration 024 is missing or empty.');
    $statements = array_filter(array_map('trim', explode(';', $migration)));
    foreach ($statements as $statement) $pdo->exec($statement);
    foreach ($statements as $statement) $pdo->exec($statement);
    $sourceMigration = file_get_contents($root . '/database/migrations/032_visitor_source_attribution.sql');
    if (!is_string($sourceMigration) || trim($sourceMigration) === '') throw new RuntimeException('Visitor source attribution migration 032 is missing or empty.');
    foreach (array_filter(array_map('trim', explode(';', $sourceMigration))) as $statement) $pdo->exec($statement);
    foreach (array_filter(array_map('trim', explode(';', $sourceMigration))) as $statement) $pdo->exec($statement);
    $locationMigration = file_get_contents($root . '/database/migrations/033_visitor_approximate_locations.sql');
    if (!is_string($locationMigration) || trim($locationMigration) === '') throw new RuntimeException('Visitor location migration 033 is missing or empty.');
    foreach (array_filter(array_map('trim', explode(';', $locationMigration))) as $statement) $pdo->exec($statement);
    foreach (array_filter(array_map('trim', explode(';', $locationMigration))) as $statement) $pdo->exec($statement);
    $ready = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('visitor_events','visitor_sessions','visitor_event_locations')")->fetchColumn();
    if ($ready !== 3) throw new RuntimeException('Visitor analytics migrations 024/032/033 replay did not leave all required tables ready.');

    $syntheticPassword = 'CI-ANALYTICS-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Analytics Admin', 'analytics-admin@example.invalid', $hash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Analytics Editor', 'analytics-editor@example.invalid', $hash, 'editor', 'active']);
    $insert->execute(['CI Analytics Accounts', 'analytics-accounts@example.invalid', $hash, 'accounts', 'active']);

    // Deterministic synthetic analytics fixtures: one current visitor with two views and one stale visitor.
    $visitorA = hash('sha256', 'ci-analytics-visitor-a');
    $visitorB = hash('sha256', 'ci-analytics-visitor-b');
    $nowDhaka = new DateTimeImmutable('now', new DateTimeZone('Asia/Dhaka'));
    $nowValue = $nowDhaka->format('Y-m-d H:i:s');
    $staleValue = $nowDhaka->modify('-2 days')->format('Y-m-d H:i:s');
    $firstSeen = $nowDhaka->modify('-2 minutes')->format('Y-m-d H:i:s');
    $event = $pdo->prepare('INSERT INTO visitor_events(visitor_hash,page_path,visited_at) VALUES(?,?,?)');
    $event->execute([$visitorA, '/analytics-ci-current', $nowValue]);
    $event->execute([$visitorA, '/analytics-ci-current', $nowValue]);
    $event->execute([$visitorB, '/analytics-ci-stale', $staleValue]);

    // Synthetic local GeoIP database fixture: the HTTP server itself uses a private loopback IP,
    // so location rows are seeded explicitly to test the report without collecting real IPs.
    if (!is_dir($geoipDir)) {
        if (!mkdir($geoipDir, 0700, true) && !is_dir($geoipDir)) throw new RuntimeException('Could not create temporary GeoIP test directory.');
        $createdGeoipDir = true;
    }
    if (is_file($geoipBinary) || is_file($geoipVersion)) throw new RuntimeException('Refusing to overwrite an existing GeoIP database fixture.');
    $geoipStart = str_repeat("\0", 10) . "\xff\xff" . inet_pton('1.1.1.0');
    $geoipEnd = str_repeat("\0", 10) . "\xff\xff" . inet_pton('1.1.1.255');
    $geoipPayload = json_encode(['region' => 'Dhaka', 'city' => 'Dhaka'], JSON_UNESCAPED_UNICODE);
    $geoipRecordsEnd = 16 + 40;
    file_put_contents($geoipBinary,
        pack('a8NN', 'MFBDGEO1', 1, $geoipRecordsEnd)
        . pack('a16a16NN', $geoipStart, $geoipEnd, $geoipRecordsEnd, strlen($geoipPayload))
        . $geoipPayload
    );
    file_put_contents($geoipVersion, "2026-12\n");
    $eventIds = $pdo->prepare('SELECT id FROM visitor_events WHERE visitor_hash=? ORDER BY id LIMIT 2');
    $eventIds->execute([$visitorA]);
    $locationInsert = $pdo->prepare('INSERT INTO visitor_event_locations(event_id,country_code,region_name,city_name,geo_source,database_version) VALUES(?,?,?,?,?,?)');
    foreach ($eventIds->fetchAll(PDO::FETCH_COLUMN) as $eventId) {
        $locationInsert->execute([(int) $eventId, 'BD', 'Dhaka', 'Dhaka', 'dbip-lite', '2026-12']);
    }
    $session = $pdo->prepare('INSERT INTO visitor_sessions(visitor_hash,first_seen,last_seen,last_path,page_views) VALUES(?,?,?,?,?)');
    $session->execute([$visitorA, $firstSeen, $nowValue, '/analytics-ci-current', 2]);
    $session->execute([$visitorB, $staleValue, $staleValue, '/analytics-ci-stale', 1]);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18773', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Visitor Analytics HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null, string $userAgent = 'CI Analytics Browser', string $referer = ''): array {
        $headers = ['User-Agent: ' . $userAgent];
        if ($referer !== '') $headers[] = 'Referer: ' . $referer;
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
            $options['header'] .= "\r\nContent-Type: application/x-www-form-urlencoded";
        }
        $body = @file_get_contents('http://127.0.0.1:18773/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Analytics Admin CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Analytics Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };

    $readyHttp = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18773/admin/index.php') !== false) { $readyHttp = true; break; }
        usleep(250000);
    }
    if (!$readyHttp) throw new RuntimeException('Isolated Visitor Analytics HTTP server did not become ready.');

    $admin = $login('analytics-admin@example.invalid');
    $editor = $login('analytics-editor@example.invalid');
    $accounts = $login('analytics-accounts@example.invalid');
    if ($request('/admin/analytics.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Analytics route was not redirected.');
    foreach ([['cookies' => $editor, 'role' => 'Editor'], ['cookies' => $accounts, 'role' => 'Accounts']] as $deniedRole) {
        if ($request('/admin/analytics.php', $deniedRole['cookies'])['status'] !== 403) {
            throw new RuntimeException($deniedRole['role'] . ' unexpectedly accessed Visitor Analytics.');
        }
        if ($request('/admin/analytics-live.php', $deniedRole['cookies'])['status'] !== 403) {
            throw new RuntimeException($deniedRole['role'] . ' unexpectedly accessed live Analytics endpoint.');
        }
    }

    // Public tracking: opaque first-party token, normalized path only, and no admin/bot/asset tracking.
    $eventsBeforePublic = (int) $pdo->query('SELECT COUNT(*) FROM visitor_events')->fetchColumn();
    $public = $request('/privacy.php?secret=must-not-be-stored', [], null, 'CI Analytics Browser', 'https://www.facebook.com/example-post?private=not-stored');
    if ($public['status'] !== 200 || empty($public['cookies']['mf_visitor'])
        || !preg_match('/^[a-f0-9]{64}$/', $public['cookies']['mf_visitor'])) {
        throw new RuntimeException('Public privacy page did not issue the expected random visitor cookie.');
    }
    $token = $public['cookies']['mf_visitor'];
    $hash = hash('sha256', $token);
    $tracked = $pdo->prepare('SELECT page_path FROM visitor_events WHERE visitor_hash=? ORDER BY id');
    $tracked->execute([$hash]);
    $paths = $tracked->fetchAll(PDO::FETCH_COLUMN);
    if (count($paths) !== 1 || $paths[0] !== '/privacy.php') {
        throw new RuntimeException('Public tracking stored a raw query string or failed to record the normalized page path.');
    }
    $sourceStmt = $pdo->prepare('SELECT s.source_type, s.source_name, s.source_medium FROM visitor_events e INNER JOIN visitor_event_sources s ON s.event_id=e.id WHERE e.visitor_hash=? ORDER BY e.id LIMIT 1');
    $sourceStmt->execute([$hash]);
    $source = $sourceStmt->fetch();
    if (!$source || $source['source_type'] !== 'social' || $source['source_name'] !== 'facebook.com'
        || $source['source_medium'] !== 'social') {
        throw new RuntimeException('Normalized social referrer attribution was not captured correctly.');
    }
    $publicAgain = $request('/privacy.php?secret=second-value', $public['cookies']);
    if ($publicAgain['status'] !== 200 || (int) $pdo->query("SELECT page_views FROM visitor_sessions WHERE visitor_hash=" . $pdo->quote($hash))->fetchColumn() !== 2) {
        throw new RuntimeException('Returning first-party visitor session did not update its page-view count.');
    }
    $sourceAgain = $pdo->prepare('SELECT s.source_type, s.source_name, s.source_medium FROM visitor_events e INNER JOIN visitor_event_sources s ON s.event_id=e.id WHERE e.visitor_hash=? ORDER BY e.id DESC LIMIT 1');
    $sourceAgain->execute([$hash]);
    $rememberedSource = $sourceAgain->fetch(PDO::FETCH_ASSOC);
    if (!$rememberedSource || $rememberedSource['source_type'] !== 'social'
        || $rememberedSource['source_name'] !== 'facebook.com' || $rememberedSource['source_medium'] !== 'social') {
        throw new RuntimeException('First-touch social attribution was not retained on a later direct/internal page view.');
    }
    $countAfterPublic = (int) $pdo->query('SELECT COUNT(*) FROM visitor_events')->fetchColumn();
    $adminPublicPage = $request('/privacy.php?admin-preview=1', $admin);
    if ($adminPublicPage['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM visitor_events')->fetchColumn() !== $countAfterPublic) {
        throw new RuntimeException('Authenticated Admin page visit was included in public analytics.');
    }
    $botPage = $request('/privacy.php?bot=1', [], null, 'Googlebot/2.1');
    if ($botPage['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM visitor_events')->fetchColumn() !== $countAfterPublic) {
        throw new RuntimeException('Known bot traffic was included in public analytics.');
    }
    $asset = $request('/assets/css/style.css', []);
    if ($asset['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM visitor_events')->fetchColumn() !== $countAfterPublic) {
        throw new RuntimeException('Static asset request was included in page-view analytics.');
    }

    // Authenticated report, period filters, live JSON and CSV export.
    $report = $request('/admin/analytics.php?period=day', $admin);
    if ($report['status'] !== 200 || strpos($report['body'], '/analytics-ci-current') === false
        || strpos($report['body'], 'Page Views') === false || strpos($report['body'], 'facebook.com') === false
        || strpos($report['body'], '<th>ধরন</th>') === false || strpos($report['body'], '<th>মাধ্যম</th>') === false
        || strpos($report['body'], 'Dhaka') === false || strpos($report['body'], '<th>অঞ্চল / বিভাগ</th>') === false) {
        throw new RuntimeException('Authenticated daily analytics report did not render its current fixture.');
    }
    $all = $request('/admin/analytics.php?period=all', $admin);
    if ($all['status'] !== 200 || strpos($all['body'], '/analytics-ci-stale') === false
        || strpos($all['body'], 'সর্বমোট') === false) {
        throw new RuntimeException('All-time analytics filter did not include stale historical fixture.');
    }
    $invalidPeriod = $request('/admin/analytics.php?period=invalid', $admin);
    if ($invalidPeriod['status'] !== 200 || strpos($invalidPeriod['body'], 'আজ') === false) {
        throw new RuntimeException('Invalid analytics period did not safely fall back to the day view.');
    }
    $live = $request('/admin/analytics-live.php', $admin);
    $liveJson = json_decode($live['body'], true);
    if ($live['status'] !== 200 || !is_array($liveJson) || (int) ($liveJson['live_visitors'] ?? 0) < 1
        || !isset($liveJson['pages']['/analytics-ci-current'])) {
        throw new RuntimeException('Live Analytics endpoint did not return current active session counts.');
    }
    $liveHeaders = implode("\n", $live['headers']);
    if (stripos($liveHeaders, 'Cache-Control: private, no-store') === false
        || stripos($liveHeaders, 'X-Content-Type-Options: nosniff') === false) {
        throw new RuntimeException('Live Analytics response is missing private cache or nosniff headers.');
    }
    $csv = $request('/admin/analytics.php?period=all&export=csv', $admin);
    $csvPayload = substr($csv['body'], 3);
    $csvLines = preg_split('/\\r\\n|\\n|\\r/', trim($csvPayload));
    $csvColumns = isset($csvLines[0]) ? str_getcsv($csvLines[0]) : [];
    $expectedColumns = ['Page path', 'Page title', 'Page views', 'Unique visitors', 'Live visitors'];
    if ($csv['status'] !== 200 || substr($csv['body'], 0, 3) !== "\xEF\xBB\xBF"
        || $csvColumns !== $expectedColumns || strpos($csv['body'], '/analytics-ci-current') === false) {
        throw new RuntimeException('Analytics CSV export mismatch: HTTP=' . $csv['status']
            . ', prefix=' . bin2hex(substr($csv['body'], 0, 8))
            . ', columns=' . json_encode($csvColumns)
            . ', fixture=' . (strpos($csv['body'], '/analytics-ci-current') !== false ? 'yes' : 'no'));
    }
    $csvHeaders = implode("\n", $csv['headers']);
    if (stripos($csvHeaders, 'text/csv') === false || stripos($csvHeaders, 'attachment; filename=') === false) {
        throw new RuntimeException('Analytics CSV response headers are incorrect.');
    }

    // Tracking schema must not retain IP address or user-agent fields.
    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name IN ('visitor_events','visitor_sessions')")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('ip_address', $columns, true) || in_array('user_agent', $columns, true) || in_array('http_user_agent', $columns, true)) {
        throw new RuntimeException('Visitor analytics schema contains prohibited direct IP or User-Agent columns.');
    }

    echo "PASS: Visitor Analytics authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: role gates, first-party cookie, path normalization, bot/admin/asset exclusion, period reports, live JSON, CSV and privacy schema\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($geoipBinary)) @unlink($geoipBinary);
    if (is_file($geoipVersion)) @unlink($geoipVersion);
    if ($createdGeoipDir && is_dir($geoipDir)) @rmdir($geoipDir);
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
