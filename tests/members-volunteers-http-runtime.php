<?php
declare(strict_types=1);

/**
 * Members + Volunteers authenticated HTTP/MySQL runtime acceptance.
 * Uses only a disposable CI database and synthetic accounts. Never targets production.
 */
$root = dirname(__DIR__);
$host = getenv('MEMBERS_VOLUNTEERS_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('MEMBERS_VOLUNTEERS_TEST_DB_NAME') ?: 'members_volunteers_http_test';
$user = getenv('MEMBERS_VOLUNTEERS_TEST_DB_USER') ?: 'root';
$password = getenv('MEMBERS_VOLUNTEERS_TEST_DB_PASSWORD') ?: '';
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
if (is_file($configPath)) {
    throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
}
$config = [
    'app_name' => 'Members and Volunteers HTTP CI',
    'base_url' => 'http://127.0.0.1:18769',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-members-volunteers-' . getmypid() . '.log';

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
        CONSTRAINT fk_members_volunteers_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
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

    $syntheticPassword = 'CI-MV-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $accountInsert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $accountInsert->execute(['CI Content Editor', 'mv-editor@example.invalid', $hash, 'editor', 'active']);
    $accountInsert->execute(['CI Accounts User', 'mv-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18769', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) {
        throw new RuntimeException('Could not start isolated Members/Volunteers HTTP server.');
    }

    $request = static function (string $path, array $cookies = [], ?array $post = null): array {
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
        $body = @file_get_contents('http://127.0.0.1:18769/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) {
            throw new RuntimeException('Admin CSRF token was not rendered.');
        }
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $syntheticPassword): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $syntheticPassword,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };
    $assertRedirect = static function (array $response, string $label): void {
        if ($response['status'] !== 302) throw new RuntimeException($label . ' did not redirect after save: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 300));
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18769/admin/index.php') !== false) {
            $ready = true;
            break;
        }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Members/Volunteers HTTP server did not become ready.');

    $editor = $login('mv-editor@example.invalid');
    $accounts = $login('mv-accounts@example.invalid');
    if ($request('/admin/members.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Members route was not redirected.');
    if ($request('/admin/volunteers.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Volunteers route was not redirected.');
    foreach (['members.php', 'volunteers.php'] as $route) {
        $denied = $request('/admin/' . $route, $accounts);
        if ($denied['status'] !== 403) throw new RuntimeException('Accounts role unexpectedly accessed ' . $route . ': HTTP ' . $denied['status']);
        $allowed = $request('/admin/' . $route, $editor);
        if ($allowed['status'] !== 200) throw new RuntimeException('Editor could not load ' . $route . ': HTTP ' . $allowed['status']);
    }

    // Members: create, validation, CSRF, edit, status, search/filter and audit persistence.
    $page = $request('/admin/members.php', $editor);
    $memberToken = $csrf($page['body']);
    $created = $request('/admin/members.php', $editor, [
        'csrf' => $memberToken, 'action' => 'create', 'full_name' => 'Runtime Member Original',
        'phone' => '01700000001', 'email' => 'runtime-member@example.invalid', 'area' => 'Maoha',
    ]);
    $assertRedirect($created, 'Member create');
    $member = $pdo->query("SELECT id,member_code,full_name,status FROM members WHERE email='runtime-member@example.invalid'")->fetch();
    if (!$member || $member['status'] !== 'pending' || strpos((string) $member['member_code'], 'MMF-') !== 0) {
        throw new RuntimeException('Member create did not persist the expected pending record and generated code.');
    }
    $memberId = (int) $member['id'];

    $beforeMembers = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
    $page = $request('/admin/members.php', $editor);
    $invalid = $request('/admin/members.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'full_name' => '',
        'email' => 'not-an-email',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'সদস্যের নাম লিখুন') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeMembers) {
        throw new RuntimeException('Invalid Member input was not rejected without persistence.');
    }
    $noCsrf = $request('/admin/members.php', $editor, [
        'action' => 'create', 'full_name' => 'CSRF Must Fail',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই করা যায়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeMembers) {
        throw new RuntimeException('Member create accepted a missing CSRF token or changed data.');
    }

    $page = $request('/admin/members.php', $editor);
    $edit = $request('/admin/members.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'edit', 'member_id' => (string) $memberId,
        'full_name' => 'Runtime Member Edited', 'phone' => '01700000002',
        'email' => 'runtime-member-edited@example.invalid', 'area' => 'Ward 01',
    ]);
    $assertRedirect($edit, 'Member edit');
    $memberAfterEdit = $pdo->query('SELECT full_name,phone,area FROM members WHERE id=' . $memberId)->fetch();
    if (!$memberAfterEdit || $memberAfterEdit['full_name'] !== 'Runtime Member Edited'
        || $memberAfterEdit['phone'] !== '01700000002' || $memberAfterEdit['area'] !== 'Ward 01') {
        throw new RuntimeException('Member edit did not persist all changed fields.');
    }

    $page = $request('/admin/members.php', $editor);
    $status = $request('/admin/members.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'status', 'member_id' => (string) $memberId,
        'status' => 'approved',
    ]);
    $assertRedirect($status, 'Member status update');
    $memberStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id=' . $memberId)->fetch();
    if (!$memberStatus || $memberStatus['status'] !== 'approved' || empty($memberStatus['approved_at'])) {
        throw new RuntimeException('Member approval status or approved_at timestamp did not persist.');
    }
    $search = $request('/admin/members.php?q=' . rawurlencode('Runtime Member Edited') . '&status=approved', $editor);
    if ($search['status'] !== 200 || strpos($search['body'], 'Runtime Member Edited') === false
        || strpos($search['body'], '1টি ফলাফল') === false) {
        throw new RuntimeException('Member search and approved filter did not return the edited record.');
    }
    $memberAudit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE entity_type='member' AND entity_id=? AND action IN ('member_created','member_updated','member_status_changed')");
    $memberAudit->execute([$memberId]);
    if ((int) $memberAudit->fetchColumn() !== 3) throw new RuntimeException('Member create/edit/status audit events were not all persisted.');

    // Volunteers: create, validation, CSRF, edit, status, search/filter and audit persistence.
    $page = $request('/admin/volunteers.php', $editor);
    $volunteerToken = $csrf($page['body']);
    $created = $request('/admin/volunteers.php', $editor, [
        'csrf' => $volunteerToken, 'action' => 'create', 'full_name' => 'Runtime Volunteer Original',
        'phone' => '01700000003', 'email' => 'runtime-volunteer@example.invalid',
        'area' => 'Maoha', 'interests' => 'Education and community service',
    ]);
    $assertRedirect($created, 'Volunteer create');
    $volunteer = $pdo->query("SELECT id,full_name,status FROM volunteers WHERE email='runtime-volunteer@example.invalid'")->fetch();
    if (!$volunteer || $volunteer['status'] !== 'pending') throw new RuntimeException('Volunteer create did not persist a pending record.');
    $volunteerId = (int) $volunteer['id'];

    $beforeVolunteers = (int) $pdo->query('SELECT COUNT(*) FROM volunteers')->fetchColumn();
    $page = $request('/admin/volunteers.php', $editor);
    $invalid = $request('/admin/volunteers.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'full_name' => 'Invalid Volunteer',
        'email' => 'not-an-email',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'ইমেইল ঠিকানা সঠিক নয়') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM volunteers')->fetchColumn() !== $beforeVolunteers) {
        throw new RuntimeException('Invalid Volunteer email was not rejected without persistence.');
    }
    $noCsrf = $request('/admin/volunteers.php', $editor, [
        'action' => 'create', 'full_name' => 'CSRF Must Fail Volunteer',
    ]);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই করা যায়নি') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM volunteers')->fetchColumn() !== $beforeVolunteers) {
        throw new RuntimeException('Volunteer create accepted a missing CSRF token or changed data.');
    }

    $page = $request('/admin/volunteers.php', $editor);
    $edit = $request('/admin/volunteers.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'edit', 'volunteer_id' => (string) $volunteerId,
        'full_name' => 'Runtime Volunteer Edited', 'phone' => '01700000004',
        'email' => 'runtime-volunteer-edited@example.invalid', 'area' => 'Ward 02',
        'interests' => 'Digital literacy and youth outreach',
    ]);
    $assertRedirect($edit, 'Volunteer edit');
    $volunteerAfterEdit = $pdo->query('SELECT full_name,phone,area,interests FROM volunteers WHERE id=' . $volunteerId)->fetch();
    if (!$volunteerAfterEdit || $volunteerAfterEdit['full_name'] !== 'Runtime Volunteer Edited'
        || $volunteerAfterEdit['phone'] !== '01700000004' || $volunteerAfterEdit['area'] !== 'Ward 02'
        || $volunteerAfterEdit['interests'] !== 'Digital literacy and youth outreach') {
        throw new RuntimeException('Volunteer edit did not persist all changed fields.');
    }

    $page = $request('/admin/volunteers.php', $editor);
    $status = $request('/admin/volunteers.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'status', 'volunteer_id' => (string) $volunteerId,
        'status' => 'approved',
    ]);
    $assertRedirect($status, 'Volunteer status update');
    $volunteerStatus = $pdo->query('SELECT status FROM volunteers WHERE id=' . $volunteerId)->fetchColumn();
    if ($volunteerStatus !== 'approved') throw new RuntimeException('Volunteer approval status did not persist.');
    $search = $request('/admin/volunteers.php?q=' . rawurlencode('Runtime Volunteer Edited') . '&status=approved', $editor);
    if ($search['status'] !== 200 || strpos($search['body'], 'Runtime Volunteer Edited') === false
        || strpos($search['body'], '1টি ফলাফল') === false) {
        throw new RuntimeException('Volunteer search and approved filter did not return the edited record.');
    }
    $volunteerAudit = $pdo->prepare("SELECT COUNT(*) FROM audit_logs WHERE entity_type='volunteer' AND entity_id=? AND action IN ('volunteer_created','volunteer_updated','volunteer_status_changed')");
    $volunteerAudit->execute([$volunteerId]);
    if ((int) $volunteerAudit->fetchColumn() !== 3) throw new RuntimeException('Volunteer create/edit/status audit events were not all persisted.');

    // Force the required audit write to fail; each module must roll back its preceding INSERT.
    $pdo->exec("CREATE TRIGGER mv_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('member_created','volunteer_created') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $memberCountBeforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
    $page = $request('/admin/members.php', $editor);
    $failedMember = $request('/admin/members.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'full_name' => 'Rollback Member',
        'email' => 'rollback-member@example.invalid',
    ]);
    if ($failedMember['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $memberCountBeforeRollback
        || (int) $pdo->query("SELECT COUNT(*) FROM members WHERE email='rollback-member@example.invalid'")->fetchColumn() !== 0) {
        throw new RuntimeException('Member create was not rolled back when its required audit write failed.');
    }
    $volunteerCountBeforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM volunteers')->fetchColumn();
    $page = $request('/admin/volunteers.php', $editor);
    $failedVolunteer = $request('/admin/volunteers.php', $editor, [
        'csrf' => $csrf($page['body']), 'action' => 'create', 'full_name' => 'Rollback Volunteer',
        'email' => 'rollback-volunteer@example.invalid',
    ]);
    if ($failedVolunteer['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM volunteers')->fetchColumn() !== $volunteerCountBeforeRollback
        || (int) $pdo->query("SELECT COUNT(*) FROM volunteers WHERE email='rollback-volunteer@example.invalid'")->fetchColumn() !== 0) {
        throw new RuntimeException('Volunteer create was not rolled back when its required audit write failed.');
    }
    $pdo->exec('DROP TRIGGER mv_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Members and Volunteers authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: login/session, role deny, CRUD, validation, CSRF, status, search/filter, audit persistence and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS mv_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
