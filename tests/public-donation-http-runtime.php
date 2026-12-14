<?php
declare(strict_types=1);

/**
 * Public Donation form end-to-end HTTP/MySQL runtime acceptance.
 * Synthetic payment details and disposable CI database only; no real payment APIs.
 */
$root = dirname(__DIR__);
$host = getenv('PUBLIC_DONATION_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('PUBLIC_DONATION_TEST_DB_NAME') ?: 'public_donation_http_test';
$user = getenv('PUBLIC_DONATION_TEST_DB_USER') ?: 'root';
$password = getenv('PUBLIC_DONATION_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Public Donation HTTP CI',
    'base_url' => 'http://127.0.0.1:18783',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-public-donation-' . getmypid() . '.log';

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
    $pdo->exec("CREATE TABLE public_rate_limits (
        action_key VARCHAR(32) NOT NULL,
        bucket_hash CHAR(64) NOT NULL,
        window_started_at DATETIME NOT NULL,
        attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(action_key,bucket_hash),
        KEY idx_public_rate_updated(updated_at)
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
        PRIMARY KEY(id), UNIQUE KEY uq_campaign_slug(slug), KEY idx_campaign_status_order(status,sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE donations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        donor_name VARCHAR(180) NOT NULL, donor_phone VARCHAR(30) NULL,
        amount DECIMAL(12,2) NOT NULL, purpose VARCHAR(255) NULL,
        receipt_no VARCHAR(60) NOT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_donation_receipt(receipt_no)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $adminHash = password_hash('CI-Public-Donation-Admin-Password', PASSWORD_DEFAULT);
    $insertAdmin = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insertAdmin->execute(['CI Donation Admin', 'donation-admin@example.invalid', $adminHash, 'admin', 'active']);
    $adminId = (int) $pdo->lastInsertId();

    $migration = file_get_contents($root . '/database/migrations/005_semi_auto_donations.sql');
    if (!is_string($migration) || trim($migration) === '') throw new RuntimeException('Migration 005 is missing or empty.');
    $statements = array_filter(array_map('trim', explode(';', preg_replace('/^\s*--.*$/m', '', $migration))));
    foreach ($statements as $statement) $pdo->exec($statement);
    foreach ($statements as $statement) $pdo->exec($statement);

    $channel = $pdo->prepare('INSERT INTO donation_payment_channels(provider,account_type,account_number,instructions,enabled,updated_by) VALUES(?,?,?,?,?,?)');
    $channel->execute(['bkash','personal','01700000041','CI synthetic payment channel',1,$adminId]);
    $channel->execute(['nagad','agent','01700000042','Disabled synthetic channel',0,$adminId]);
    $pdo->prepare("INSERT INTO campaigns(campaign_type,slug,title_bn,title_en,status,sort_order) VALUES('fund','ci-winter-fund','পরীক্ষামূলক শীত সহায়তা তহবিল','CI Winter Fund','active',1)")->execute();

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18783', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Public Donation HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = ['User-Agent: CI Public Donation Browser'];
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
        $body = @file_get_contents('http://127.0.0.1:18783/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $nextCookies = $cookies;
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $match)) $status = (int) $match[1];
            if (stripos($header, 'Set-Cookie:') === 0 && preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i', $header, $match)) {
                if ($match[2] === '' || strtolower($match[2]) === 'deleted') unset($nextCookies[$match[1]]);
                else $nextCookies[$match[1]] = $match[2];
            }
        }
        return ['status' => $status, 'body' => is_string($body) ? $body : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Public Donation CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $freshPage = static function () use ($request, $csrf): array {
        $page = $request('/donate.php');
        if ($page['status'] !== 200) throw new RuntimeException('Public Donation page did not load: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $rateCount = static function (PDO $pdo): int {
        $bucket = hash('sha256', 'donation|127.0.0.1');
        $stmt = $pdo->prepare('SELECT attempts FROM public_rate_limits WHERE action_key=? AND bucket_hash=?');
        $stmt->execute(['donation', $bucket]);
        return (int) ($stmt->fetchColumn() ?: 0);
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18783/donate.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Public Donation HTTP server did not become ready.');

    list($page, $token) = $freshPage();
    if (strpos($page['body'], '01700000041') === false
        || strpos($page['body'], 'পরীক্ষামূলক শীত সহায়তা তহবিল') === false
        || strpos($page['body'], 'campaign-ci-winter-fund') === false
        || strpos($page['body'], '01700000042') !== false) {
        throw new RuntimeException('Public Donation page did not expose only the enabled channel and active fund campaign.');
    }

    $valid = $request('/donate.php', $page['cookies'], [
        'csrf' => $token, 'website' => '', 'provider' => 'bkash',
        'donor_name' => 'CI Public Donor', 'donor_phone' => '01700000043',
        'amount' => '500.00', 'purpose' => 'campaign-ci-winter-fund',
        'transaction_id' => 'CI-PUBLIC-DONATION-001',
    ]);
    if ($valid['status'] !== 200 || strpos($valid['body'], 'আপনার পেমেন্ট তথ্য জমা হয়েছে।') === false
        || strpos($valid['body'], 'Pending') === false) {
        throw new RuntimeException('Valid public Donation submission did not enter pending verification.');
    }
    $submission = $pdo->query("SELECT id,donor_name,donor_phone,amount,purpose,provider,account_type,transaction_id,status FROM donation_payment_submissions WHERE transaction_id='CI-PUBLIC-DONATION-001'")->fetch();
    if (!$submission || $submission['donor_name'] !== 'CI Public Donor'
        || (float) $submission['amount'] !== 500.00
        || $submission['purpose'] !== 'পরীক্ষামূলক শীত সহায়তা তহবিল'
        || $submission['provider'] !== 'bkash' || $submission['account_type'] !== 'personal'
        || $submission['status'] !== 'pending') {
        throw new RuntimeException('Public Donation submission did not persist the expected pending record and campaign purpose.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM donations')->fetchColumn() !== 0) {
        throw new RuntimeException('Public Donation form incorrectly created a confirmed donation before Admin review.');
    }
    $tokenAfter = $csrf($valid['body']);
    if ($tokenAfter === $token) throw new RuntimeException('Successful Donation submission did not rotate public CSRF.');

    $cooldown = $request('/donate.php', $valid['cookies'], [
        'csrf' => $tokenAfter, 'website' => '', 'provider' => 'bkash',
        'donor_name' => 'Second Donor', 'donor_phone' => '01700000044',
        'amount' => '100.00', 'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-002',
    ]);
    if ($cooldown['status'] !== 200 || strpos($cooldown['body'], '৪৫ সেকেন্ড পর আবার চেষ্টা করুন') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Public Donation per-session 45-second cooldown was not enforced.');
    }

    list($honeypotPage, $honeypotToken) = $freshPage();
    $honeypot = $request('/donate.php', $honeypotPage['cookies'], [
        'csrf' => $honeypotToken, 'website' => 'bot-filled-this', 'provider' => 'bkash',
        'donor_name' => 'Bot', 'donor_phone' => '01700000045', 'amount' => '100',
        'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-BOT',
    ]);
    if ($honeypot['status'] !== 200 || strpos($honeypot['body'], 'অনুরোধটি গ্রহণ করা যায়নি।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Donation form honeypot accepted an automated submission.');
    }

    list($duplicatePage, $duplicateToken) = $freshPage();
    $duplicate = $request('/donate.php', $duplicatePage['cookies'], [
        'csrf' => $duplicateToken, 'website' => '', 'provider' => 'bkash',
        'donor_name' => 'Duplicate Donor', 'donor_phone' => '01700000046',
        'amount' => '500.00', 'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-001',
    ]);
    if ($duplicate['status'] !== 200 || strpos($duplicate['body'], 'এই Transaction ID আগে জমা হয়েছে।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Duplicate provider Transaction ID was not rejected.');
    }

    list($disabledChannelPage, $disabledChannelToken) = $freshPage();
    $disabledChannel = $request('/donate.php', $disabledChannelPage['cookies'], [
        'csrf' => $disabledChannelToken, 'website' => '', 'provider' => 'nagad',
        'donor_name' => 'Disabled Channel', 'donor_phone' => '01700000047',
        'amount' => '100.00', 'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-003',
    ]);
    if ($disabledChannel['status'] !== 200 || strpos($disabledChannel['body'], 'এই পেমেন্ট পদ্ধতি বর্তমানে চালু নেই।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Disabled payment channel accepted a donation submission.');
    }

    list($invalidPage, $invalidToken) = $freshPage();
    $invalid = $request('/donate.php', $invalidPage['cookies'], [
        'csrf' => $invalidToken, 'website' => '', 'provider' => 'bkash',
        'donor_name' => 'Invalid Amount', 'donor_phone' => '01700000048',
        'amount' => '-1', 'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-004',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'নাম, মোবাইল, পেমেন্ট পদ্ধতি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Invalid Donation amount was not rejected.');
    }
    list($missingPage) = $freshPage();
    $missingCsrf = $request('/donate.php', $missingPage['cookies'], [
        'website' => '', 'provider' => 'bkash', 'donor_name' => 'Missing CSRF',
        'donor_phone' => '01700000049', 'amount' => '100', 'purpose' => 'general',
        'transaction_id' => 'CI-PUBLIC-DONATION-005',
    ]);
    if ($missingCsrf['status'] !== 200 || strpos($missingCsrf['body'], 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Donation form accepted a missing CSRF token.');
    }

    while ($rateCount($pdo) < 15) {
        list($page, $token) = $freshPage();
        $invalidRate = $request('/donate.php', $page['cookies'], [
            'csrf' => $token, 'website' => '', 'provider' => 'bkash',
            'donor_name' => 'Rate Limit Probe', 'donor_phone' => '01700000050',
            'amount' => '-1', 'purpose' => 'general',
            'transaction_id' => 'CI-DONATION-RATE-' . $rateCount($pdo),
        ]);
        if ($invalidRate['status'] !== 200 || strpos($invalidRate['body'], 'নাম, মোবাইল, পেমেন্ট পদ্ধতি') === false) {
            throw new RuntimeException('Donation network rate limit activated before its configured threshold.');
        }
    }
    list($ratePage, $rateToken) = $freshPage();
    $blocked = $request('/donate.php', $ratePage['cookies'], [
        'csrf' => $rateToken, 'website' => '', 'provider' => 'bkash',
        'donor_name' => 'Rate Limited', 'donor_phone' => '01700000051',
        'amount' => '100', 'purpose' => 'general', 'transaction_id' => 'CI-PUBLIC-DONATION-RATE-BLOCK',
    ]);
    if ($blocked['status'] !== 200 || strpos($blocked['body'], 'এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক অনুদান আবেদন জমা হয়েছে') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM donation_payment_submissions')->fetchColumn() !== 1) {
        throw new RuntimeException('Donation network rate limiter did not block after 15 attempts.');
    }

    echo "PASS: Public Donation authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: enabled payment channels, active fund campaign binding, pending-only submissions, CSRF, honeypot, duplicate transaction, cooldown, validation and network rate limit\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
