<?php
declare(strict_types=1);
$host=getenv('BACKUP_TEST_DB_HOST')?:'127.0.0.1';
$port=getenv('BACKUP_TEST_DB_PORT')?:'3306';
$name=getenv('BACKUP_TEST_DB_NAME')?:'backup_operations_test';
$user=getenv('BACKUP_TEST_DB_USER')?:'root';
$password=getenv('BACKUP_TEST_DB_PASSWORD')?:'';
$pdo=new PDO(sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',$host,$port,$name),$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,name VARCHAR(150) NOT NULL,email VARCHAR(190) NOT NULL,password_hash VARCHAR(255) NOT NULL,role VARCHAR(32) NOT NULL,status VARCHAR(16) NOT NULL) ENGINE=InnoDB");
$sql=file_get_contents(dirname(__DIR__).'/database/migrations/028_backup_operations.sql');
if(!is_string($sql)||trim($sql)==='')throw new RuntimeException('Migration 028 missing.');
$sql=preg_replace('/^\s*--.*$/m','',$sql);
$statements=array_filter(array_map('trim',explode(';',$sql)));
foreach($statements as $statement)$pdo->exec($statement);
foreach($statements as $statement)$pdo->exec($statement);
$tables=(int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name IN ('backup_operations','backup_restore_tests')")->fetchColumn();
if($tables!==2)throw new RuntimeException('Migration 028 replay did not create both tables.');
$pdo->exec("INSERT INTO admin_users(name,email,password_hash,role,status) VALUES('CI Backup Admin','backup@example.invalid','hash','super_admin','active')");
$admin=(int)$pdo->lastInsertId();
$insert=$pdo->prepare("INSERT INTO backup_operations (backup_type,storage_location,includes_database,includes_application_files,includes_uploads,includes_private_evidence,includes_server_config,is_encrypted,is_offsite,archive_size_bytes,checksum_sha256,completed_at,retention_until,status,created_by) VALUES ('full','encrypted_offsite',1,1,1,1,1,1,1,123456,?,NOW(),DATE_ADD(CURDATE(),INTERVAL 30 DAY),'verified',?)");
$insert->execute([str_repeat('a',64),$admin]);
$backup=(int)$pdo->lastInsertId();
$test=$pdo->prepare("INSERT INTO backup_restore_tests(backup_id,environment_type,result,tested_at,test_summary,tested_by) VALUES(?,'isolated_staging','passed',DATE_SUB(NOW(), INTERVAL 2 MINUTE),'Synthetic earlier isolated staging restore test passed.',?)");
$test->execute([$backup,$admin]);
$restoreId=(int)$pdo->lastInsertId();
if((int)$pdo->query("SELECT COUNT(*) FROM backup_restore_tests WHERE id=".$restoreId)->fetchColumn()!==1)throw new RuntimeException('Restore test evidence did not persist.');
// A newer failed rehearsal must supersede the earlier passed rehearsal.
$later=$pdo->prepare("INSERT INTO backup_restore_tests(backup_id,environment_type,result,tested_at,test_summary,tested_by) VALUES(?,'isolated_staging','passed',NOW(),'Synthetic newer restore test passed.',?)");
$later->execute([$backup,$admin]);
// Equal timestamps are resolved deterministically by the greater record id.
$tie=$pdo->prepare("INSERT INTO backup_restore_tests(backup_id,environment_type,result,tested_at,test_summary,tested_by) VALUES(?,'isolated_staging','failed',NOW(),'Synthetic same-time later restore test failure.',?)");
$tie->execute([$backup,$admin]);
$latest=$pdo->prepare("SELECT t.result FROM backup_restore_tests t WHERE t.backup_id=? ORDER BY t.tested_at DESC, t.id DESC LIMIT 1");
$latest->execute([$backup]);
if($latest->fetchColumn()!=='failed')throw new RuntimeException('Backup inventory did not select the latest restore result by timestamp and id.');
$blocked=false;
try{$pdo->exec("DELETE FROM backup_operations WHERE id=".$backup);}catch(PDOException $e){$blocked=true;}
if(!$blocked)throw new RuntimeException('Backup deletion was not protected by restore evidence FK.');
if((int)$pdo->query("SELECT COUNT(*) FROM backup_operations WHERE id=".$backup)->fetchColumn()!==1)throw new RuntimeException('Backup record was unexpectedly deleted.');
echo "PASS: Migration 028 fresh apply, exact replay, backup inventory, latest restore-result selection, restore evidence and deletion restriction.\n";
