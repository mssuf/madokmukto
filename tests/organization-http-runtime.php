<?php
declare(strict_types=1);

/**
 * Organization Management authenticated HTTP/MySQL runtime acceptance.
 * All records and identities are synthetic; the database is a disposable CI service.
 */
$root = dirname(__DIR__);
$host = getenv('ORGANIZATION_TEST_DB_HOST') ?: '127.0.0.1';
$name = getenv('ORGANIZATION_TEST_DB_NAME') ?: 'organization_http_test';
$user = getenv('ORGANIZATION_TEST_DB_USER') ?: 'root';
$password = getenv('ORGANIZATION_TEST_DB_PASSWORD') ?: '';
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
    'app_name' => 'Organization HTTP CI',
    'base_url' => 'http://127.0.0.1:18770',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $user, 'password' => $password, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$triggerCreated = false;
$logPath = sys_get_temp_dir() . '/madokmukto-organization-' . getmypid() . '.log';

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
        CONSTRAINT fk_organization_audit_admin
          FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $migration = file_get_contents($root . '/database/migrations/022_organization_structure.sql');
    if (!is_string($migration) || trim($migration) === '') {
        throw new RuntimeException('Organization migration 022 is missing or empty.');
    }
    foreach (array_filter(array_map('trim', explode(';', $migration))) as $statement) {
        $pdo->exec($statement);
    }

    $syntheticPassword = 'CI-ORG-' . bin2hex(random_bytes(18));
    $hash = password_hash($syntheticPassword, PASSWORD_DEFAULT);
    $accountInsert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $accountInsert->execute(['CI Organization Editor', 'org-editor@example.invalid', $hash, 'editor', 'active']);
    $editorId = (int) $pdo->lastInsertId();
    $accountInsert->execute(['CI Organization Accounts', 'org-accounts@example.invalid', $hash, 'accounts', 'active']);

    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:18770', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) {
        throw new RuntimeException('Could not start isolated Organization HTTP server.');
    }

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
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) {
            throw new RuntimeException('Organization Admin CSRF token was not rendered.');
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
        if ($response['status'] !== 302 || strpos(implode("\n", $response['headers']), 'Location: organization.php?saved=1') === false) {
            throw new RuntimeException($label . ' did not redirect after save: HTTP ' . $response['status'] . '; ' . substr(strip_tags($response['body']), 0, 300));
        }
    };
    $pageWithToken = static function (array $cookies) use ($request, $csrf): array {
        $page = $request('/admin/organization.php', $cookies);
        if ($page['status'] !== 200) throw new RuntimeException('Organization page failed: HTTP ' . $page['status']);
        return [$page, $csrf($page['body'])];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18770/admin/index.php') !== false) {
            $ready = true;
            break;
        }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Organization HTTP server did not become ready.');

    $editor = $login('org-editor@example.invalid');
    $accounts = $login('org-accounts@example.invalid');
    if ($request('/admin/organization.php')['status'] !== 302) {
        throw new RuntimeException('Unauthenticated Organization route was not redirected.');
    }
    $denied = $request('/admin/organization.php', $accounts);
    if ($denied['status'] !== 403) throw new RuntimeException('Accounts role unexpectedly accessed Organization: HTTP ' . $denied['status']);
    list($page, $token) = $pageWithToken($editor);
    if (strpos($page['body'], 'কমিটি ও বিভাগ ব্যবস্থাপনা') === false) {
        throw new RuntimeException('Organization management page did not render the expected module.');
    }

    // Department create, validation, duplicate-code protection and update.
    $created = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_department', 'id' => '0',
        'name_bn' => 'পরীক্ষামূলক বিভাগ', 'name_en' => 'Runtime Department',
        'department_code' => 'CI-ORG-01', 'description' => 'Synthetic runtime department',
        'status' => 'active',
    ]);
    $assertRedirect($created, 'Department create');
    $department = $pdo->query("SELECT id,name_bn,department_code,status FROM departments WHERE department_code='CI-ORG-01'")->fetch();
    if (!$department || $department['name_bn'] !== 'পরীক্ষামূলক বিভাগ' || $department['status'] !== 'active') {
        throw new RuntimeException('Department create did not persist expected data.');
    }
    $departmentId = (int) $department['id'];

    list($page, $token) = $pageWithToken($editor);
    $beforeDepartments = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    $invalid = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_department', 'id' => '0',
        'name_bn' => '', 'department_code' => 'bad code', 'status' => 'active',
    ]);
    if ($invalid['status'] !== 200 || strpos($invalid['body'], 'বিভাগের নাম, ইউনিক কোড অথবা অবস্থা সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn() !== $beforeDepartments) {
        throw new RuntimeException('Invalid Department input was not rejected without persistence.');
    }
    list($page, $token) = $pageWithToken($editor);
    $duplicate = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_department', 'id' => '0',
        'name_bn' => 'Duplicate Code Department', 'department_code' => 'CI-ORG-01', 'status' => 'active',
    ]);
    if ($duplicate['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM departments WHERE department_code="CI-ORG-01"')->fetchColumn() !== 1) {
        throw new RuntimeException('Duplicate Department code was not safely rejected.');
    }
    list($page, $token) = $pageWithToken($editor);
    $noCsrf = $request('/admin/organization.php', $editor, [
        'action' => 'save_department', 'id' => '0',
        'name_bn' => 'CSRF Must Fail', 'department_code' => 'CI-ORG-CSRF', 'status' => 'active',
    ]);
    if ($noCsrf['status'] !== 200
        || strpos($noCsrf['body'], 'সেশন যাচাই করা যায়নি') === false
        || (int) $pdo->query("SELECT COUNT(*) FROM departments WHERE department_code='CI-ORG-CSRF'")->fetchColumn() !== 0) {
        throw new RuntimeException('Department create accepted a missing CSRF token or changed data.');
    }
    list($page, $token) = $pageWithToken($editor);
    $updated = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_department', 'id' => (string) $departmentId,
        'name_bn' => 'পরীক্ষামূলক বিভাগ সংশোধিত', 'name_en' => 'Runtime Department Updated',
        'department_code' => 'CI-ORG-01', 'description' => 'Updated synthetic department',
        'status' => 'inactive',
    ]);
    $assertRedirect($updated, 'Department update');
    $departmentAfter = $pdo->query('SELECT name_bn,name_en,description,status FROM departments WHERE id=' . $departmentId)->fetch();
    if (!$departmentAfter || $departmentAfter['name_bn'] !== 'পরীক্ষামূলক বিভাগ সংশোধিত'
        || $departmentAfter['name_en'] !== 'Runtime Department Updated'
        || $departmentAfter['description'] !== 'Updated synthetic department'
        || $departmentAfter['status'] !== 'inactive') {
        throw new RuntimeException('Department update did not persist all fields.');
    }

    // Committee member create, validation, update and audit persistence.
    list($page, $token) = $pageWithToken($editor);
    $created = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_committee', 'id' => '0',
        'name_bn' => 'পরীক্ষামূলক সদস্য', 'name_en' => 'Runtime Person',
        'designation_bn' => 'সমন্বয়ক', 'designation_en' => 'Coordinator',
        'department_id' => (string) $departmentId, 'phone' => '01700000011',
        'email' => 'org-member@example.invalid', 'term_start' => '2026-01-01',
        'term_end' => '2027-12-31', 'sort_order' => '10', 'status' => 'active',
    ]);
    $assertRedirect($created, 'Committee member create');
    $committee = $pdo->query("SELECT id,name_bn,designation_bn,department_id,status FROM committee_members WHERE email='org-member@example.invalid'")->fetch();
    if (!$committee || $committee['name_bn'] !== 'পরীক্ষামূলক সদস্য'
        || $committee['designation_bn'] !== 'সমন্বয়ক'
        || (int) $committee['department_id'] !== $departmentId
        || $committee['status'] !== 'active') {
        throw new RuntimeException('Committee member create did not persist expected fields.');
    }
    $committeeId = (int) $committee['id'];

    // Public organization directory binds only active, in-term records and omits private contact fields.
    $publicMemberInsert = $pdo->prepare("INSERT INTO committee_members(name_bn,name_en,designation_bn,designation_en,department_id,phone,email,term_start,term_end,sort_order,status,created_by) VALUES(?,?,?,?,NULL,?,?,?,?,?,'active',?)");
    $publicMemberInsert->execute(['প্রকাশ্য পরীক্ষামূলক সদস্য','Public Runtime Member','সদস্য','Member','01700000022','private-org@example.invalid','2026-01-01','2027-12-31',20,$editorId]);
    $publicOrg = $request('/organization.php');
    if ($publicOrg['status'] !== 200 || strpos($publicOrg['body'], 'প্রকাশ্য পরীক্ষামূলক সদস্য') === false
        || strpos($publicOrg['body'], 'সদস্য') === false
        || strpos($publicOrg['body'], 'private-org@example.invalid') !== false
        || strpos($publicOrg['body'], '01700000022') !== false) {
        throw new RuntimeException('Public organization directory failed: HTTP ' . $publicOrg['status'] . '; body=' . substr(strip_tags($publicOrg['body']), 0, 700));
    }
    $publicOrgEnglish = $request('/organization.php?lang=en', $publicOrg['cookies']);
    if ($publicOrgEnglish['status'] !== 200 || strpos($publicOrgEnglish['body'], 'Public Runtime Member') === false) {
        throw new RuntimeException('Public organization directory did not render English content.');
    }

    list($page, $token) = $pageWithToken($editor);
    $beforeCommittee = (int) $pdo->query('SELECT COUNT(*) FROM committee_members')->fetchColumn();
    $invalidDate = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_committee', 'id' => '0',
        'name_bn' => 'Invalid Date Member', 'designation_bn' => 'পরীক্ষক',
        'term_start' => '2026-02-30', 'status' => 'active',
    ]);
    if ($invalidDate['status'] !== 200
        || strpos($invalidDate['body'], 'কমিটির মেয়াদের তারিখ সঠিক নয়।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM committee_members')->fetchColumn() !== $beforeCommittee) {
        throw new RuntimeException('Invalid committee term date was not rejected without persistence.');
    }
    list($page, $token) = $pageWithToken($editor);
    $invalidDepartment = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_committee', 'id' => '0',
        'name_bn' => 'Invalid Department Member', 'designation_bn' => 'পরীক্ষক',
        'department_id' => '999999', 'status' => 'active',
    ]);
    if ($invalidDepartment['status'] !== 200
        || strpos($invalidDepartment['body'], 'নির্বাচিত বিভাগ পাওয়া যায়নি।') === false
        || (int) $pdo->query('SELECT COUNT(*) FROM committee_members')->fetchColumn() !== $beforeCommittee) {
        throw new RuntimeException('Unknown department reference was not rejected.');
    }
    list($page, $token) = $pageWithToken($editor);
    $updated = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_committee', 'id' => (string) $committeeId,
        'name_bn' => 'পরীক্ষামূলক সদস্য সংশোধিত', 'name_en' => 'Runtime Person Updated',
        'designation_bn' => 'প্রকল্প সমন্বয়ক', 'designation_en' => 'Project Coordinator',
        'department_id' => (string) $departmentId, 'phone' => '01700000012',
        'email' => 'org-member-updated@example.invalid', 'term_start' => '2026-03-01',
        'term_end' => '2028-02-29', 'sort_order' => '20', 'status' => 'inactive',
    ]);
    $assertRedirect($updated, 'Committee member update');
    $committeeAfter = $pdo->query('SELECT name_bn,designation_bn,phone,email,term_start,term_end,sort_order,status FROM committee_members WHERE id=' . $committeeId)->fetch();
    if (!$committeeAfter || $committeeAfter['name_bn'] !== 'পরীক্ষামূলক সদস্য সংশোধিত'
        || $committeeAfter['designation_bn'] !== 'প্রকল্প সমন্বয়ক'
        || $committeeAfter['phone'] !== '01700000012'
        || $committeeAfter['email'] !== 'org-member-updated@example.invalid'
        || $committeeAfter['term_start'] !== '2026-03-01'
        || $committeeAfter['term_end'] !== '2028-02-29'
        || (int) $committeeAfter['sort_order'] !== 20 || $committeeAfter['status'] !== 'inactive') {
        throw new RuntimeException('Committee member update did not persist all fields.');
    }

    // Department delete must preserve committee records while clearing the FK.
    list($page, $token) = $pageWithToken($editor);
    $deleted = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'delete_department', 'id' => (string) $departmentId,
    ]);
    $assertRedirect($deleted, 'Department delete');
    $afterDepartmentDelete = $pdo->query('SELECT department_id FROM committee_members WHERE id=' . $committeeId)->fetchColumn();
    if ($afterDepartmentDelete !== null) {
        throw new RuntimeException('Deleting a department did not preserve the committee row with department_id NULL.');
    }
    list($page, $token) = $pageWithToken($editor);
    $deleted = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'delete_committee', 'id' => (string) $committeeId,
    ]);
    $assertRedirect($deleted, 'Committee member delete');
    if ((int) $pdo->query('SELECT COUNT(*) FROM committee_members WHERE id=' . $committeeId)->fetchColumn() !== 0) {
        throw new RuntimeException('Committee member delete did not remove the selected synthetic row.');
    }

    $audit = $pdo->query("SELECT action,entity_type,entity_id FROM audit_logs ORDER BY id")->fetchAll();
    $actions = array_column($audit, 'action');
    foreach (['department_created','department_updated','department_deleted','committee_member_created','committee_member_updated','committee_member_deleted'] as $expected) {
        if (count(array_filter($actions, static function ($action) use ($expected) { return $action === $expected; })) !== 1) {
            throw new RuntimeException('Missing or duplicate organization audit event: ' . $expected);
        }
    }

    // Force required audit failures and prove the corresponding inserts roll back.
    $pdo->exec("CREATE TRIGGER org_force_audit_failure BEFORE INSERT ON audit_logs FOR EACH ROW
        BEGIN
          IF NEW.action IN ('department_created','committee_member_created') THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'CI forced organization audit failure';
          END IF;
        END");
    $triggerCreated = true;
    $departmentCountBeforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();
    list($page, $token) = $pageWithToken($editor);
    $failedDepartment = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_department', 'id' => '0',
        'name_bn' => 'Rollback Department', 'department_code' => 'CI-ORG-ROLLBACK', 'status' => 'active',
    ]);
    if ($failedDepartment['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn() !== $departmentCountBeforeRollback
        || (int) $pdo->query("SELECT COUNT(*) FROM departments WHERE department_code='CI-ORG-ROLLBACK'")->fetchColumn() !== 0) {
        throw new RuntimeException('Department insert was not rolled back after required audit failure.');
    }
    $committeeCountBeforeRollback = (int) $pdo->query('SELECT COUNT(*) FROM committee_members')->fetchColumn();
    list($page, $token) = $pageWithToken($editor);
    $failedCommittee = $request('/admin/organization.php', $editor, [
        'csrf' => $token, 'action' => 'save_committee', 'id' => '0',
        'name_bn' => 'Rollback Committee', 'designation_bn' => 'পরীক্ষক', 'status' => 'active',
    ]);
    if ($failedCommittee['status'] !== 200
        || (int) $pdo->query('SELECT COUNT(*) FROM committee_members')->fetchColumn() !== $committeeCountBeforeRollback) {
        throw new RuntimeException('Committee insert was not rolled back after required audit failure.');
    }
    $pdo->exec('DROP TRIGGER org_force_audit_failure');
    $triggerCreated = false;

    echo "PASS: Organization authenticated HTTP/MySQL runtime acceptance\n";
    echo "PASS: login/session, role deny, department and committee CRUD, validation, CSRF, FK preservation, audit persistence and transaction rollback\n";
} finally {
    if ($triggerCreated) {
        try { $pdo->exec('DROP TRIGGER IF EXISTS org_force_audit_failure'); } catch (Throwable $ignored) {}
    }
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_file($configPath)) unlink($configPath);
    if ($createdConfigDir && is_dir($configDir)) @rmdir($configDir);
    if (is_file($logPath)) unlink($logPath);
}
