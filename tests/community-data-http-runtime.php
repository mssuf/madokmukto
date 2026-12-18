<?php
declare(strict_types=1);

/**
 * Isolated Community Data authenticated HTTP + MySQL acceptance.
 * Uses only a disposable CI database and synthetic accounts. Never targets production.
 */
$root = dirname(__DIR__);
$host = getenv('COMMUNITY_TEST_DB_HOST') ?: '127.0.0.1';
$port = getenv('COMMUNITY_TEST_DB_PORT') ?: '3306';
$name = getenv('COMMUNITY_TEST_DB_NAME') ?: 'community_http_test';
$dbUser = getenv('COMMUNITY_TEST_DB_USER') ?: 'root';
$dbPassword = getenv('COMMUNITY_TEST_DB_PASSWORD') ?: '';
$pdo = new PDO(
    sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $name),
    $dbUser,
    $dbPassword,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);

$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
if (!is_dir($configDir)) mkdir($configDir, 0755, true);
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite an existing private config.php in CI.');
$config = [
    'app_name' => 'Community Data HTTP CI',
    'base_url' => 'http://127.0.0.1:18767',
    'timezone' => 'Asia/Dhaka',
    'database' => ['host' => $host, 'name' => $name, 'user' => $dbUser, 'password' => $dbPassword, 'charset' => 'utf8mb4'],
];
file_put_contents($configPath, "<?php\nreturn " . var_export($config, true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir() . '/madokmukto-community-http-' . getmypid() . '.log';
$createdEvidence = [];
try {
    $pdo->exec("CREATE TABLE admin_users (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, name VARCHAR(150) NOT NULL,
        email VARCHAR(190) NOT NULL, password_hash VARCHAR(255) NOT NULL,
        role VARCHAR(32) NOT NULL, status VARCHAR(16) NOT NULL DEFAULT 'active',
        last_login_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(id), UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE admin_login_limits (
        bucket_hash CHAR(64) NOT NULL, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY(bucket_hash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE audit_logs (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, admin_user_id BIGINT UNSIGNED NULL,
        action VARCHAR(100) NOT NULL, entity_type VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
        details_json JSON NULL, ip_address VARCHAR(45) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY(id),
        CONSTRAINT fk_community_audit_admin FOREIGN KEY(admin_user_id) REFERENCES admin_users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $splitSql = static function ($sql) {
        $statements = [];
        $buffer = '';
        $quote = '';
        $lineComment = false;
        $blockComment = false;
        $length = strlen($sql);
        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';
            if ($lineComment) {
                if ($char === "\n") { $lineComment = false; $buffer .= "\n"; }
                continue;
            }
            if ($blockComment) {
                if ($char === '*' && $next === '/') { $blockComment = false; $i++; }
                continue;
            }
            if ($quote !== '') {
                $buffer .= $char;
                if ($char === "\\" && $i + 1 < $length) { $buffer .= $sql[++$i]; continue; }
                if ($char === $quote) {
                    if ($next === $quote) { $buffer .= $sql[++$i]; continue; }
                    $quote = '';
                }
                continue;
            }
            if ($char === "'" || $char === '"' || $char === "`") { $quote = $char; $buffer .= $char; continue; }
            if ($char === '/' && $next === '*') { $blockComment = true; $i++; continue; }
            if ($char === '#' || ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
                $lineComment = true;
                if ($char === '-') $i++;
                continue;
            }
            if ($char === ';') {
                if (trim($buffer) !== '') $statements[] = trim($buffer);
                $buffer = '';
                continue;
            }
            $buffer .= $char;
        }
        if (trim($buffer) !== '') $statements[] = trim($buffer);
        return $statements;
    };
    $apply = static function ($file) use ($root, $pdo, $splitSql) {
        $sql = file_get_contents($root . '/database/migrations/' . $file);
        if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Missing Community migration: ' . $file);
        foreach ($splitSql($sql) as $statement) {
            $result = $pdo->query($statement);
            if ($result instanceof PDOStatement) {
                $result->fetchAll();
                $result->closeCursor();
            }
        }
    };
    foreach ([
        '007_community_welfare.sql',
        '008_gouripur_locality_seed.sql',
        '009_gouripur_wards_villages.sql',
        '010_locality_provenance.sql',
        '011_manual_ward_selection.sql',
        '029_nationwide_locality_hierarchy.sql',
        '013_development_issue_status_history.sql',
        '014_development_issue_progress_updates.sql',
        '015_development_issue_inspections.sql',
        '016_development_issue_evidence.sql',
        '017_household_verification_history.sql',
        '018_community_support_status_history.sql',
        '019_audit_log_hash_chain.sql',
    ] as $migration) $apply($migration);

    // Replay the idempotent DDL/seed migrations in the disposable database.
    foreach ([
        '007_community_welfare.sql',
        '008_gouripur_locality_seed.sql',
        '009_gouripur_wards_villages.sql',
        '010_locality_provenance.sql',
        '011_manual_ward_selection.sql',
        '029_nationwide_locality_hierarchy.sql',
        '013_development_issue_status_history.sql',
        '014_development_issue_progress_updates.sql',
        '015_development_issue_inspections.sql',
        '016_development_issue_evidence.sql',
        '017_household_verification_history.sql',
        '018_community_support_status_history.sql',
        '019_audit_log_hash_chain.sql',
    ] as $migration) $apply($migration);

    $password = 'CI-Community-' . bin2hex(random_bytes(16));
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $syntheticAccounts = [
        ['CI Community Super Admin', 'community-super-admin@example.invalid', 'super_admin'],
        ['CI Community Admin', 'community-admin@example.invalid', 'admin'],
        ['CI Community Editor', 'community-editor@example.invalid', 'editor'],
        ['CI Community Reviewer', 'community-reviewer@example.invalid', 'reviewer'],
        ['CI Community Accounts', 'community-accounts@example.invalid', 'accounts'],
    ];
    foreach ($syntheticAccounts as $account) $insert->execute([$account[0], $account[1], $hash, $account[2], 'active']);

    $server = proc_open(
        [PHP_BINARY, '-d', 'upload_max_filesize=10M', '-d', 'post_max_size=12M', '-S', '127.0.0.1:18767', '-t', $root],
        [0 => ['pipe', 'r'], 1 => ['file', $logPath, 'a'], 2 => ['file', $logPath, 'a']],
        $pipes,
        $root
    );
    if (!is_resource($server)) throw new RuntimeException('Could not start isolated Community Data HTTP server.');

    $request = static function (string $path, array $cookies = [], $post = null, $upload = null) {
        $headers = [];
        if ($cookies) {
            $pairs = [];
            foreach ($cookies as $key => $value) $pairs[] = $key . '=' . $value;
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        $content = '';
        if ($upload !== null) {
            $boundary = '----CommunityBoundary' . bin2hex(random_bytes(8));
            $headers[] = 'Content-Type: multipart/form-data; boundary=' . $boundary;
            foreach (($post ?? []) as $key => $value) {
                if (is_array($value)) {
                    foreach ($value as $item) {
                        $content .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$key}[]\"\r\n\r\n{$item}\r\n";
                    }
                } else {
                    $content .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"{$key}\"\r\n\r\n{$value}\r\n";
                }
            }
            $bytes = file_get_contents($upload['path']);
            $content .= "--{$boundary}\r\nContent-Disposition: form-data; name=\"evidence_file\"; filename=\"{$upload['name']}\"\r\n";
            $content .= "Content-Type: application/octet-stream\r\n\r\n{$bytes}\r\n--{$boundary}--\r\n";
        } elseif ($post !== null) {
            $content = http_build_query($post);
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        $options = [
            'method' => $post === null && $upload === null ? 'GET' : 'POST',
            'ignore_errors' => true, 'follow_location' => 0, 'max_redirects' => 0, 'timeout' => 12,
            'header' => implode("\r\n", $headers), 'content' => $content,
        ];
        $response = @file_get_contents('http://127.0.0.1:18767/' . ltrim($path, '/'), false, stream_context_create(['http' => $options]));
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
        return ['status' => $status, 'body' => is_string($response) ? $response : '', 'headers' => $responseHeaders, 'cookies' => $nextCookies];
    };
    $csrf = static function (string $html): string {
        if (!preg_match('/name="csrf"\s+value="([^"]+)"/', $html, $match)) throw new RuntimeException('Community Data CSRF token was not rendered.');
        return html_entity_decode($match[1], ENT_QUOTES, 'UTF-8');
    };
    $login = static function (string $email) use ($request, $csrf, $password): array {
        $page = $request('/admin/index.php');
        if ($page['status'] !== 200) throw new RuntimeException('Admin login GET failed: HTTP ' . $page['status']);
        $result = $request('/admin/index.php', $page['cookies'], ['csrf' => $csrf($page['body']), 'email' => $email, 'password' => $password]);
        if ($result['status'] !== 302 || strpos(implode("\n", $result['headers']), 'Location: index.php?page=dashboard') === false) {
            throw new RuntimeException('Synthetic Community Admin login failed for ' . $email . ': HTTP ' . $result['status']);
        }
        return $result['cookies'];
    };

    $ready = false;
    for ($attempt = 0; $attempt < 40; $attempt++) {
        if (@file_get_contents('http://127.0.0.1:18767/admin/index.php') !== false) { $ready = true; break; }
        usleep(250000);
    }
    if (!$ready) throw new RuntimeException('Isolated Community Data HTTP server did not become ready.');

    $superAdmin = $login('community-super-admin@example.invalid');
    $admin = $login('community-admin@example.invalid');
    $editor = $login('community-editor@example.invalid');
    $reviewer = $login('community-reviewer@example.invalid');
    $accounts = $login('community-accounts@example.invalid');

    if ($request('/admin/community-data.php')['status'] !== 302) throw new RuntimeException('Unauthenticated Community Data access was not redirected.');
    if ($request('/admin/community-data.php', $accounts)['status'] !== 403) throw new RuntimeException('Accounts role unexpectedly accessed Community Data.');
    if ($request('/admin/community-data.php', $superAdmin)['status'] !== 200) throw new RuntimeException('Super Admin could not view Community Data.');
    $page = $request('/admin/community-data.php', $editor);
    if ($page['status'] !== 200) throw new RuntimeException('Editor could not view Community Data: HTTP ' . $page['status']);
    foreach (['cd-locality-search','cd-locality-root','cd-locality-place','cd-locality-ward','name="locality_id" id="cd-locality-id"','name="ward_id" id="cd-ward-id"'] as $pickerMarker) {
        if (strpos($page['body'], $pickerMarker) === false) throw new RuntimeException('Admin household form is missing locality picker control: ' . $pickerMarker);
    }
    $householdStart = strpos($page['body'], '<section class="panel"><h2>পরিবারের সহায়তা-প্রয়োজনীয় তথ্য নিবন্ধন</h2>');
    $householdEnd = $householdStart === false ? false : strpos($page['body'], '</section>', $householdStart);
    if ($householdStart === false || $householdEnd === false) throw new RuntimeException('Admin household form section was not rendered.');
    $householdHtml = substr($page['body'], $householdStart, $householdEnd - $householdStart);
    if (strpos($householdHtml, '<select name="locality_id">') !== false
        || strpos($householdHtml, '<select name="ward_id">') !== false) {
        throw new RuntimeException('Admin household form still renders the unbounded locality/ward dropdowns.');
    }
    if ($request('/admin/community-data.php', $reviewer)['status'] !== 200) throw new RuntimeException('Reviewer could not view Community Data.');
    if ($request('/admin/community-data.php', $admin)['status'] !== 200) throw new RuntimeException('Admin could not view Community Data.');

    $unionId = (int) $pdo->query("SELECT id FROM community_localities WHERE code='GPR-UN-04'")->fetchColumn();
    $wardId = (int) $pdo->query("SELECT id FROM community_localities WHERE code='GPR-UN-04-W01'")->fetchColumn();
    if ($unionId < 1 || $wardId < 1) throw new RuntimeException('Maoha union / ward seed is missing.');

    // Public locality picker must work with the existing legacy Gauripur seed,
    // even before nationwide Division/District/Upazila rows are imported.
    $legacyRootsResponse = $request('/locality-options.php?mode=roots&scope=legacy');
    $legacyRoots = json_decode($legacyRootsResponse['body'], true);
    if ($legacyRootsResponse['status'] !== 200 || empty($legacyRoots['ok'])
        || !in_array($unionId, array_map(static function ($item) { return (int) $item['id']; }, $legacyRoots['items'] ?? []), true)) {
        throw new RuntimeException('Public locality picker did not return the existing legacy union roots.');
    }
    $rootSearchResponse = $request('/locality-options.php?mode=roots&q=' . rawurlencode('মাওহা'));
    $rootSearch = json_decode($rootSearchResponse['body'], true);
    if ($rootSearchResponse['status'] !== 200 || empty($rootSearch['ok'])
        || !in_array($unionId, array_map(static function ($item) { return (int) $item['id']; }, $rootSearch['items'] ?? []), true)) {
        throw new RuntimeException('Public locality root search did not find Maoha union.');
    }
    $placesResponse = $request('/locality-options.php?mode=places&parent_id=' . $unionId);
    $places = json_decode($placesResponse['body'], true);
    if ($placesResponse['status'] !== 200 || empty($places['ok'])
        || !in_array($wardId, array_map(static function ($item) { return (int) $item['id']; }, $places['items'] ?? []), true)) {
        throw new RuntimeException('Public locality picker did not return the selected union ward list.');
    }

    // Exercise bounded pagination against the synthetic/seeded locality rows.
    $legacyPageOneResponse = $request('/locality-options.php?mode=roots&scope=legacy&page=1&per_page=1');
    $legacyPageOne = json_decode($legacyPageOneResponse['body'], true);
    if ($legacyPageOneResponse['status'] !== 200 || empty($legacyPageOne['ok'])
        || (int) ($legacyPageOne['page'] ?? 0) !== 1 || (int) ($legacyPageOne['per_page'] ?? 0) !== 1
        || empty($legacyPageOne['has_more']) || count($legacyPageOne['items'] ?? []) !== 1) {
        throw new RuntimeException('Legacy locality roots did not return bounded page-one metadata.');
    }
    $legacyPageTwoResponse = $request('/locality-options.php?mode=roots&scope=legacy&page=2&per_page=1');
    $legacyPageTwo = json_decode($legacyPageTwoResponse['body'], true);
    if ($legacyPageTwoResponse['status'] !== 200 || empty($legacyPageTwo['ok'])
        || (int) ($legacyPageTwo['page'] ?? 0) !== 2 || count($legacyPageTwo['items'] ?? []) !== 1
        || (int) $legacyPageOne['items'][0]['id'] === (int) $legacyPageTwo['items'][0]['id']) {
        throw new RuntimeException('Locality roots page two did not advance to a distinct record.');
    }
    $emptyRootsResponse = $request('/locality-options.php?mode=roots&q=' . rawurlencode('NoSuchLocalityMatch-9F3A') . '&per_page=1');
    $emptyRoots = json_decode($emptyRootsResponse['body'], true);
    if ($emptyRootsResponse['status'] !== 200 || empty($emptyRoots['ok'])
        || !empty($emptyRoots['items']) || !empty($emptyRoots['has_more']) || $emptyRoots['next_page'] !== null) {
        throw new RuntimeException('Empty locality search did not return a terminal empty page.');
    }
    $placesPageResponse = $request('/locality-options.php?mode=places&parent_id=' . $unionId . '&page=1&per_page=1');
    $placesPage = json_decode($placesPageResponse['body'], true);
    if ($placesPageResponse['status'] !== 200 || empty($placesPage['ok'])
        || (int) ($placesPage['per_page'] ?? 0) !== 1 || count($placesPage['items'] ?? []) !== 1) {
        throw new RuntimeException('Locality place descendants did not honor the requested page size.');
    }
    $cappedPageResponse = $request('/locality-options.php?mode=roots&scope=legacy&page=1&per_page=9999');
    $cappedPage = json_decode($cappedPageResponse['body'], true);
    if ($cappedPageResponse['status'] !== 200 || (int) ($cappedPage['per_page'] ?? 0) !== 1000) {
        throw new RuntimeException('Locality API did not enforce the maximum page size.');
    }
    $offsetLimitResponse = $request('/locality-options.php?mode=roots&scope=legacy&page=1002&per_page=500');
    if ($offsetLimitResponse['status'] !== 400) {
        throw new RuntimeException('Locality API did not reject offsets beyond its bounded window.');
    }


    $editorPage = $request('/admin/community-data.php', $editor);
    $token = $csrf($editorPage['body']);
    $noCsrf = $request('/admin/community-data.php', $editor, ['action' => 'household', 'contact_name' => 'No CSRF']);
    if ($noCsrf['status'] !== 200 || strpos($noCsrf['body'], 'সেশন যাচাই হয়নি') === false) throw new RuntimeException('Community mutation did not reject a missing CSRF token.');

    $household = $request('/admin/community-data.php', $editor, [
        'csrf' => $token, 'action' => 'household', 'contact_name' => 'Synthetic Household',
        'contact_phone' => '01700000000', 'household_size' => '4', 'locality_id' => (string) $unionId,
        'ward_id' => (string) $wardId, 'categories' => ['poverty', 'education'], 'consent_data' => '1',
        'consent_public_stats' => '1', 'priority' => 'normal',
    ]);
    if ($household['status'] !== 302) throw new RuntimeException('Household create failed: HTTP ' . $household['status'] . '; ' . substr(strip_tags($household['body']), 0, 600));
    $case = $pdo->query("SELECT id,verification_status,consent_data FROM household_support_cases WHERE household_contact_name='Synthetic Household' ORDER BY id DESC LIMIT 1")->fetch();
    if (!$case || $case['verification_status'] !== 'pending' || (int) $case['consent_data'] !== 1) throw new RuntimeException('Household record/consent did not persist as pending.');
    $caseId = (int) $case['id'];

    // Sensitive household contact fields must remain hidden from Editor and visible only to a role with community.verify.
    $editorSensitivePage = $request('/admin/community-data.php', $editor);
    if (strpos($editorSensitivePage['body'], 'Synthetic Household') !== false || strpos($editorSensitivePage['body'], '01700000000') !== false) {
        throw new RuntimeException('Editor unexpectedly received private household contact fields.');
    }
    $reviewerSensitivePage = $request('/admin/community-data.php', $reviewer);
    if (strpos($reviewerSensitivePage['body'], 'Synthetic Household') === false || strpos($reviewerSensitivePage['body'], '01700000000') === false) {
        throw new RuntimeException('Reviewer did not receive the expected community.verify household contact fields.');
    }

    $editorPage = $request('/admin/community-data.php', $editor);
    $editorToken = $csrf($editorPage['body']);
    $editorVerify = $request('/admin/community-data.php', $editor, [
        'csrf' => $editorToken, 'action' => 'verify_household', 'id' => (string) $caseId,
        'verification_status' => 'verified',
    ]);
    if ($editorVerify['status'] !== 200 || strpos($editorVerify['body'], 'যাচাইয়ের অনুমতি নেই') === false) throw new RuntimeException('Editor household verification was not denied at the action boundary.');
    if ((int) $pdo->query('SELECT COUNT(*) FROM household_verification_history WHERE household_case_id=' . $caseId)->fetchColumn() !== 0) throw new RuntimeException('Unauthorized Editor verification changed household history.');

    $reviewerPage = $request('/admin/community-data.php', $reviewer);
    $reviewToken = $csrf($reviewerPage['body']);
    $verified = $request('/admin/community-data.php', $reviewer, [
        'csrf' => $reviewToken, 'action' => 'verify_household', 'id' => (string) $caseId,
        'verification_status' => 'verified', 'status_note' => 'Synthetic reviewer approval',
    ]);
    if ($verified['status'] !== 302) throw new RuntimeException('Reviewer household verification failed: HTTP ' . $verified['status']);
    $historyCount = (int) $pdo->query('SELECT COUNT(*) FROM household_verification_history WHERE household_case_id=' . $caseId)->fetchColumn();
    if ($historyCount !== 1) throw new RuntimeException('Household verification history was not written.');

    $reviewPage = $request('/admin/community-data.php', $reviewer);
    $reviewToken = $csrf($reviewPage['body']);
    $support = [
        'csrf' => $reviewToken, 'action' => 'support_record', 'household_case_id' => (string) $caseId,
        'support_source' => 'government', 'support_program' => 'Synthetic Test Program',
        'support_type' => 'food', 'application_status' => 'submitted', 'applied_on' => '2026-12-14',
    ];
    $supportCreated = $request('/admin/community-data.php', $reviewer, $support);
    if ($supportCreated['status'] !== 302) throw new RuntimeException('Support application create failed: HTTP ' . $supportCreated['status']);
    $supportId = (int) $pdo->query('SELECT id FROM community_support_records WHERE household_case_id=' . $caseId)->fetchColumn();
    if ($supportId < 1) throw new RuntimeException('Support application was not persisted.');

    $reviewPage = $request('/admin/community-data.php', $reviewer);
    $duplicate = $support;
    $duplicate['csrf'] = $csrf($reviewPage['body']);
    $duplicateResult = $request('/admin/community-data.php', $reviewer, $duplicate);
    if ($duplicateResult['status'] !== 200 || strpos($duplicateResult['body'], 'একই পরিবার') === false) throw new RuntimeException('Duplicate support application was not rejected.');
    if ((int) $pdo->query('SELECT COUNT(*) FROM community_support_records WHERE household_case_id=' . $caseId)->fetchColumn() !== 1) throw new RuntimeException('Duplicate support application created a second row.');

    $reviewPage = $request('/admin/community-data.php', $reviewer);
    $statusResult = $request('/admin/community-data.php', $reviewer, [
        'csrf' => $csrf($reviewPage['body']), 'action' => 'support_status', 'id' => (string) $supportId,
        'application_status' => 'approved', 'status_note' => 'Synthetic status transition',
    ]);
    if ($statusResult['status'] !== 302) throw new RuntimeException('Support status transition failed.');
    if ((int) $pdo->query('SELECT COUNT(*) FROM community_support_status_history WHERE support_record_id=' . $supportId)->fetchColumn() !== 2) throw new RuntimeException('Support status history was not persisted.');

    $adminPage = $request('/admin/community-data.php', $admin);
    $issueResult = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue', 'title_bn' => 'Synthetic Road Issue',
        'description' => 'Synthetic CI-only road issue description', 'issue_category' => 'road',
        'priority' => 'high', 'locality_id' => (string) $unionId, 'ward_id' => (string) $wardId,
        'public_summary' => '1',
    ]);
    if ($issueResult['status'] !== 302) throw new RuntimeException('Development issue create failed: HTTP ' . $issueResult['status']);
    $issueId = (int) $pdo->query("SELECT id FROM development_issues WHERE title_bn='Synthetic Road Issue' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if ($issueId < 1) throw new RuntimeException('Development issue was not persisted.');

    $adminPage = $request('/admin/community-data.php', $admin);
    $issueStatus = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_status', 'id' => (string) $issueId,
        'status' => 'in_progress', 'status_note' => 'Synthetic status update',
    ]);
    if ($issueStatus['status'] !== 302) throw new RuntimeException('Development issue status update failed.');
    $adminPage = $request('/admin/community-data.php', $admin);
    $progress = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_progress', 'id' => (string) $issueId,
        'responsible_office' => 'Synthetic Local Office', 'progress_percent' => '35',
        'progress_note' => 'Synthetic CI progress', 'next_review_date' => '2026-12-20',
    ]);
    if ($progress['status'] !== 302) throw new RuntimeException('Development issue progress update failed.');
    $adminPage = $request('/admin/community-data.php', $admin);
    $inspection = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_inspection', 'id' => (string) $issueId,
        'inspected_on' => '2026-12-14', 'inspection_findings' => 'Synthetic field inspection',
        'recommended_action' => 'Synthetic recommendation',
    ]);
    if ($inspection['status'] !== 302) throw new RuntimeException('Development issue inspection failed.');
    foreach ([
        'development_issue_status_history' => 1,
        'development_issue_progress_updates' => 1,
        'development_issue_inspections' => 1,
    ] as $table => $expected) {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM ' . $table . ' WHERE development_issue_id=' . $issueId)->fetchColumn();
        if ($count !== $expected) throw new RuntimeException($table . ' did not persist expected records.');
    }

    // Real multipart upload: valid PDF succeeds; MIME spoofing and >5 MB fail closed.
    $pdfPath = tempnam(sys_get_temp_dir(), 'community-pdf-');
    file_put_contents($pdfPath, "%PDF-1.4\nSynthetic CI evidence\n%%EOF\n");
    $adminPage = $request('/admin/community-data.php', $admin);
    $uploadResult = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_evidence', 'id' => (string) $issueId,
    ], ['path' => $pdfPath, 'name' => 'synthetic-evidence.pdf']);
    unlink($pdfPath);
    if ($uploadResult['status'] !== 302) throw new RuntimeException('Valid private evidence upload failed: HTTP ' . $uploadResult['status'] . '; ' . substr(strip_tags($uploadResult['body']), 0, 600));
    $evidence = $pdo->query('SELECT id,storage_name,sha256,file_size,mime_type FROM development_issue_evidence WHERE development_issue_id=' . $issueId . ' ORDER BY id DESC LIMIT 1')->fetch();
    if (!$evidence || $evidence['mime_type'] !== 'application/pdf' || strlen((string) $evidence['sha256']) !== 64) throw new RuntimeException('Evidence MIME/SHA-256 metadata was not stored.');
    $evidencePath = dirname($root) . '/madokmukto-private/evidence/' . $evidence['storage_name'];
    if (!is_file($evidencePath)) throw new RuntimeException('Evidence file was not stored outside the application document root.');
    $createdEvidence[] = $evidencePath;

    // Evidence download must enforce its route permission and verify the bytes before streaming.
    $downloadUrl = '/admin/evidence-download.php?id=' . (int) $evidence['id'];
    $download = $request($downloadUrl, $admin);
    $downloadHeaders = implode("\n", $download['headers']);
    $expectedPdf = "%PDF-1.4\nSynthetic CI evidence\n%%EOF\n";
    if ($download['status'] !== 200 || !preg_match('/^Content-Type:\s*application\/pdf\s*$/im', $downloadHeaders) || $download['body'] !== $expectedPdf) {
        throw new RuntimeException('Authorized Admin evidence download mismatch: HTTP ' . $download['status'] . '; headers=' . substr($downloadHeaders, 0, 1200) . '; body_sha256=' . hash('sha256', $download['body']) . '; body_length=' . strlen($download['body']));
    }
    // Direct URL access must authenticate, reject invalid identifiers, enforce role policy, and audit successful downloads.
    if ($request($downloadUrl)['status'] !== 302) throw new RuntimeException('Unauthenticated evidence download was not redirected to Admin login.');
    if ($request('/admin/evidence-download.php?id=not-a-number', $admin)['status'] !== 404) throw new RuntimeException('Malformed evidence identifier was not rejected.');
    $downloadAuditBefore = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action='development_issue_evidence_downloaded' AND entity_id=" . (int) $evidence['id'])->fetchColumn();
    if ($downloadAuditBefore < 1) throw new RuntimeException('Successful evidence download did not create its required audit event.');
    if ($request($downloadUrl, $superAdmin)['status'] !== 200) throw new RuntimeException('Super Admin unexpectedly failed the evidence.view download permission gate.');
    if ($request($downloadUrl, $reviewer)['status'] !== 200) throw new RuntimeException('Reviewer unexpectedly failed the evidence.view download permission gate.');
    foreach (['Editor' => $editor, 'Accounts' => $accounts] as $roleName => $roleCookies) {
        $deniedDownload = $request($downloadUrl, $roleCookies);
        if ($deniedDownload['status'] !== 403) throw new RuntimeException($roleName . ' unexpectedly passed the evidence.view download permission gate.');
        if ($deniedDownload['body'] === $expectedPdf || strpos($deniedDownload['body'], 'Synthetic CI evidence') !== false) {
            throw new RuntimeException($roleName . ' received private evidence bytes after a denied download.');
        }
    }
    $tamperedBytes = file_get_contents($evidencePath);
    file_put_contents($evidencePath, $tamperedBytes . "tampered");
    $tamperedDownload = $request($downloadUrl, $admin);
    file_put_contents($evidencePath, $tamperedBytes);
    if ($tamperedDownload['status'] !== 404) throw new RuntimeException('Tampered private evidence was streamed instead of rejected.');

    $spoofPath = tempnam(sys_get_temp_dir(), 'community-spoof-');
    file_put_contents($spoofPath, "not a PDF");
    $adminPage = $request('/admin/community-data.php', $admin);
    $spoof = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_evidence', 'id' => (string) $issueId,
    ], ['path' => $spoofPath, 'name' => 'spoof.pdf']);
    unlink($spoofPath);
    if ($spoof['status'] !== 200 || (strpos($spoof['body'], 'শুধু JPG') === false && strpos($spoof['body'], 'PDF ফাইলের গঠন') === false)) throw new RuntimeException('Spoofed PDF was not rejected.');

    $largePath = tempnam(sys_get_temp_dir(), 'community-large-');
    $handle = fopen($largePath, 'wb');
    for ($written = 0; $written < 5 * 1024 * 1024 + 1; $written += 65536) fwrite($handle, str_repeat('A', min(65536, 5 * 1024 * 1024 + 1 - $written)));
    fclose($handle);
    $adminPage = $request('/admin/community-data.php', $admin);
    $large = $request('/admin/community-data.php', $admin, [
        'csrf' => $csrf($adminPage['body']), 'action' => 'issue_evidence', 'id' => (string) $issueId,
    ], ['path' => $largePath, 'name' => 'large.pdf']);
    unlink($largePath);
    if ($large['status'] !== 200 || strpos($large['body'], '৫ MB') === false) throw new RuntimeException('Evidence upload >5 MB was not rejected.');

    $auditCount = (int) $pdo->query("SELECT COUNT(*) FROM audit_logs WHERE action LIKE 'community_%' OR action LIKE 'household_%' OR action LIKE 'development_issue_%'")->fetchColumn();
    if ($auditCount < 8) throw new RuntimeException('Required Community Data audit events were not written.');
    echo "PASS: Community Data authenticated HTTP/MySQL runtime, five-role route gates including super_admin, Editor/Reviewer private household field visibility, CSRF, household verification history, duplicate support rejection, development workflow, audit events, private evidence MIME/size/SHA-256 checks.\n";
} finally {
    foreach ($createdEvidence as $path) if (is_file($path)) @unlink($path);
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    if (is_file($configPath)) unlink($configPath);
    if (is_file($logPath)) {
        $log = (string) file_get_contents($logPath);
        if (strpos($log, 'Fatal error') !== false || strpos($log, 'Uncaught') !== false) fwrite(STDERR, $log . "\n");
        unlink($logPath);
    }
}
