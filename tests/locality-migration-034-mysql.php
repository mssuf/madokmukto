<?php
declare(strict_types=1);
$host=getenv('LOCALITY_TEST_DB_HOST')?:'127.0.0.1';
$name=getenv('LOCALITY_TEST_DB_NAME')?:'locality_migration_test';
$user=getenv('LOCALITY_TEST_DB_USER')?:'root';
$pass=getenv('LOCALITY_TEST_DB_PASSWORD')?:'';
$pdo=new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4",$user,$pass,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$pdo->exec("DROP TABLE IF EXISTS community_localities");
$pdo->exec("CREATE TABLE community_localities (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,parent_id BIGINT UNSIGNED NULL,locality_type ENUM('division','district','upazila','city_corporation','municipality','union','ward','mouza','village','neighbourhood') NOT NULL,name_bn VARCHAR(180) NOT NULL,code VARCHAR(40) NULL,source_title VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("INSERT INTO community_localities(locality_type,name_bn,code,source_title) VALUES('division','ময়মনসিংহ','BD-45','Curated source')");
$migration=file_get_contents(dirname(__DIR__).'/database/migrations/034_locality_thana_types.sql');
if(!is_string($migration))throw new RuntimeException('Migration 034 missing');
foreach(preg_split('/;\s*(?:\r?\n|$)/',$migration) as $statement){$statement=trim(preg_replace('/^--.*$/m','',$statement));if($statement!=='')$pdo->exec($statement);}
foreach(preg_split('/;\s*(?:\r?\n|$)/',$migration) as $statement){$statement=trim(preg_replace('/^--.*$/m','',$statement));if($statement!=='')$pdo->exec($statement);}
$pdo->exec("INSERT INTO community_localities(locality_type,name_bn) VALUES('thana','পরীক্ষামূলক থানা'),('metropolitan_thana','পরীক্ষামূলক মহানগর থানা')");
$rows=$pdo->query("SELECT locality_type,name_bn,code,source_title FROM community_localities ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
if(count($rows)!==3||$rows[0]['name_bn']!=='ময়মনসিংহ'||$rows[0]['code']!=='BD-45'||$rows[0]['source_title']!=='Curated source')throw new RuntimeException('Existing locality/provenance was not preserved');
$enum=$pdo->query("SHOW COLUMNS FROM community_localities LIKE 'locality_type'")->fetch(PDO::FETCH_ASSOC);
foreach(['division','district','upazila','city_corporation','municipality','union','ward','mouza','village','neighbourhood','thana','metropolitan_thana'] as $type)if(strpos($enum['Type'],"'".$type."'")===false)throw new RuntimeException('ENUM member missing: '.$type);
echo "PASS: Migration 034 fresh apply, replay, old-record preservation and new ENUM values.\n";
