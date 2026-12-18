<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';
$user = admin_require_login();
admin_require_permission($user, 'database.manage');

$pdo = admin_pdo();
$privateConfigPath = dirname(__DIR__) . '/config/config.php';
$privateConfig = is_file($privateConfigPath) ? require $privateConfigPath : [];
$allowHighRiskLocalityMigrations = is_array($privateConfig)
    && isset($privateConfig['allow_high_risk_locality_migrations'])
    && $privateConfig['allow_high_risk_locality_migrations'] === true;
$error = '';
$success = '';
$baseTables = [
    'admin_users', 'audit_logs', 'site_settings', 'pages', 'news_posts',
    'activities', 'members', 'volunteers', 'donations', 'finance_transactions', 'contact_messages',
];
$migrations = [
    '002' => '002_media_gallery.sql',
    '003' => '003_admin_login_limits.sql',
    '004' => '004_finance_adjustment_requests.sql',
    '005' => '005_semi_auto_donations.sql',
    '006' => '006_campaigns.sql',
    '007' => '007_community_welfare.sql',
    '008' => '008_gouripur_locality_seed.sql',
    '009' => '009_gouripur_wards_villages.sql',
    '010' => '010_locality_provenance.sql',
    '011' => '011_manual_ward_selection.sql',
    '012' => '012_public_form_rate_limits.sql',
    '013' => '013_development_issue_status_history.sql',
    '014' => '014_development_issue_progress_updates.sql',
    '015' => '015_development_issue_inspections.sql',
    '016' => '016_development_issue_evidence.sql',
    '017' => '017_household_verification_history.sql',
    '018' => '018_community_support_status_history.sql',
    '019' => '019_audit_log_hash_chain.sql',
    '020' => '020_double_entry_accounting.sql',
    '021' => '021_notices_management.sql',
    '022' => '022_organization_structure.sql',
    '023' => '023_admin_notifications.sql',
    '024' => '024_visitor_analytics.sql',
    '025' => '025_site_menu_management.sql',
    '026' => '026_homepage_builder.sql',
    '027' => '027_media_library_usage_and_trash.sql',
    '028' => '028_backup_operations.sql',
    '029' => '029_nationwide_locality_hierarchy.sql',
    '030' => '030_locality_import_preview.sql',
    '031' => '031_bbs_bgisp_geocode_systems.sql',
    '032' => '032_visitor_source_attribution.sql',
    '033' => '033_visitor_approximate_locations.sql',
    '034' => '034_founder_knowledge_hub.sql',
];
$requiredTables = [
    '002' => ['media_gallery'],
    '003' => ['admin_login_limits'],
    '004' => ['finance_adjustment_requests'],
    '005' => ['donation_payment_channels'],
    '006' => ['campaigns'],
    '007' => ['community_localities', 'household_support_cases', 'community_support_records', 'development_issues'],
    '008' => ['community_localities'],
    '009' => ['community_localities'],
    '010' => ['community_localities'],
    '011' => ['household_support_cases', 'development_issues', 'community_localities'],
    '012' => ['public_rate_limits'],
    '013' => ['development_issue_status_history'],
    '014' => ['development_issue_progress_updates'],
    '015' => ['development_issue_inspections'],
    '016' => ['development_issue_evidence'],
    '017' => ['household_verification_history'],
    '018' => ['community_support_status_history'],
    '019' => ['audit_log_chain', 'audit_chain_state'],
    '020' => ['chart_of_accounts', 'journal_entries', 'journal_lines'],
    '021' => ['notices'],
    '022' => ['departments', 'committee_members'],
    '023' => ['admin_notifications'],
    '024' => ['visitor_events', 'visitor_sessions'],
    '025' => ['site_menu_items'],
    '026' => ['homepage_revisions', 'homepage_publication', 'homepage_publication_history'],
    '027' => ['media_gallery_usage', 'media_gallery_trash'],
    '028' => ['backup_operations', 'backup_restore_tests'],
    '029' => ['community_localities'],
    '030' => ['locality_import_batches', 'locality_import_candidates'],
    '031' => ['community_localities', 'locality_import_candidates'],
    '032' => ['visitor_events', 'visitor_event_sources'],
    '033' => ['visitor_events', 'visitor_event_locations'],
    '034' => ['founder_sources', 'founder_source_items'],
];

function db_update_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name');
    $stmt->execute(['name' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

function db_update_applied(PDO $pdo): array
{
    if (!db_update_table_exists($pdo, 'schema_migrations')) return [];
    return $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
}

/** Return locality migrations that are not safely complete. */
function db_update_locality_migrations_pending(PDO $pdo, array $applied): array
{
    $pending = [];
    $localityExists = db_update_table_exists($pdo, 'community_localities');
    $localityColumns = $localityExists
        ? $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities'")->fetchAll(PDO::FETCH_COLUMN)
        : [];
    $localityType = $localityExists
        ? (string) $pdo->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'locality_type'")->fetchColumn()
        : '';
    $sourceIndex = $localityExists
        ? (int) $pdo->query("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND index_name = 'uq_locality_source_record'")->fetchColumn()
        : 0;
    $required029Columns = ['source_title', 'source_url', 'relationship_status', 'source_checked_on', 'source_publisher', 'source_record_key', 'dataset_version', 'verification_note'];
    $required029Types = ['division', 'district', 'upazila', 'city_corporation', 'municipality', 'union', 'ward', 'mouza', 'village', 'neighbourhood'];
    $ready029 = in_array('029', $applied, true) && $localityExists && $sourceIndex > 0;
    foreach ($required029Columns as $column) {
        if (!in_array($column, $localityColumns, true)) $ready029 = false;
    }
    foreach ($required029Types as $type) {
        if (strpos($localityType, "'" . $type . "'") === false) $ready029 = false;
    }
    if (!$ready029) $pending[] = '029';

    $ready030 = in_array('030', $applied, true)
        && db_update_table_exists($pdo, 'locality_import_batches')
        && db_update_table_exists($pdo, 'locality_import_candidates');
    if (!$ready030) $pending[] = '030';

    $candidateColumns = db_update_table_exists($pdo, 'locality_import_candidates')
        ? $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates'")->fetchAll(PDO::FETCH_COLUMN)
        : [];
    $ready031 = in_array('031', $applied, true)
        && in_array('code_system', $localityColumns, true)
        && in_array('source_code_system', $candidateColumns, true)
        && strpos($localityType, "'thana'") !== false
        && strpos($localityType, "'metropolitan_thana'") !== false;
    if (!$ready031) $pending[] = '031';

    return $pending;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!admin_verify_csrf()) {
        $error = 'সেশন যাচাই হয়নি। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (isset($_POST['migration_action']) && $_POST['migration_action'] === 'founder_034') {
        // Migration 034 is isolated from the separately protected nationwide locality migrations.
        // It is additive, idempotent and does not depend on locality schema/data.
        try {
            $missingBaseTables = array_values(array_filter($baseTables, static function (string $table) use ($pdo): bool {
                return !db_update_table_exists($pdo, $table);
            }));
            if ($missingBaseTables) {
                throw new InvalidArgumentException('প্রাথমিক ডেটাবেজ স্কিমার প্রয়োজনীয় টেবিল অনুপস্থিত: ' . implode(', ', $missingBaseTables) . '। আগে মূল স্কিমা সঠিক ডেটাবেজে Import করুন।');
            }
            $migrationDir = realpath(dirname(__DIR__) . '/database/migrations');
            if ($migrationDir === false) throw new RuntimeException('Migration directory is unavailable.');
            $migrationPath = realpath($migrationDir . DIRECTORY_SEPARATOR . '034_founder_knowledge_hub.sql');
            if ($migrationPath === false || strpos($migrationPath, $migrationDir . DIRECTORY_SEPARATOR) !== 0) {
                throw new RuntimeException('Founder Knowledge Hub migration file is unavailable.');
            }
            $sql = file_get_contents($migrationPath);
            if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('Founder Knowledge Hub migration file is empty.');
            $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(20) NOT NULL PRIMARY KEY,
                migration_name VARCHAR(190) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec($sql);
            $founderTablesReady = db_update_table_exists($pdo, 'founder_sources')
                && db_update_table_exists($pdo, 'founder_source_items');
            $founderIndexes = (int) $pdo->query("SELECT COUNT(DISTINCT index_name) FROM information_schema.statistics
                WHERE table_schema = DATABASE()
                AND ((table_name = 'founder_sources' AND index_name = 'uq_founder_sources_url')
                  OR (table_name = 'founder_source_items' AND index_name IN ('uq_founder_item_canonical_url','uq_founder_item_normalized_hash')))")->fetchColumn();
            if (!$founderTablesReady || $founderIndexes !== 3) {
                throw new RuntimeException('Founder Knowledge Hub tables or required deduplication indexes are incomplete.');
            }
            $stmt = $pdo->prepare('INSERT INTO schema_migrations (version, migration_name) VALUES (:version, :name) ON DUPLICATE KEY UPDATE migration_name = VALUES(migration_name)');
            $stmt->execute(['version' => '034', 'name' => '034_founder_knowledge_hub.sql']);
            admin_audit_required($pdo, (int) $user['id'], 'database_migration_034_applied', 'schema_migrations', null);
            $success = 'Founder Knowledge Hub-এর Migration 034 প্রয়োগ ও যাচাই সম্পন্ন হয়েছে।';
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Founder Knowledge Hub migration 034 failed: ' . $exception->getMessage());
            $error = 'Founder Knowledge Hub Migration 034 সম্পন্ন হয়নি। সার্ভার লগ পরীক্ষা করুন; বিদ্যমান তথ্য মুছে ফেলা হয়নি।';
        }
    } else {
        try {
            // Refuse to report a complete update when the initial schema is missing.
            $missingBaseTables = array_values(array_filter($baseTables, static function (string $table) use ($pdo): bool {
                return !db_update_table_exists($pdo, $table);
            }));
            if ($missingBaseTables) {
                throw new InvalidArgumentException('প্রাথমিক ডেটাবেজ স্কিমার প্রয়োজনীয় টেবিল অনুপস্থিত: ' . implode(', ', $missingBaseTables) . '। আগে database/schema.sql phpMyAdmin দিয়ে সঠিক ডেটাবেজে Import করুন; বিদ্যমান টেবিলের তথ্য মুছবেন না।');
            }

            // Read-only gate runs before schema_migrations creation or any other write.
            $pendingLocalityMigrations = db_update_locality_migrations_pending($pdo, db_update_applied($pdo));
            if ($pendingLocalityMigrations && !$allowHighRiskLocalityMigrations) {
                throw new InvalidArgumentException(
                    'Migration ' . implode(', ', $pendingLocalityMigrations)
                    . ' স্থগিত আছে। বাস্তব Backup archive, SHA-256 checksum এবং আলাদা isolated restore সফলভাবে যাচাই করে hosting-এর ব্যক্তিগত config.php-তে allow_high_risk_locality_migrations=true না দেওয়া পর্যন্ত কোনো Database Update চালানো হবে না। Backup metadata একা যথেষ্ট নয়।'
                );
            }

            $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
                version VARCHAR(20) NOT NULL PRIMARY KEY,
                migration_name VARCHAR(190) NOT NULL,
                applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $applied = db_update_applied($pdo);
            $migrationDir = realpath(dirname(__DIR__) . '/database/migrations');
            if ($migrationDir === false) throw new RuntimeException('Migration directory is unavailable.');

            $completed = [];
            foreach ($migrations as $version => $filename) {
                $tablesReady = true;
                foreach ($requiredTables[$version] as $requiredTable) {
                    if (!db_update_table_exists($pdo, $requiredTable)) {
                        $tablesReady = false;
                        break;
                    }
                }
                // Migration 008 is complete only when all 11 official locality seed records exist.
                if ($version === '008' && $tablesReady) {
                    $seedCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code IN ('GPR-MUN-01','GPR-UN-01','GPR-UN-02','GPR-UN-03','GPR-UN-04','GPR-UN-05','GPR-UN-06','GPR-UN-07','GPR-UN-08','GPR-UN-09','GPR-UN-10')")->fetchColumn();
                    if ($seedCount < 11) $tablesReady = false;
                }
                // Migration 009 is complete only when all 99 numbered wards and 335 gazetteer place records exist.
                if ($version === '009' && $tablesReady) {
                    $wardCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE '%-W__'")->fetchColumn();
                    $villageCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE 'GPR-VIL-%' OR code LIKE 'GPR-MUN-V%'")->fetchColumn();
                    if ($wardCount < 99 || $villageCount < 335) $tablesReady = false;
                }
                if ($version === '010' && $tablesReady) {
                    $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities'")->fetchAll(PDO::FETCH_COLUMN);
                    foreach (['source_title','source_url','relationship_status','source_checked_on'] as $requiredColumn) {
                        if (!in_array($requiredColumn, $columns, true)) $tablesReady = false;
                    }
                }
                if ($version === '011' && $tablesReady) {
                    foreach (['household_support_cases','development_issues'] as $tableName) {
                        $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '" . $tableName . "'")->fetchAll(PDO::FETCH_COLUMN);
                        if (!in_array('ward_id', $columns, true)) $tablesReady = false;
                    }
                }
                if ($version === '031' && $tablesReady) {
                    $localityColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities'")->fetchAll(PDO::FETCH_COLUMN);
                    $candidateColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates'")->fetchAll(PDO::FETCH_COLUMN);
                    $typeDefinition = (string) $pdo->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'locality_type'")->fetchColumn();
                    $tablesReady = in_array('code_system', $localityColumns, true)
                        && in_array('source_code_system', $candidateColumns, true)
                        && strpos($typeDefinition, "'thana'") !== false
                        && strpos($typeDefinition, "'metropolitan_thana'") !== false;
                }
                if ($version === '033' && $tablesReady) {
                    $locationColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'visitor_event_locations'")->fetchAll(PDO::FETCH_COLUMN);
                    $tablesReady = in_array('country_code', $locationColumns, true)
                        && in_array('region_name', $locationColumns, true)
                        && in_array('city_name', $locationColumns, true)
                        && in_array('database_version', $locationColumns, true);
                }
                // Re-run allowlisted idempotent migrations if tracking exists but required objects are missing.
                if (in_array($version, $applied, true) && $tablesReady) continue;
                $path = realpath($migrationDir . DIRECTORY_SEPARATOR . $filename);
                if ($path === false || strpos($path, $migrationDir . DIRECTORY_SEPARATOR) !== 0) {
                    throw new RuntimeException('A required migration file is unavailable.');
                }
                $sql = file_get_contents($path);
                if (!is_string($sql) || trim($sql) === '') {
                    throw new RuntimeException('A migration file is empty or unreadable.');
                }
                // Execute only repository-allowlisted migration files. Migration SQL may include
                // DDL, seed data and guarded schema changes; each script must be reviewed
                // for safe recovery from partial application before it is added here.
                $pdo->exec($sql);
                $stmt = $pdo->prepare('INSERT INTO schema_migrations (version, migration_name) VALUES (:version, :name) ON DUPLICATE KEY UPDATE migration_name = VALUES(migration_name)');
                $stmt->execute(['version' => $version, 'name' => $filename]);
                $completed[] = $version;
            }

            admin_audit_required($pdo, (int) $user['id'], 'database_migrations_applied', 'schema_migrations', null);
            $success = $completed
                ? 'ডেটাবেজ আপডেট সম্পন্ন হয়েছে। Migration: ' . implode(', ', $completed)
                : 'সব নির্ধারিত ডেটাবেজ আপডেট আগে থেকেই প্রয়োগ করা আছে।';
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Madokmukto database update failed: ' . $exception->getMessage());
            $error = 'ডেটাবেজ আপডেট সম্পন্ন হয়নি। সার্ভার লগ পরীক্ষা করুন; বিদ্যমান তথ্য পরিবর্তন বা মুছে ফেলা হয়নি।';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $success !== '') {
    header('Location: database-update.php?saved=1');
    exit;
}
if (isset($_GET['saved']) && $_GET['saved'] === '1') {
    $success = 'ডেটাবেজ আপডেট প্রক্রিয়া সম্পন্ন হয়েছে। নিচে বর্তমান অবস্থা দেখুন।';
}

$statusWarnings = [];
$applied = [];
$appliedReadFailed = false;
try {
    $applied = db_update_applied($pdo);
} catch (Throwable $exception) {
    $appliedReadFailed = true;
    $statusWarnings[] = 'Migration প্রয়োগের রেকর্ড পড়া যায়নি।';
    error_log('Madokmukto migration status failed: ' . $exception->getMessage());
}

/**
 * Status-only metadata reads must never prevent the Admin page from rendering.
 * The strict db_update_table_exists() remains unchanged for all write gates.
 */
function db_update_status_table_exists(PDO $pdo, string $table, array &$warnings, &$failed): bool
{
    try {
        return db_update_table_exists($pdo, $table);
    } catch (Throwable $exception) {
        $failed = true;
        $warnings[] = 'কিছু টেবিলের অবস্থা যাচাই করা যায়নি।';
        error_log('Madokmukto database status table lookup failed for ' . $table . ': ' . $exception->getMessage());
        return false;
    }
}

$baseStatuses = [];
foreach ($baseTables as $table) {
    $lookupFailed = false;
    $exists = db_update_status_table_exists($pdo, $table, $statusWarnings, $lookupFailed);
    $baseStatuses[] = [
        'table' => $table,
        'table_exists' => $exists,
        'status_checked' => !$lookupFailed,
    ];
}

$statuses = [];
$pendingLocalityMigrations = [];
try {
    $pendingLocalityMigrations = db_update_locality_migrations_pending($pdo, $applied);
} catch (Throwable $exception) {
    $statusWarnings[] = 'জাতীয় এলাকার Migration নিরাপত্তা-অবস্থা যাচাই করা যায়নি।';
    error_log('Madokmukto locality migration gate status failed: ' . $exception->getMessage());
}

foreach ($migrations as $version => $filename) {
    $tables = $requiredTables[$version];
    $statusReadFailed = $appliedReadFailed;
    $recordReady = in_array($version, $applied, true);
    $recordStatus = $recordReady ? 'প্রয়োগ রেকর্ড আছে' : 'রেকর্ড নেই';
    $objectsReady = true;

    try {
        $missingTables = [];
        foreach ($tables as $requiredTable) {
            $lookupFailed = false;
            if (!db_update_status_table_exists($pdo, $requiredTable, $statusWarnings, $lookupFailed)) {
                $missingTables[] = $requiredTable;
            }
            if ($lookupFailed) $statusReadFailed = true;
        }
        $objectsReady = !$missingTables;

        if ($version === '008' && $objectsReady) {
            $seedCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code IN ('GPR-MUN-01','GPR-UN-01','GPR-UN-02','GPR-UN-03','GPR-UN-04','GPR-UN-05','GPR-UN-06','GPR-UN-07','GPR-UN-08','GPR-UN-09','GPR-UN-10')")->fetchColumn();
            $recordStatus = $seedCount . '/11 এলাকা যুক্ত';
            $objectsReady = $seedCount >= 11;
            $recordReady = $objectsReady && $recordReady;
        }
        if ($version === '009' && $objectsReady) {
            $wardCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE '%-W__'")->fetchColumn();
            $villageCount = (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE code LIKE 'GPR-VIL-%' OR code LIKE 'GPR-MUN-V%'")->fetchColumn();
            $recordStatus = $wardCount . '/99 ওয়ার্ড · ' . $villageCount . '/335 গ্রাম/এলাকা';
            $objectsReady = $wardCount >= 99 && $villageCount >= 335;
            $recordReady = $objectsReady && $recordReady;
        }
        if ($version === '010' && $objectsReady) {
            $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities'")->fetchAll(PDO::FETCH_COLUMN);
            $requiredColumns = ['source_title','source_url','relationship_status','source_checked_on'];
            $missingColumns = array_diff($requiredColumns, $columns);
            $objectsReady = !$missingColumns;
            $sourceCount = $objectsReady ? (int) $pdo->query("SELECT COUNT(*) FROM community_localities WHERE source_title IS NOT NULL AND relationship_status IS NOT NULL")->fetchColumn() : 0;
            $recordStatus = $objectsReady ? $sourceCount . 'টি এলাকার উৎস/যাচাই অবস্থা' : 'প্রয়োজনীয় উৎস কলাম অনুপস্থিত';
            $recordReady = $objectsReady && $recordReady;
        }
        if ($version === '011' && $objectsReady) {
            foreach (['household_support_cases','development_issues'] as $tableName) {
                $columns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = '" . $tableName . "'")->fetchAll(PDO::FETCH_COLUMN);
                if (!in_array('ward_id', $columns, true)) $objectsReady = false;
            }
            $recordStatus = $objectsReady ? 'পরিবার ও উন্নয়ন তথ্যে আলাদা ওয়ার্ড সংরক্ষণ কলাম প্রস্তুত' : 'ওয়ার্ড সংরক্ষণ কলাম অনুপস্থিত';
            $recordReady = $objectsReady && $recordReady;
        }
        if ($version === '031' && $objectsReady) {
            $localityColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities'")->fetchAll(PDO::FETCH_COLUMN);
            $candidateColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates'")->fetchAll(PDO::FETCH_COLUMN);
            $typeDefinition = (string) $pdo->query("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'locality_type'")->fetchColumn();
            $objectsReady = in_array('code_system', $localityColumns, true)
                && in_array('source_code_system', $candidateColumns, true)
                && strpos($typeDefinition, "'thana'") !== false
                && strpos($typeDefinition, "'metropolitan_thana'") !== false;
            $recordStatus = $objectsReady ? 'BBS/BGISP code-system fields ও Thana স্তর প্রস্তুত' : 'Geocode schema update প্রয়োজন';
            $recordReady = $objectsReady && $recordReady;
        }
        if ($version === '033' && $objectsReady) {
            $locationColumns = $pdo->query("SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'visitor_event_locations'")->fetchAll(PDO::FETCH_COLUMN);
            $objectsReady = in_array('country_code', $locationColumns, true)
                && in_array('region_name', $locationColumns, true)
                && in_array('city_name', $locationColumns, true)
                && in_array('database_version', $locationColumns, true);
            $recordStatus = $objectsReady ? 'আনুমানিক অঞ্চল/শহর সংরক্ষণের কাঠামো প্রস্তুত' : 'GeoIP location schema update প্রয়োজন';
            $recordReady = $objectsReady && $recordReady;
        }
    } catch (Throwable $exception) {
        $statusReadFailed = true;
        $objectsReady = false;
        $recordReady = false;
        $recordStatus = 'তথ্য পড়া যায়নি';
        $statusWarnings[] = 'এক বা একাধিক Migration-এর বিস্তারিত অবস্থা পড়া যায়নি।';
        error_log('Madokmukto migration ' . $version . ' status detail failed: ' . $exception->getMessage());
    }

    if ($statusReadFailed) {
        $recordReady = false;
        if ($recordStatus === 'রেকর্ড নেই') $recordStatus = 'যাচাই করা যায়নি';
    }
    $statuses[] = [
        'version' => $version,
        'filename' => $filename,
        'table' => implode(', ', $tables),
        'table_exists' => $objectsReady,
        'status_checked' => !$statusReadFailed,
        'tracked' => $recordReady,
        'record_status' => $recordStatus,
    ];
}

$migrationTotal = count($statuses);
$migrationReady = count(array_filter($statuses, static function (array $status): bool {
    return $status['status_checked'] && $status['table_exists'] && $status['tracked'];
}));
$migrationUnknown = count(array_filter($statuses, static function (array $status): bool {
    return !$status['status_checked'];
}));
$migrationPending = $migrationTotal - $migrationReady - $migrationUnknown;
$baseReady = count(array_filter($baseStatuses, static function (array $status): bool {
    return $status['status_checked'] && $status['table_exists'];
}));
?><!doctype html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>ডেটাবেজ আপডেট | মাদকমুক্ত ফাউন্ডেশন</title>
<style>
*{box-sizing:border-box}body{margin:0;background:#f4f7f2;color:#193a30;font-family:system-ui,"Noto Sans Bengali",sans-serif}.wrap{width:min(900px,calc(100% - 28px));margin:auto}header{background:#103b31;color:white;padding:16px}header a{float:right;color:white}main{padding:24px 0}.panel{background:white;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin:16px 0}.muted{color:#718078;font-size:14px;line-height:1.7}.msg{padding:12px;border-radius:9px;background:#eaf7ed;margin:12px 0}.err{background:#fff0ec;color:#943d2a}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:11px;border-bottom:1px solid #edf1ec;font-size:14px}.ok{color:#176344;font-weight:700}.pending{color:#98630b;font-weight:700}button{border:0;border-radius:9px;background:#176344;color:white;padding:12px 18px;font:inherit;font-weight:700;cursor:pointer}.warning{background:#fff7df;color:#765514;padding:12px;border-radius:9px;font-size:13px;line-height:1.7}
</style><link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1"></head><body class="admin-module-page">
<?php admin_render_header($user, 'ডেটাবেজ আপডেট', 'database'); ?>
<main class="wrap"><h1>নিরাপদ ডেটাবেজ আপডেট</h1><p class="muted">এই পেজ কেবল নির্দিষ্ট, সংস্করণ-নিয়ন্ত্রিত এবং পুনরায় চালানো-নিরাপদ টেবিল আপডেট প্রয়োগ করে। কোনো সদস্য, অনুদান, সংবাদ, অ্যাডমিন বা বিদ্যমান লেনদেন মুছে ফেলা বা পরিবর্তন করা হয় না।</p>
<?php if($error !== ''): ?><div class="msg err"><?=admin_escape($error)?></div><?php endif; ?>
<?php if($success !== ''): ?><div class="msg"><?=admin_escape($success)?></div><?php endif; ?>
<?php if($statusWarnings): ?><div class="msg err">কিছু ডেটাবেজ স্ট্যাটাস পড়া যায়নি। নিচে পাওয়া তথ্য দেখানো হয়েছে; “যাচাই হয়নি” মানে টেবিল অনুপস্থিত—এমন নয়। বিস্তারিত কারণ সার্ভার লগে সংরক্ষিত আছে।</div><?php endif; ?>
<div class="panel"><strong>Migration সারসংক্ষেপ:</strong> <?=admin_escape((string)$migrationTotal)?>টি · সম্পূর্ণ <?=admin_escape((string)$migrationReady)?>টি · অসম্পূর্ণ <?=admin_escape((string)$migrationPending)?>টি · যাচাই হয়নি <?=admin_escape((string)$migrationUnknown)?>টি
<br><strong>প্রাথমিক টেবিল:</strong> <?=admin_escape((string)$baseReady)?> / <?=admin_escape((string)count($baseStatuses))?>টি প্রস্তুত</div>
<?php if($pendingLocalityMigrations && !$allowHighRiskLocalityMigrations): ?><div class="msg err">Migration <?=admin_escape(implode(', ', $pendingLocalityMigrations))?> নিরাপত্তার কারণে স্থগিত। প্রকৃত Backup archive ও SHA-256 checksum এবং আলাদা isolated restore যাচাই না হওয়া পর্যন্ত সাধারণ Update বোতাম কোনো Migration চালাবে না। কেবল hosting-এর ব্যক্তিগত config.php-তে server-side অনুমোদন দেওয়া যায়; browser request দিয়ে এটি bypass করা যায় না।</div><?php endif; ?>
<section class="panel"><h2>আপডেটের অবস্থা</h2><table><thead><tr><th>Migration</th><th>টেবিল</th><th>অবস্থা</th><th>রেকর্ড</th></tr></thead><tbody>
<?php foreach($statuses as $status): ?><tr><td><?=admin_escape($status['version'] . ' · ' . $status['filename'])?></td><td><?=admin_escape($status['table'])?></td><td class="<?=$status['status_checked']?($status['table_exists']?'ok':'pending'):'pending'?>"><?=$status['status_checked']?($status['table_exists']?'সম্পূর্ণ':'অসম্পূর্ণ'):'যাচাই হয়নি'?></td><td class="<?=$status['tracked']?'ok':'pending'?>"><?=admin_escape($status['record_status'])?></td></tr><?php endforeach; ?>
</tbody></table>
<h3>প্রাথমিক ডেটাবেজ টেবিল</h3><p class="muted">নিচের সব টেবিল তৈরি না থাকলে প্রথমে মূল স্কিমা Import করতে হবে।</p><table><thead><tr><th>টেবিল</th><th>অবস্থা</th></tr></thead><tbody>
<?php foreach($baseStatuses as $status): ?><tr><td><?=admin_escape($status['table'])?></td><td class="<?=$status['status_checked']?($status['table_exists']?'ok':'pending'):'pending'?>"><?=$status['status_checked']?($status['table_exists']?'প্রস্তুত':'অনুপস্থিত'):'যাচাই হয়নি'?></td></tr><?php endforeach; ?>
</tbody></table>
<form method="post"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><button type="submit">নিরাপদ ডেটাবেজ আপডেট চালান</button></form>
<form method="post" style="margin-top:12px"><input type="hidden" name="csrf" value="<?=admin_escape(admin_csrf_token())?>"><input type="hidden" name="migration_action" value="founder_034"><button type="submit">Founder Knowledge Hub Migration 034 চালান</button></form>
<p class="muted">Migration 034 আলাদাভাবে চালানো যায়; এটি জাতীয় Locality Migration 029–031-এর অনুমোদন-গেট পরিবর্তন করে না।</p>
<p class="warning">শুধুমাত্র Super Admin এই কাজ করতে পারবেন। HostNin MySQL ব্যবহারকারীর CREATE TABLE অনুমতি থাকতে হবে। আপডেট ব্যর্থ হলে কোনো গোপন তথ্য এখানে দেখানো হবে না।</p></section></main></body></html>
