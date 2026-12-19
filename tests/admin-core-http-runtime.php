<?php
declare(strict_types=1);

/**
 * Admin Core authenticated HTTP runtime acceptance.
 * Synthetic accounts and disposable CI MySQL only.
 */
$root = dirname(__DIR__);
$host = getenv('ADMIN_CORE_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('ADMIN_CORE_TEST_DB_NAME') ?: 'admin_core_http_test';
$user = getenv('ADMIN_CORE_TEST_DB_USER') ?: 'root';
$password = getenv('ADMIN_CORE_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Admin Core HTTP CI',
    'base_url' => 'http://127.0.0.1:18780',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-admin-core-' . getmypid() . '.log';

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
        CONSTRAINT fk_admin_core_audit_user
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE members (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        member_code VARCHAR(40) NOT NULL,
        full_name VARCHAR(180) NOT NULL,
        phone VARCHAR(30) NULL,
        email VARCHAR(190) NULL,
        area VARCHAR(180) NULL,
        status ENUM('pending','approved','rejected','inactive') NOT NULL DEFAULT 'pending',
        approved_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_members_member_code(member_code)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $editorPassword = 'CI-Admin-Core-Old-' . bin2hex(random_bytes(8));
    $accountsPassword = 'CI-Admin-Core-Accounts-' . bin2hex(random_bytes(8));
    $lockedPassword = 'CI-Admin-Core-Locked-' . bin2hex(random_bytes(8));
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['CI Core Editor', 'core-editor@example.invalid', password_hash($editorPassword, PASSWORD_DEFAULT), 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Core Accounts', 'core-accounts@example.invalid', password_hash($accountsPassword, PASSWORD_DEFAULT), 'accounts', 'active']);
    $accountsId = (int) $pdo->lastInsertId();
    $insert->execute(['CI Locked Login', 'core-locked@example.invalid', password_hash($lockedPassword, PASSWORD_DEFAULT), 'reviewer', 'active']);
    $lockedId = (int) $pdo->lastInsertId();

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18780', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Admin Core HTTP server.');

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
        $body = @file_get_contents('http://127.0.0.1:18780/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Admin Core CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email, string $passwordValue) use ($request, $csrf): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login page failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => $email, 'password' => $passwordValue,
        ]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Admin login failed for ' . $email . ': HTTP ' . $result['status'] . '; ' . substr(strip_tags($result['body']), 0, 250));
        }
        return $result;
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18780/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Admin Core HTTP server did not become ready.');

    // Login CSRF, session rotation, password policy and fingerprint refresh.
    $loginPage = $request('/admin/index.php');
    if ($loginPage['status'] !== 200) throw new RuntimeException('Admin login page did not load.');
    $initialSession = $loginPage['cookies']['madokmukto_admin'] ?? '';
    $csrfFailure = $request('/admin/index.php', $loginPage['cookies'], [
        'email' => 'core-editor@example.invalid', 'password' => $editorPassword,
    ]);
    if ($csrfFailure['status'] !== 200 || strpos($csrfFailure['body'], 'সেশন যাচাই করা যায়নি') === false) {
        throw new RuntimeException('Admin login accepted a missing CSRF token.');
    }
    $successful = $request('/admin/index.php', $loginPage['cookies'], [
        'csrf' => $csrf($loginPage['body']), 'email' => 'core-editor@example.invalid', 'password' => $editorPassword,
    ]);
    if ($successful['status'] !== 302 || strpos(implode("\n", $successful['headers']), 'Location: index.php?page=dashboard') === false) {
        throw new RuntimeException('Valid Admin login failed.');
    }
    $editorCookies = $successful['cookies'];
    $rotatedSession = $editorCookies['madokmukto_admin'] ?? '';
    if ($initialSession === '' || $rotatedSession === '' || $initialSession === $rotatedSession) {
        throw new RuntimeException('Successful login did not rotate the PHP session identifier.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=' . $editorId . " AND action='admin_login'")->fetchColumn() !== 1) {
        throw new RuntimeException('Successful Admin login audit event was not persisted.');
    }
    if (empty($pdo->query('SELECT last_login_at FROM admin_users WHERE id=' . $editorId)->fetchColumn())) {
        throw new RuntimeException('Successful Admin login did not update last_login_at.');
    }

    $editorDashboard = $request('/admin/index.php?page=dashboard&period=invalid', $editorCookies);
    if ($editorDashboard['status'] !== 200 || strpos($editorDashboard['body'], 'স্বাগতম, CI Core Editor') === false
        || strpos($editorDashboard['body'], 'সদস্য ব্যবস্থাপনা') === false
        || strpos($editorDashboard['body'], 'আর্থিক ব্যবস্থাপনা') !== false
        || strpos($editorDashboard['body'], 'নিরাপত্তা অডিট') !== false) {
        throw new RuntimeException('Editor Dashboard did not render role-aware content and links.');
    }
    $accountsLogin = $login('core-accounts@example.invalid', $accountsPassword);
    $accountsDashboard = $request('/admin/index.php?page=dashboard&period=7', $accountsLogin['cookies']);
    if ($accountsDashboard['status'] !== 200 || strpos($accountsDashboard['body'], 'ভূমিকা: হিসাব কর্মকর্তা') === false
        || strpos($accountsDashboard['body'], 'আর্থিক ব্যবস্থাপনা') === false
        || strpos($accountsDashboard['body'], 'সদস্য ব্যবস্থাপনা') !== false) {
        throw new RuntimeException('Accounts Dashboard did not render its finance-only role boundary.');
    }

    // Account password change: current-password, policy, confirmation, CSRF, audit and active-session continuity.
    $accountPage = $request('/admin/account.php', $editorCookies);
    if ($accountPage['status'] !== 200 || strpos($accountPage['body'], 'পাসওয়ার্ড পরিবর্তন') === false) {
        throw new RuntimeException('Own Account page did not load.');
    }
    $accountToken = $csrf($accountPage['body']);
    $wrongCurrent = $request('/admin/account.php', $editorCookies, [
        'csrf' => $accountToken, 'current_password' => 'wrong-current',
        'new_password' => 'CI-Admin-Core-New-Password-2026', 'confirm_password' => 'CI-Admin-Core-New-Password-2026',
    ]);
    if ($wrongCurrent['status'] !== 200 || strpos($wrongCurrent['body'], 'বর্তমান পাসওয়ার্ড সঠিক নয়।') === false) {
        throw new RuntimeException('Account password change accepted an incorrect current password.');
    }
    $shortPassword = $request('/admin/account.php', $editorCookies, [
        'csrf' => $accountToken, 'current_password' => $editorPassword,
        'new_password' => 'short', 'confirm_password' => 'short',
    ]);
    if ($shortPassword['status'] !== 200 || strpos($shortPassword['body'], '১২–৭২ বাইটের') === false) {
        throw new RuntimeException('Account password change accepted a short password.');
    }
    $newPassword = 'CI-Admin-Core-New-Password-2026';
    $changed = $request('/admin/account.php', $editorCookies, [
        'csrf' => $accountToken, 'current_password' => $editorPassword,
        'new_password' => $newPassword, 'confirm_password' => $newPassword,
    ]);
    if ($changed['status'] !== 200 || strpos($changed['body'], 'আপনার পাসওয়ার্ড সফলভাবে পরিবর্তন হয়েছে।') === false) {
        throw new RuntimeException('Valid Account password change failed.');
    }
    $afterChangeCookies = $changed['cookies'];
    if (($afterChangeCookies['madokmukto_admin'] ?? '') === $rotatedSession) {
        throw new RuntimeException('Password change did not rotate the authenticated session ID.');
    }
    $accountAgain = $request('/admin/account.php', $afterChangeCookies);
    if ($accountAgain['status'] !== 200) throw new RuntimeException('Password change did not refresh the current session fingerprint.');
    $storedHash = (string) $pdo->query('SELECT password_hash FROM admin_users WHERE id=' . $editorId)->fetchColumn();
    if (!password_verify($newPassword, $storedHash) || password_verify($editorPassword, $storedHash)) {
        throw new RuntimeException('Password change did not replace the stored password hash.');
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=' . $editorId . " AND action='admin_password_changed'")->fetchColumn() !== 1) {
        throw new RuntimeException('Admin password change audit event was not persisted.');
    }

    // Member Management authenticated HTTP lifecycle: Editor is allowed; Accounts is denied.
    $memberEditorCookies = $afterChangeCookies;
    $memberPage = $request('/admin/members.php', $memberEditorCookies);
    if ($memberPage['status'] !== 200 || strpos($memberPage['body'], 'সদস্য ব্যবস্থাপনা') === false) {
        throw new RuntimeException('Authorized Editor could not open Admin Member Management.');
    }
    if ($request('/admin/members.php', $accountsLogin['cookies'])['status'] !== 403) {
        throw new RuntimeException('Accounts role unexpectedly accessed Admin Member Management.');
    }
    $beforeAccountsPost = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
    $accountsPost = $request('/admin/members.php', $accountsLogin['cookies'], [
        'action'=>'create','full_name'=>'Forbidden CI Member','phone'=>'01700000000',
        'email'=>'forbidden-member@example.invalid','area'=>'CI Test Area',
    ]);
    if ($accountsPost['status'] !== 403 || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeAccountsPost) {
        throw new RuntimeException('Accounts role POST unexpectedly changed member data.');
    }
    $memberToken = $csrf($memberPage['body']);
    $memberPayload = ['action'=>'create','full_name'=>'CI Synthetic Member','phone'=>'01700000000','email'=>'member-ci@example.invalid','area'=>'CI Test Area'];
    $beforeRejectedCreate = (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn();
    $rejectedCreate = $request('/admin/members.php', $memberEditorCookies, array_merge($memberPayload, ['csrf'=>'invalid-token']));
    if ($rejectedCreate['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeRejectedCreate) {
        throw new RuntimeException('Member create with invalid CSRF changed persistent data.');
    }
    $invalidCreate = $request('/admin/members.php', $memberEditorCookies, array_merge($memberPayload, ['csrf'=>$memberToken, 'email'=>'not-an-email']));
    if ($invalidCreate['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeRejectedCreate) {
        throw new RuntimeException('Member create accepted an invalid email or changed persistent data.');
    }
    $emptyNameCreate = $request('/admin/members.php', $memberEditorCookies, array_merge($memberPayload, ['csrf'=>$memberToken, 'full_name'=>'   ']));
    if ($emptyNameCreate['status'] !== 200 || (int) $pdo->query('SELECT COUNT(*) FROM members')->fetchColumn() !== $beforeRejectedCreate) {
        throw new RuntimeException('Member create accepted an empty name or changed persistent data.');
    }
    $created = $request('/admin/members.php', $memberEditorCookies, array_merge($memberPayload, ['csrf'=>$memberToken]));
    if ($created['status'] !== 302 || strpos(implode("\\n", $created['headers']), 'Location: members.php?saved=1') === false) throw new RuntimeException('Member create failed.');
    $member = $pdo->query("SELECT id,member_code,full_name,status,approved_at FROM members WHERE email='member-ci@example.invalid'")->fetch();
    if (!$member || $member['status'] !== 'pending' || $member['member_code'] === '' || $member['approved_at'] !== null) throw new RuntimeException('New member was not stored as pending with a generated code.');
    $memberId = (int) $member['id'];
    if ((int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_created' AND entity_type='member' AND entity_id=".$memberId)->fetchColumn() !== 1) throw new RuntimeException('Member create audit missing.');

    $editPage = $request('/admin/members.php', $memberEditorCookies);
    $beforeRejectedEdit = $pdo->query('SELECT full_name,phone,email,area FROM members WHERE id='.$memberId)->fetch();
    $rejectedEdit = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>'invalid-token','action'=>'edit','member_id'=>(string)$memberId,
        'full_name'=>'Must Not Persist','phone'=>'01900000000','email'=>'must-not-persist@example.invalid','area'=>'Rejected Edit',
    ]);
    $afterRejectedEdit = $pdo->query('SELECT full_name,phone,email,area FROM members WHERE id='.$memberId)->fetch();
    if ($rejectedEdit['status'] !== 200 || $afterRejectedEdit !== $beforeRejectedEdit) {
        throw new RuntimeException('Member edit with invalid CSRF changed persistent data.');
    }
    $invalidEmailEdit = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($editPage['body']),'action'=>'edit','member_id'=>(string)$memberId,
        'full_name'=>'Must Not Persist','phone'=>'01900000000','email'=>'invalid-email','area'=>'Rejected Edit',
    ]);
    $afterInvalidEmailEdit = $pdo->query('SELECT full_name,phone,email,area FROM members WHERE id='.$memberId)->fetch();
    if ($invalidEmailEdit['status'] !== 200 || $afterInvalidEmailEdit !== $beforeRejectedEdit) {
        throw new RuntimeException('Member edit accepted an invalid email or changed persistent data.');
    }
    $edited = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($editPage['body']),'action'=>'edit','member_id'=>(string)$memberId,
        'full_name'=>'CI Synthetic Member Updated','phone'=>'01800000000','email'=>'member-ci-updated@example.invalid','area'=>'Updated CI Area',
    ]);
    if ($edited['status'] !== 302 || strpos(implode("\\n", $edited['headers']), 'Location: members.php?saved=1') === false) throw new RuntimeException('Member edit failed.');
    $editedMember = $pdo->query('SELECT full_name,phone,email,area FROM members WHERE id='.$memberId)->fetch();
    if (!$editedMember || $editedMember['full_name'] !== 'CI Synthetic Member Updated' || $editedMember['phone'] !== '01800000000' || $editedMember['email'] !== 'member-ci-updated@example.invalid' || $editedMember['area'] !== 'Updated CI Area') throw new RuntimeException('Member edit values were not persisted.');
    if ((int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_updated' AND entity_id=".$memberId)->fetchColumn() !== 1) throw new RuntimeException('Member edit audit missing.');
    $beforeMissingEditAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_updated'")->fetchColumn();
    $missingEdit = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($editPage['body']),'action'=>'edit','member_id'=>'999999999',
        'full_name'=>'Nonexistent Member','phone'=>'01800000000','email'=>'missing@example.invalid','area'=>'Missing Area',
    ]);
    $afterMissingEditAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_updated'")->fetchColumn();
    if ($missingEdit['status'] !== 200 || $afterMissingEditAudit !== $beforeMissingEditAudit
        || strpos($missingEdit['body'], 'সদস্যটি পাওয়া যায়নি।') === false) {
        throw new RuntimeException('Editing a nonexistent member was reported or audited as a successful update.');
    }

    $statusPage = $request('/admin/members.php', $memberEditorCookies);
    $statusToken = $csrf($statusPage['body']);
    $badStatus = $request('/admin/members.php', $memberEditorCookies, ['csrf'=>$statusToken,'action'=>'status','member_id'=>(string)$memberId,'status'=>'unknown']);
    if ($badStatus['status'] !== 200 || $pdo->query('SELECT status FROM members WHERE id='.$memberId)->fetchColumn() !== 'pending') throw new RuntimeException('Invalid member status changed persistent data.');
    $beforeRejectedStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    $rejectedStatus = $request('/admin/members.php', $memberEditorCookies, ['csrf'=>'invalid-token','action'=>'status','member_id'=>(string)$memberId,'status'=>'approved']);
    $afterRejectedStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    if ($rejectedStatus['status'] !== 200 || $afterRejectedStatus !== $beforeRejectedStatus) {
        throw new RuntimeException('Member status change with invalid CSRF changed persistent data.');
    }
    $approved = $request('/admin/members.php', $memberEditorCookies, ['csrf'=>$statusToken,'action'=>'status','member_id'=>(string)$memberId,'status'=>'approved']);
    if ($approved['status'] !== 302 || strpos(implode("\\n", $approved['headers']), 'Location: members.php?saved=1') === false) throw new RuntimeException('Member approval failed.');
    $approvedMember = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    if (!$approvedMember || $approvedMember['status'] !== 'approved' || empty($approvedMember['approved_at'])) throw new RuntimeException('Member approval timestamp/status was not persisted.');
    if ((int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_status_changed' AND entity_id=".$memberId)->fetchColumn() !== 1) throw new RuntimeException('Member status audit missing.');
    // No-op edits and repeated status submissions must not create misleading audit events.
    $beforeNoopEditAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_updated' AND entity_id=".$memberId)->fetchColumn();
    $noopEdit = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($statusPage['body']),'action'=>'edit','member_id'=>(string)$memberId,
        'full_name'=>'CI Synthetic Member Updated','phone'=>'01800000000','email'=>'member-ci-updated@example.invalid','area'=>'Updated CI Area',
    ]);
    $afterNoopEditAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_updated' AND entity_id=".$memberId)->fetchColumn();
    if ($noopEdit['status'] !== 302 || strpos(implode("\\n", $noopEdit['headers']), 'Location: members.php?saved=1&result=unchanged') === false
        || $afterNoopEditAudit !== $beforeNoopEditAudit) {
        throw new RuntimeException('No-op member edit did not redirect safely or created an audit event.');
    }

    $beforeNoopStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    $beforeNoopStatusAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_status_changed' AND entity_id=".$memberId)->fetchColumn();
    $noopStatus = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($statusPage['body']),'action'=>'status','member_id'=>(string)$memberId,'status'=>'approved',
    ]);
    $afterNoopStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    $afterNoopStatusAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_status_changed' AND entity_id=".$memberId)->fetchColumn();
    if ($noopStatus['status'] !== 302 || strpos(implode("\\n", $noopStatus['headers']), 'Location: members.php?saved=1&result=unchanged') === false
        || $afterNoopStatus !== $beforeNoopStatus || $afterNoopStatusAudit !== $beforeNoopStatusAudit) {
        throw new RuntimeException('No-op member status submission did not redirect safely or changed state/audit.');
    }
    $noopResultPage = $request('/admin/members.php?saved=1&result=unchanged', $memberEditorCookies);
    if ($noopResultPage['status'] !== 200 || strpos($noopResultPage['body'], 'তথ্যের কোনো পরিবর্তন প্রয়োজন হয়নি।') === false
        || strpos($noopResultPage['body'], 'সদস্যের তথ্য সংরক্ষণ করা হয়েছে।') !== false) {
        throw new RuntimeException('Member no-op result was replaced by the generic saved banner after redirect.');
    }

    $beforeMissingStatusAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_status_changed'")->fetchColumn();
    $missingStatus = $request('/admin/members.php', $memberEditorCookies, [
        'csrf'=>$csrf($statusPage['body']),'action'=>'status','member_id'=>'999999999','status'=>'approved',
    ]);
    $afterMissingStatusAudit = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=".$editorId." AND action='member_status_changed'")->fetchColumn();
    $memberAfterMissingStatus = $pdo->query('SELECT status,approved_at FROM members WHERE id='.$memberId)->fetch();
    if ($missingStatus['status'] !== 302
        || strpos(implode("\\n", $missingStatus['headers']), 'Location: members.php?saved=1') === false
        || $afterMissingStatusAudit !== $beforeMissingStatusAudit
        || $memberAfterMissingStatus !== $beforeNoopStatus) {
        throw new RuntimeException('Changing status for a nonexistent member changed state/audit or failed the safe redirect.');
    }

    // Logout must be POST + CSRF, record an audit event, clear the cookie and revoke access.
    $logoutGet = $request('/admin/logout.php', $afterChangeCookies);
    if ($logoutGet['status'] !== 405) throw new RuntimeException('Logout accepted a GET request.');
    $logoutNoCsrf = $request('/admin/logout.php', $afterChangeCookies, []);
    if ($logoutNoCsrf['status'] !== 405) throw new RuntimeException('Logout accepted a missing CSRF token.');
    $accountPage = $request('/admin/account.php', $afterChangeCookies);
    $logout = $request('/admin/logout.php', $afterChangeCookies, ['csrf' => $csrf($accountPage['body'])]);
    if ($logout['status'] !== 302 || strpos(implode("\n", $logout['headers']), 'Location: index.php') === false) {
        throw new RuntimeException('Valid Admin logout did not redirect to login.');
    }
    if (isset($logout['cookies']['madokmukto_admin'])) throw new RuntimeException('Logout did not clear the authenticated session cookie.');
    $afterLogout = $request('/admin/account.php', $logout['cookies']);
    if ($afterLogout['status'] !== 302) throw new RuntimeException('Logged-out session retained access to protected Account page.');
    if ((int) $pdo->query('SELECT COUNT(*) FROM audit_logs WHERE admin_user_id=' . $editorId . " AND action='admin_logout'")->fetchColumn() !== 1) {
        throw new RuntimeException('Admin logout audit event was not persisted.');
    }

    // Rate-limit lockout is tested last because its IP bucket intentionally blocks all further logins.
    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $page = $request('/admin/index.php');
        $failed = $request('/admin/index.php', $page['cookies'], [
            'csrf' => $csrf($page['body']), 'email' => 'core-locked@example.invalid',
            'password' => 'wrong-password-' . $attempt,
        ]);
        if ($failed['status'] !== 200 || strpos($failed['body'], 'লগইন তথ্য সঠিক নয়') === false) {
            throw new RuntimeException('Invalid login attempt did not record the expected safe error at attempt ' . $attempt . '.');
        }
    }
    $lockedPage = $request('/admin/index.php');
    $lockedAttempt = $request('/admin/index.php', $lockedPage['cookies'], [
        'csrf' => $csrf($lockedPage['body']), 'email' => 'core-locked@example.invalid',
        'password' => $lockedPassword,
    ]);
    if ($lockedAttempt['status'] !== 200 || strpos($lockedAttempt['body'], 'অতিরিক্ত ভুল চেষ্টার কারণে') === false) {
        throw new RuntimeException('Admin login rate limit did not lock the account/IP after repeated failures.');
    }
    $lockedBuckets = $pdo->query("SELECT COUNT(*) FROM admin_login_limits WHERE locked_until IS NOT NULL AND locked_until > NOW()")->fetchColumn();
    if ((int) $lockedBuckets < 1) throw new RuntimeException('Login lockout did not persist a locked rate-limit bucket.');

    echo "PASS: Admin Core authenticated HTTP runtime acceptance\n";
    echo "PASS: login CSRF, session rotation, role-aware dashboard, own password change, fingerprint refresh, POST/CSRF logout, audit and login rate limit\n";
} finally {
    if (is_resource($server)) { proc_terminate($server); proc_close($server); }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
