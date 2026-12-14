<?php
declare(strict_types=1);

/**
 * Public Contact + Join form end-to-end runtime acceptance.
 * Synthetic submissions and disposable CI MySQL only.
 */
$root = dirname(__DIR__);
$host = getenv('PUBLIC_FORMS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('PUBLIC_FORMS_TEST_DB_NAME') ?: 'public_forms_http_test';
$user = getenv('PUBLIC_FORMS_TEST_DB_USER') ?: 'root';
$password = getenv('PUBLIC_FORMS_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Public Forms HTTP CI',
    'base_url' => 'http://127.0.0.1:18781',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-public-forms-' . getmypid() . '.log';

try {
    $pdo->exec("CREATE TABLE public_rate_limits (
        action_key VARCHAR(32) NOT NULL,
        bucket_hash CHAR(64) NOT NULL,
        window_started_at DATETIME NOT NULL,
        attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(action_key,bucket_hash),
        KEY idx_public_rate_updated(updated_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE contact_messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(150) NOT NULL, email VARCHAR(190) NULL,
        phone VARCHAR(30) NULL, subject VARCHAR(180) NOT NULL,
        message TEXT NOT NULL, status ENUM('new','read','replied','archived') NOT NULL DEFAULT 'new',
        ip_hash CHAR(64) NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), KEY idx_contact_status_date(status,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE members (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        member_code VARCHAR(40) NOT NULL, full_name VARCHAR(180) NOT NULL,
        phone VARCHAR(30) NULL, email VARCHAR(190) NULL, area VARCHAR(180) NULL,
        status ENUM('pending','approved','rejected','inactive') NOT NULL DEFAULT 'pending',
        approved_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_member_code(member_code), KEY idx_members_status(status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE volunteers (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        full_name VARCHAR(180) NOT NULL, phone VARCHAR(30) NULL,
        email VARCHAR(190) NULL, area VARCHAR(180) NULL, interests VARCHAR(500) NULL,
        status ENUM('pending','approved','rejected','inactive') NOT NULL DEFAULT 'pending',
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), KEY idx_volunteers_status(status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18781', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Public Forms HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null): array {
        $headers = ['User-Agent: CI Public Form Browser'];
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
        $body = @file_get_contents('http://127.0.0.1:18781/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Public form CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $freshPage = static function (string $route) use ($request, $csrf): array {
        $page = $request('/' . $route);
        if ($page['status'] !== 200) throw new RuntimeException($route . ' did not load: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };
    $rateCount = static function (PDO $pdo, string $action): int {
        $bucket = hash('sha256', $action . '|127.0.0.1');
        $stmt = $pdo->prepare('SELECT attempts FROM public_rate_limits WHERE action_key=? AND bucket_hash=?');
        $stmt->execute([$action, $bucket]);
        return (int) ($stmt->fetchColumn() ?: 0);
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18781/contact.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Public Forms HTTP server did not become ready.');

    // Public Contact form: valid intake, one-time CSRF rotation, honeypot, validation and rate limit.
    list($contactPage, $contactToken) = $freshPage('contact.php');
    $contact = $request('/contact.php', $contactPage['cookies'], [
        'csrf' => $contactToken, 'website' => '', 'full_name' => 'CI Contact Submitter',
        'phone' => '01700000031', 'email' => 'public-contact@example.invalid',
        'subject' => 'CI Public Contact Inquiry', 'message' => 'Synthetic public contact message.',
    ]);
    if ($contact['status'] !== 200 || strpos($contact['body'], 'আপনার বার্তা গ্রহণ করা হয়েছে।') === false) {
        throw new RuntimeException('Valid public Contact form submission failed.');
    }
    $contactRow = $pdo->query("SELECT id,full_name,email,phone,subject,message,status,ip_hash FROM contact_messages WHERE email='public-contact@example.invalid'")->fetch();
    if (!$contactRow || $contactRow['full_name'] !== 'CI Contact Submitter'
        || $contactRow['subject'] !== 'CI Public Contact Inquiry' || $contactRow['status'] !== 'new'
        || !preg_match('/^[a-f0-9]{64}$/', (string) $contactRow['ip_hash'])) {
        throw new RuntimeException('Public Contact form did not persist the expected new message and hashed network identifier.');
    }
    $contactTokenAfter = $csrf($contact['body']);
    if ($contactTokenAfter === $contactToken) throw new RuntimeException('Successful Contact submission did not rotate the public CSRF token.');

    $duplicateContact = $request('/contact.php', $contact['cookies'], [
        'csrf' => $contactTokenAfter, 'website' => '', 'full_name' => 'Second Contact',
        'phone' => '', 'email' => '', 'subject' => 'Too Soon', 'message' => 'Must be throttled.',
    ]);
    if ($duplicateContact['status'] !== 200 || strpos($duplicateContact['body'], '৩০ সেকেন্ড পর আবার বার্তা পাঠান') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() !== 1) {
        throw new RuntimeException('Contact form did not enforce the per-session 30-second cooldown.');
    }

    list($honeypotPage, $honeypotToken) = $freshPage('contact.php');
    $honeypot = $request('/contact.php', $honeypotPage['cookies'], [
        'csrf' => $honeypotToken, 'website' => 'bot-filled-this', 'full_name' => 'Bot',
        'subject' => 'Bot', 'message' => 'Bot message',
    ]);
    if ($honeypot['status'] !== 200 || strpos($honeypot['body'], 'অনুরোধটি গ্রহণ করা যায়নি।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() !== 1) {
        throw new RuntimeException('Contact form honeypot accepted an automated submission.');
    }
    list($invalidContactPage, $invalidContactToken) = $freshPage('contact.php');
    $invalidContact = $request('/contact.php', $invalidContactPage['cookies'], [
        'csrf' => $invalidContactToken, 'website' => '', 'full_name' => 'Invalid Contact',
        'email' => 'not-an-email', 'subject' => 'Invalid Email', 'message' => 'Invalid email should fail.',
    ]);
    if ($invalidContact['status'] !== 200 || strpos($invalidContact['body'], 'ইমেইল ঠিকানা সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() !== 1) {
        throw new RuntimeException('Contact form accepted an invalid email address.');
    }
    list($missingContactPage) = $freshPage('contact.php');
    $missingContactCsrf = $request('/contact.php', $missingContactPage['cookies'], [
        'full_name' => 'Missing CSRF', 'subject' => 'Missing CSRF', 'message' => 'Must fail.',
    ]);
    if ($missingContactCsrf['status'] !== 200 || strpos($missingContactCsrf['body'], 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে') === false) {
        throw new RuntimeException('Contact form accepted a missing CSRF token.');
    }

    // Exercise the network rate limiter without creating extra messages.
    while ($rateCount($pdo, 'contact') < 30) {
        list($page, $token) = $freshPage('contact.php');
        $invalid = $request('/contact.php', $page['cookies'], [
            'csrf' => $token, 'website' => '', 'full_name' => 'Rate Limit Probe',
            'email' => 'invalid-email', 'subject' => 'Rate Limit Probe', 'message' => 'No insert expected.',
        ]);
        if ($invalid['status'] !== 200 || strpos($invalid['body'], 'ইমেইল ঠিকানা সঠিক নয়।') === false) {
            throw new RuntimeException('Contact network rate limit activated before its configured threshold.');
        }
    }
    list($rateContactPage, $rateContactToken) = $freshPage('contact.php');
    $rateBlocked = $request('/contact.php', $rateContactPage['cookies'], [
        'csrf' => $rateContactToken, 'website' => '', 'full_name' => 'Rate Limited',
        'email' => 'rate@example.invalid', 'subject' => 'Rate Limited', 'message' => 'Must be blocked.',
    ]);
    if ($rateBlocked['status'] !== 200 || strpos($rateBlocked['body'], 'এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক বার্তা পাঠানো হয়েছে') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM contact_messages')->fetchColumn() !== 1) {
        throw new RuntimeException('Contact network rate limiter did not block the request after 30 attempts.');
    }

    // Public Join form: pending Member and Volunteer intake, CSRF/honeypot and network limit.
    list($memberPage, $memberToken) = $freshPage('join.php');
    $member = $request('/join.php', $memberPage['cookies'], [
        'csrf' => $memberToken, 'website' => '', 'application_type' => 'member',
        'full_name' => 'CI Public Member', 'phone' => '01700000032',
        'email' => 'public-member@example.invalid', 'area' => 'Maoha',
        'interests' => 'Community service',
    ]);
    if ($member['status'] !== 200 || strpos($member['body'], 'আপনার আবেদন গ্রহণ করা হয়েছে।') === false) {
        throw new RuntimeException('Valid public Member application failed.');
    }
    $memberRow = $pdo->query("SELECT member_code,full_name,status FROM members WHERE email='public-member@example.invalid'")->fetch();
    if (!$memberRow || strpos($memberRow['member_code'], 'MMF-') !== 0
        || $memberRow['full_name'] !== 'CI Public Member' || $memberRow['status'] !== 'pending') {
        throw new RuntimeException('Public Member application did not create a pending MMF record.');
    }
    $memberTokenAfter = $csrf($member['body']);
    if ($memberTokenAfter === $memberToken) throw new RuntimeException('Successful Member application did not rotate public CSRF.');

    list($volunteerPage, $volunteerToken) = $freshPage('join.php');
    $volunteer = $request('/join.php', $volunteerPage['cookies'], [
        'csrf' => $volunteerToken, 'website' => '', 'application_type' => 'volunteer',
        'full_name' => 'CI Public Volunteer', 'phone' => '01700000033',
        'email' => 'public-volunteer@example.invalid', 'area' => 'Gauripur',
        'interests' => 'Digital literacy',
    ]);
    if ($volunteer['status'] !== 200 || strpos($volunteer['body'], 'আপনার আবেদন গ্রহণ করা হয়েছে।') === false) {
        throw new RuntimeException('Valid public Volunteer application failed.');
    }
    $volunteerRow = $pdo->query("SELECT full_name,area,interests,status FROM volunteers WHERE email='public-volunteer@example.invalid'")->fetch();
    if (!$volunteerRow || $volunteerRow['full_name'] !== 'CI Public Volunteer'
        || $volunteerRow['area'] !== 'Gauripur' || $volunteerRow['interests'] !== 'Digital literacy'
        || $volunteerRow['status'] !== 'pending') {
        throw new RuntimeException('Public Volunteer application did not create the expected pending record.');
    }

    list($joinHoneypotPage, $joinHoneypotToken) = $freshPage('join.php');
    $joinHoneypot = $request('/join.php', $joinHoneypotPage['cookies'], [
        'csrf' => $joinHoneypotToken, 'website' => 'automated-spam', 'application_type' => 'member',
        'full_name' => 'Honeypot Bot',
    ]);
    if ($joinHoneypot['status'] !== 200 || strpos($joinHoneypot['body'], 'অনুরোধটি গ্রহণ করা যায়নি।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== 1) {
        throw new RuntimeException('Join form honeypot accepted an automated application.');
    }
    list($joinInvalidPage, $joinInvalidToken) = $freshPage('join.php');
    $joinInvalid = $request('/join.php', $joinInvalidPage['cookies'], [
        'csrf' => $joinInvalidToken, 'website' => '', 'application_type' => 'member',
        'full_name' => 'Invalid Join Email', 'email' => 'invalid-email',
    ]);
    if ($joinInvalid['status'] !== 200 || strpos($joinInvalid['body'], 'ইমেইল ঠিকানা সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== 1) {
        throw new RuntimeException('Join form accepted an invalid email address.');
    }
    list($missingJoinPage) = $freshPage('join.php');
    $missingJoinCsrf = $request('/join.php', $missingJoinPage['cookies'], [
        'application_type' => 'member', 'full_name' => 'Missing CSRF',
    ]);
    if ($missingJoinCsrf['status'] !== 200 || strpos($missingJoinCsrf['body'], 'নিরাপত্তা যাচাই ব্যর্থ হয়েছে') === false) {
        throw new RuntimeException('Join form accepted a missing CSRF token.');
    }

    while ($rateCount($pdo, 'join') < 15) {
        list($page, $token) = $freshPage('join.php');
        $invalid = $request('/join.php', $page['cookies'], [
            'csrf' => $token, 'website' => '', 'application_type' => 'member',
            'full_name' => 'Join Rate Probe', 'email' => 'invalid-email',
        ]);
        if ($invalid['status'] !== 200 || strpos($invalid['body'], 'ইমেইল ঠিকানা সঠিক নয়।') === false) {
            throw new RuntimeException('Join network rate limit activated before its configured threshold.');
        }
    }
    list($rateJoinPage, $rateJoinToken) = $freshPage('join.php');
    $joinRateBlocked = $request('/join.php', $rateJoinPage['cookies'], [
        'csrf' => $rateJoinToken, 'website' => '', 'application_type' => 'member',
        'full_name' => 'Join Rate Limited', 'email' => 'blocked@example.invalid',
    ]);
    if ($joinRateBlocked['status'] !== 200 || strpos($joinRateBlocked['body'], 'এই নেটওয়ার্ক থেকে সাময়িকভাবে অনেক আবেদন পাঠানো হয়েছে') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== 1) {
        throw new RuntimeException('Join network rate limiter did not block the request after 15 attempts.');
    }

    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='public_rate_limits'")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('ip_address', $columns, true) || in_array('raw_ip', $columns, true)) {
        throw new RuntimeException('Public rate-limit table stores a raw IP address.');
    }

    echo "PASS: Public Contact and Join form authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: contact/member/volunteer intake, pending state, CSRF rotation, honeypot, validation, per-session cooldown, hashed identifiers and network rate limits\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
