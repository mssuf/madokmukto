<?php
declare(strict_types=1);

/**
 * Founder Knowledge Hub authenticated HTTP acceptance.
 * Uses synthetic accounts and a disposable CI MySQL database only.
 */
$root = dirname(__DIR__);
$host = getenv('FOUNDER_HTTP_DB_HOST') ?: '';
$name = getenv('FOUNDER_HTTP_DB_NAME') ?: '';
$user = getenv('FOUNDER_HTTP_DB_USER') ?: '';
$password = getenv('FOUNDER_HTTP_DB_PASSWORD') ?: '';
if ($host === '' || $name === '' || $user === '') {
    fwrite(STDERR, "FAIL: isolated Founder HTTP database settings are incomplete.\n");
    exit(1);
}
function founder_http_assert($ok, $message) {
    if (!$ok) { throw new RuntimeException('FAIL: ' . $message); }
}
$pdo = new PDO('mysql:host='.$host.';dbname='.$name.';charset=utf8mb4', $user, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$configDir = $root . '/config';
$configPath = $configDir . '/config.php';
$createdConfigDir = false;
if (!is_dir($configDir)) {
    if (!mkdir($configDir, 0755, true) && !is_dir($configDir)) throw new RuntimeException('Cannot create isolated config directory.');
    $createdConfigDir = true;
}
if (is_file($configPath)) throw new RuntimeException('Refusing to overwrite existing private config.php.');
file_put_contents($configPath, "<?php\nreturn " . var_export([
    'app_name'=>'Founder HTTP CI','base_url'=>'http://127.0.0.1:18781','timezone'=>'Asia/Dhaka',
    'database'=>['host'=>$host,'name'=>$name,'user'=>$user,'password'=>$password,'charset'=>'utf8mb4'],
], true) . ";\n");

$server = null;
$logPath = sys_get_temp_dir().'/madokmukto-founder-http-'.getmypid().'.log';
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(150) NOT NULL, email VARCHAR(190) NOT NULL,
      password_hash VARCHAR(255) NOT NULL,
      role ENUM('super_admin','admin','editor','accounts','reviewer') NOT NULL,
      status ENUM('active','disabled') NOT NULL DEFAULT 'active',
      last_login_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_admin_email(email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_login_limits (
      bucket_hash CHAR(64) NOT NULL PRIMARY KEY, failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
      window_started_at DATETIME NOT NULL, locked_until DATETIME NULL,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      admin_user_id BIGINT UNSIGNED NULL, action VARCHAR(100) NOT NULL,
      entity_type VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
      details_json JSON NULL, ip_address VARCHAR(45) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      KEY idx_founder_http_audit(admin_user_id,action)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("DROP TABLE IF EXISTS founder_source_items");
    $pdo->exec("DROP TABLE IF EXISTS founder_sources");
    $pdo->exec("DELETE FROM audit_logs");
    $pdo->exec("DELETE FROM admin_login_limits");
    $pdo->exec("DELETE FROM admin_users");
    $migration = file_get_contents($root.'/database/migrations/034_founder_knowledge_hub.sql');
    founder_http_assert($migration !== false, 'Migration 034 is readable');
    foreach (preg_split('/;\\s*(?:\\r?\\n|$)/', trim($migration)) as $sql) {
        if (trim($sql) !== '') $pdo->exec(trim($sql));
    }
    $adminPass = 'CI-Founder-Admin-'.bin2hex(random_bytes(8));
    $editorPass = 'CI-Founder-Editor-'.bin2hex(random_bytes(8));
    $reviewerPass = 'CI-Founder-Reviewer-'.bin2hex(random_bytes(8));
    $accountsPass = 'CI-Founder-Accounts-'.bin2hex(random_bytes(8));
    $insert = $pdo->prepare('INSERT INTO admin_users(name,email,password_hash,role,status) VALUES(?,?,?,?,?)');
    $insert->execute(['Founder CI Admin','founder-admin@example.invalid',password_hash($adminPass,PASSWORD_DEFAULT),'admin','active']);
    $adminId = (int)$pdo->lastInsertId();
    $insert->execute(['Founder CI Editor','founder-editor@example.invalid',password_hash($editorPass,PASSWORD_DEFAULT),'editor','active']);
    $editorId = (int)$pdo->lastInsertId();
    $insert->execute(['Founder CI Reviewer','founder-reviewer@example.invalid',password_hash($reviewerPass,PASSWORD_DEFAULT),'reviewer','active']);
    $reviewerId = (int)$pdo->lastInsertId();
    $insert->execute(['Founder CI Accounts','founder-accounts@example.invalid',password_hash($accountsPass,PASSWORD_DEFAULT),'accounts','active']);
    $accountsId = (int)$pdo->lastInsertId();

    $server = proc_open([PHP_BINARY,'-S','127.0.0.1:18781','-t',$root],
        [0=>['pipe','r'],1=>['file',$logPath,'a'],2=>['file',$logPath,'a']],$pipes,$root);
    founder_http_assert(is_resource($server),'isolated PHP HTTP server started');

    $request = static function($path,array $cookies=[],$post=null) {
        $headers=[];
        if ($cookies) { $pairs=[]; foreach($cookies as $k=>$v)$pairs[]=$k.'='.$v; $headers[]='Cookie: '.implode('; ',$pairs); }
        $opts=['method'=>$post===null?'GET':'POST','ignore_errors'=>true,'follow_location'=>0,'max_redirects'=>0,'timeout'=>12,'header'=>implode("\r\n",$headers)];
        if($post!==null){$opts['content']=http_build_query($post);$opts['header'].=($opts['header']!==''?"\r\n":'').'Content-Type: application/x-www-form-urlencoded';}
        $body=@file_get_contents('http://127.0.0.1:18781/'.ltrim($path,'/'),false,stream_context_create(['http'=>$opts]));
        $rh=$http_response_header??[];$status=0;$next=$cookies;
        foreach($rh as $h){
            if(preg_match('/^HTTP\/\S+\s+(\d+)/',$h,$m))$status=(int)$m[1];
            if(stripos($h,'Set-Cookie:')===0&&preg_match('/^Set-Cookie:\s*([^=;]+)=([^;]*)/i',$h,$m)){
                if($m[2]===''||strtolower($m[2])==='deleted')unset($next[$m[1]]);else $next[$m[1]]=$m[2];
            }
        }
        return ['status'=>$status,'body'=>is_string($body)?$body:'','headers'=>$rh,'cookies'=>$next];
    };
    $csrf = static function($html) {
        if(!preg_match('/name="csrf"\s+value="([^"]+)"/',$html,$m))throw new RuntimeException('CSRF token missing from page.');
        return html_entity_decode($m[1],ENT_QUOTES,'UTF-8');
    };
    $login = static function($email,$pass) use($request,$csrf) {
        $page=$request('/admin/index.php');
        founder_http_assert($page['status']===200,'Admin login page returns HTTP 200');
        $result=$request('/admin/index.php',$page['cookies'],['csrf'=>$csrf($page['body']),'email'=>$email,'password'=>$pass]);
        founder_http_assert($result['status']===302&&strpos(implode("\n",$result['headers']),'Location: index.php?page=dashboard')!==false,'synthetic Admin login succeeds');
        return $result['cookies'];
    };
    $ready=false;
    for($i=0;$i<40;$i++){if(@file_get_contents('http://127.0.0.1:18781/admin/index.php')!==false){$ready=true;break;}usleep(250000);}
    founder_http_assert($ready,'HTTP server readiness');
    $adminCookies=$login('founder-admin@example.invalid',$adminPass);
    $editorCookies=$login('founder-editor@example.invalid',$editorPass);
    $reviewerCookies=$login('founder-reviewer@example.invalid',$reviewerPass);
    $accountsCookies=$login('founder-accounts@example.invalid',$accountsPass);
    $adminPage=$request('/admin/founder-sources.php',$adminCookies);
    founder_http_assert($adminPage['status']===200&&strpos($adminPage['body'],'নতুন উৎস যোগ করুন')!==false,'admin can access Founder source management');
    $editorPage=$request('/admin/founder-sources.php',$editorCookies);
    founder_http_assert($editorPage['status']===200&&strpos($editorPage['body'],'ম্যানুয়াল তথ্য Review Queue-তে দিন')!==false,'editor can access editorial review');
    founder_http_assert(strpos($editorPage['body'],'নতুন উৎস যোগ করুন')===false,'editor is not shown source-management form');
    $reviewerPage=$request('/admin/founder-sources.php',$reviewerCookies);
    founder_http_assert($reviewerPage['status']===200&&strpos($reviewerPage['body'],'ম্যানুয়াল তথ্য Review Queue-তে দিন')!==false,'reviewer can access editorial review');
    founder_http_assert(strpos($reviewerPage['body'],'নতুন উৎস যোগ করুন')===false,'reviewer is not shown source-management form');
    $accountsPage=$request('/admin/founder-sources.php',$accountsCookies);
    founder_http_assert($accountsPage['status']===403,'Accounts role is denied Founder Knowledge Hub access');

    $sourceData=['action'=>'source_add','entity_scope'=>'foundation','source_type'=>'official_website','access_method'=>'manual','label'=>'CI Foundation Source','source_url'=>'https://example.org/foundation-source','feed_url'=>'','authorization_note'=>'CI synthetic authorization fixture'];
    $noCsrf=$request('/admin/founder-sources.php',$adminCookies,$sourceData);
    founder_http_assert(strpos($noCsrf['body'],'সেশন যাচাই হয়নি')!==false,'missing CSRF token rejected');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_sources')->fetchColumn()===0,'CSRF rejection does not mutate source table');

    $post = static function($cookies,$data) use($request,$csrf) {
        $page=$request('/admin/founder-sources.php',$cookies);
        founder_http_assert($page['status']===200,'Founder route loads before POST');
        $data['csrf']=$csrf($page['body']);
        return $request('/admin/founder-sources.php',$cookies,$data);
    };
    $editorManage=$post($editorCookies,$sourceData);
    founder_http_assert(strpos($editorManage['body'],'Source Management অনুমতি নেই')!==false,'editor source-management POST is denied');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_sources')->fetchColumn()===0,'denied editor source POST has no database effect');
    $reviewerManage=$post($reviewerCookies,$sourceData);
    founder_http_assert(strpos($reviewerManage['body'],'Source Management অনুমতি নেই')!==false,'reviewer source-management POST is denied');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_sources')->fetchColumn()===0,'denied reviewer source POST has no database effect');

    $added=$post($adminCookies,$sourceData);
    $sourceId=(int)$pdo->query('SELECT id FROM founder_sources WHERE label=\'CI Foundation Source\'')->fetchColumn();
    founder_http_assert($sourceId>0&&strpos($added['body'],'উৎসটি যোগ হয়েছে')!==false,'Admin source add works');

    // Populate more than one page and verify search, status filtering and stable source selectors.
    $sourceFixture=$pdo->prepare("INSERT INTO founder_sources (entity_scope,source_type,access_method,label,source_url,verification_status,status,authorization_note,created_by,verified_by,verified_at) VALUES ('foundation','official_website','manual',?,?, 'verified','active','CI pagination fixture',?,?,NOW())");
    $verifiedFixtureId=0;
    for($i=1;$i<=55;$i++){
        $suffix=str_pad((string)$i,3,'0',STR_PAD_LEFT);
        $sourceFixture->execute(['Pagination Fixture '.$suffix,'https://example.org/pagination-source-'.$suffix,$adminId,$adminId]);
        if($i===1)$verifiedFixtureId=(int)$pdo->lastInsertId();
    }
    $sourceList=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'Pagination Fixture','source_status'=>'active']),$adminCookies);
    founder_http_assert(strpos($sourceList['body'],'মোট 55')!==false,'source search and status filter return the expected total');
    founder_http_assert(strpos($sourceList['body'],'source_page=2')!==false,'source list exposes a second page beyond fifty rows');
    $sourcePageTwo=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'Pagination Fixture','source_status'=>'active','source_page'=>2]),$adminCookies);
    founder_http_assert(strpos($sourcePageTwo['body'],'পৃষ্ঠা 2 / 2')!==false,'source pagination loads page two');
    $filteredSelector=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'no-list-match','source_status'=>'disabled']),$adminCookies);
    founder_http_assert($verifiedFixtureId>0&&strpos($filteredSelector['body'],'value="'.$verifiedFixtureId.'"')!==false,'verified source selector remains populated when list filters hide sources');

    // Duplicate source URL is rejected by the real HTTP route and unique database index.
    $duplicateSource=$sourceData;$duplicateSource['label']='CI Duplicate Source';
    $duplicateResponse=$post($adminCookies,$duplicateSource);
    founder_http_assert(strpos($duplicateResponse['body'],'URL/hash duplicate')!==false,'duplicate source URL is rejected through HTTP');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_sources')->fetchColumn()===56,'duplicate source submission creates no extra row');
    $update=$sourceData;$update['action']='source_update';$update['source_id']=$sourceId;$update['label']='CI Foundation Source Edited';$update['source_url']='https://example.org/foundation-source-edited';
    $post($adminCookies,$update);
    founder_http_assert($pdo->query('SELECT label FROM founder_sources WHERE id='.$sourceId)->fetchColumn()==='CI Foundation Source Edited','source edit persists');
    $verify=$post($adminCookies,['action'=>'source_verify','source_id'=>$sourceId,'authorization_note'=>'CI verification evidence']);
    founder_http_assert(strpos($verify['body'],'উৎসটি যাচাইকৃত')!==false,'source verification succeeds');
    $post($adminCookies,['action'=>'source_disable','source_id'=>$sourceId]);
    founder_http_assert($pdo->query('SELECT status FROM founder_sources WHERE id='.$sourceId)->fetchColumn()==='disabled','source disable persists');
    $post($adminCookies,['action'=>'source_verify','source_id'=>$sourceId,'authorization_note'=>'CI re-verification evidence']);
    founder_http_assert($pdo->query('SELECT status FROM founder_sources WHERE id='.$sourceId)->fetchColumn()==='active','verified disabled source reactivation works');

    $itemData=['action'=>'item_add','source_id'=>$sourceId,'title'=>'CI Founder Item','summary'=>'Synthetic test summary for editorial workflow.','canonical_url'=>'https://example.org/founder-item','language_code'=>'en','author_label'=>'CI'];
    $post($editorCookies,$itemData);
    $itemId=(int)$pdo->query('SELECT id FROM founder_source_items WHERE canonical_url=\'https://example.org/founder-item\'')->fetchColumn();
    founder_http_assert($itemId>0&&$pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='pending','editor can submit item into pending review');

    // Exercise both canonical URL and normalized-content hash deduplication through HTTP.
    $duplicateItem=$itemData;$duplicateItem['title']='Different title for URL duplicate';
    $duplicateUrlResponse=$post($editorCookies,$duplicateItem);
    founder_http_assert(strpos($duplicateUrlResponse['body'],'URL/hash duplicate')!==false,'duplicate canonical URL is rejected through HTTP');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_source_items')->fetchColumn()===1,'duplicate canonical URL creates no extra review item');
    $duplicateHash=$itemData;$duplicateHash['canonical_url']='https://example.org/founder-item-different-url';
    $duplicateHashResponse=$post($editorCookies,$duplicateHash);
    founder_http_assert(strpos($duplicateHashResponse['body'],'URL/hash duplicate')!==false,'duplicate normalized content hash is rejected through HTTP');
    founder_http_assert((int)$pdo->query('SELECT COUNT(*) FROM founder_source_items')->fetchColumn()===1,'duplicate normalized hash creates no extra review item');

    // Exercise editorial search, status filtering and bounded pagination over fifty rows.
    $itemFixture=$pdo->prepare("INSERT INTO founder_source_items (source_id,title,summary,canonical_url,normalized_hash,language_code,collected_at,review_status,created_by) VALUES (?,?,?,?,?,'en',DATE_SUB(NOW(), INTERVAL ? SECOND),'pending',?)");
    for($i=1;$i<=55;$i++){
        $suffix=str_pad((string)$i,3,'0',STR_PAD_LEFT);
        $fixtureTitle='Review Fixture '.$suffix;
        $itemFixture->execute([$sourceId,$fixtureTitle,'Synthetic editorial fixture '.$suffix,'https://example.org/review-fixture-'.$suffix,hash('sha256',$fixtureTitle.' synthetic summary'),1000-$i,$editorId]);
    }
    $itemList=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'Review Fixture','review_status'=>'pending']),$editorCookies);
    founder_http_assert(strpos($itemList['body'],'মোট 55')!==false,'editorial search and review-status filter return the expected total');
    founder_http_assert(strpos($itemList['body'],'item_page=2')!==false,'review queue exposes a second page beyond fifty rows');
    $itemPageTwo=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'Review Fixture','review_status'=>'pending','item_page'=>2]),$editorCookies);
    founder_http_assert(strpos($itemPageTwo['body'],'পৃষ্ঠা 2 / 2')!==false,'review queue pagination loads page two');
    $itemSearch=$request('/admin/founder-sources.php?'.http_build_query(['q'=>'Review Fixture 055','review_status'=>'pending']),$editorCookies);
    founder_http_assert(strpos($itemSearch['body'],'Review Fixture 055')!==false,'review queue searches matching item title');

    $approve=$post($editorCookies,['action'=>'item_approve','item_id'=>$itemId,'review_notes'=>'Approved in synthetic CI review']);
    $routeSource = file_get_contents($root.'/admin/founder-sources.php');
    founder_http_assert($routeSource !== false && strpos($routeSource,'পাবলিক সাইটে স্বয়ংক্রিয় প্রকাশ হয়নি')!==false,'approval explicitly does not auto-publish');
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='approved','editorial approval persists without publication');
    $repeatApprove=$post($editorCookies,['action'=>'item_approve','item_id'=>$itemId,'review_notes'=>'Duplicate approval must be blocked']);
    founder_http_assert(strpos($repeatApprove['body'],'শুধু pending অথবা সংশোধিত তথ্য')!==false,'already-approved item cannot be approved a second time');
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='approved','rejected repeated approval leaves approved state unchanged');
    $post($editorCookies,['action'=>'item_correct','item_id'=>$itemId,'source_id'=>$sourceId,'title'=>'CI Founder Item Corrected','summary'=>'Corrected synthetic summary.','canonical_url'=>'https://example.org/founder-item-corrected','language_code'=>'en','author_label'=>'CI','review_notes'=>'Correction']);
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='corrected','editorial correction persists');
    $post($editorCookies,['action'=>'item_reject','item_id'=>$itemId,'review_notes'=>'Rejected in synthetic CI review']);
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='rejected','editorial rejection persists');
    $approveRejected=$post($editorCookies,['action'=>'item_approve','item_id'=>$itemId,'review_notes'=>'Rejected item must not be approved']);
    founder_http_assert(strpos($approveRejected['body'],'শুধু pending অথবা সংশোধিত তথ্য')!==false,'rejected item cannot be approved without correction');
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='rejected','rejected item remains rejected after blocked approval');
    $post($editorCookies,['action'=>'item_remove','item_id'=>$itemId,'review_notes'=>'Takedown in synthetic CI review']);
    founder_http_assert($pdo->query('SELECT review_status FROM founder_source_items WHERE id='.$itemId)->fetchColumn()==='removed','editorial takedown persists');

    // Verify the route's SELECT ... FOR UPDATE behavior under real two-session MySQL contention.
    $pdo2 = new PDO('mysql:host='.$host.';dbname='.$name.';charset=utf8mb4', $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->beginTransaction();
    $lockOne = $pdo->prepare("SELECT id FROM founder_sources WHERE id=:id AND status <> 'removed' FOR UPDATE");
    $lockOne->execute(['id'=>$sourceId]);
    $pdo2->exec('SET SESSION innodb_lock_wait_timeout=1');
    $lockBlocked = false;
    try {
        $lockTwo = $pdo2->prepare("SELECT id FROM founder_sources WHERE id=:id AND status <> 'removed' FOR UPDATE");
        $lockTwo->execute(['id'=>$sourceId]);
    } catch (PDOException $lockError) {
        $lockBlocked = (string)$lockError->getCode()==='HY000'
            && (int)($lockError->errorInfo[1] ?? 0)===1205;
    } finally {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
    founder_http_assert($lockBlocked,'concurrent MySQL session is blocked by source lifecycle row lock');
    $pdo2 = null;

    // Force audit persistence to fail after source INSERT; route must roll back the source row.
    $pdo->exec("CREATE TRIGGER founder_http_fail_source_audit BEFORE INSERT ON audit_logs FOR EACH ROW BEGIN IF NEW.action='founder_source_added' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='forced CI audit failure'; END IF; END");
    $rollbackSource=$sourceData;$rollbackSource['label']='CI Rollback Source';$rollbackSource['source_url']='https://example.org/rollback-source';
    $rollbackResponse=$post($adminCookies,$rollbackSource);
    $pdo->exec('DROP TRIGGER founder_http_fail_source_audit');
    founder_http_assert(strpos($rollbackResponse['body'],'তথ্য সংরক্ষণ হয়নি')!==false,'audit failure is reported after source write attempt');
    founder_http_assert((int)$pdo->query("SELECT COUNT(*) FROM founder_sources WHERE source_url='https://example.org/rollback-source'")->fetchColumn()===0,'audit failure rolls back the source INSERT atomically');

    $post($adminCookies,['action'=>'source_remove','source_id'=>$sourceId]);
    founder_http_assert($pdo->query('SELECT status FROM founder_sources WHERE id='.$sourceId)->fetchColumn()==='removed','source soft-remove persists');
    $post($adminCookies,['action'=>'source_verify','source_id'=>$sourceId,'authorization_note'=>'must not revive removed']);
    founder_http_assert($pdo->query('SELECT status FROM founder_sources WHERE id='.$sourceId)->fetchColumn()==='removed','soft-removed source cannot be reactivated by verify');
    $expectedAuditActions = [
        'founder_source_added' => 1,
        'founder_source_updated' => 1,
        'founder_source_verified' => 2,
        'founder_source_disabled' => 1,
        'founder_source_removed' => 1,
        'founder_item_submitted_for_review' => 1,
        'founder_item_approved' => 1,
        'founder_item_corrected' => 1,
        'founder_item_rejected' => 1,
        'founder_item_removed' => 1,
    ];
    $auditPlaceholders = implode(',', array_fill(0, count($expectedAuditActions), '?'));
    $auditQuery = $pdo->prepare('SELECT action, COUNT(*) AS event_count FROM audit_logs WHERE action IN ('.$auditPlaceholders.') GROUP BY action');
    $auditQuery->execute(array_keys($expectedAuditActions));
    $actualAuditActions = [];
    foreach ($auditQuery->fetchAll(PDO::FETCH_ASSOC) as $auditRow) {
        $actualAuditActions[(string)$auditRow['action']] = (int)$auditRow['event_count'];
    }
    foreach ($expectedAuditActions as $action => $expectedCount) {
        founder_http_assert(($actualAuditActions[$action] ?? 0) === $expectedCount, 'expected lifecycle audit action count: '.$action);
    }
    founder_http_assert((int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('founder_sources','founder_source_items')")->fetchColumn()===2,'Founder schema exists in disposable database');

    echo "PASS: Founder authenticated HTTP login, Admin/Editor/Reviewer/Accounts role boundaries, CSRF rejection, source lifecycle, editorial lifecycle, audit persistence and no automatic publication.\n";
} finally {
    if(is_resource($server)){proc_terminate($server);proc_close($server);}
    if(is_file($configPath))unlink($configPath);
    if($createdConfigDir&&is_dir($configDir))@rmdir($configDir);
    if(is_file($logPath))unlink($logPath);
}
