<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/admin_auth.php';
require_once dirname(__DIR__) . '/includes/admin_layout.php';

$user = admin_require_login();
admin_require_permission($user, 'database.manage');

$checks = [];
$errors = [];
$failureStage = 'database connection';
$failureReference = substr(hash('sha256', uniqid('', true)), 0, 12);

function db_preflight_table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name');
    $stmt->execute(['name' => $table]);
    return (int) $stmt->fetchColumn() > 0;
}

function db_preflight_columns(PDO $pdo, string $table): array
{
    $stmt = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :name');
    $stmt->execute(['name' => $table]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

function db_preflight_add(array &$checks, string $label, bool $ready, string $detail)
{
    $checks[] = ['label' => $label, 'ready' => $ready, 'detail' => $detail];
}

function db_preflight_normalize_column_type(string $columnType): string
{
    $type = strtolower(trim($columnType));
    // MariaDB and older MySQL releases may expose integer display widths.
    $normalized = preg_replace('/^(tinyint|smallint|mediumint|int|integer|bigint)\\([0-9]+\\)( unsigned)?$/', '$1$2', $type);
    return is_string($normalized) ? $normalized : $type;
}

function db_preflight_index_matches(PDO $pdo, string $table, string $index, array $expectedColumns): bool
{
    $stmt = $pdo->prepare('SELECT COLUMN_NAME, SEQ_IN_INDEX, NON_UNIQUE, SUB_PART FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = :table_name AND index_name = :index_name ORDER BY SEQ_IN_INDEX');
    $stmt->execute(['table_name' => $table, 'index_name' => $index]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (count($rows) !== count($expectedColumns)) return false;
    foreach ($expectedColumns as $position => $columnName) {
        $row = $rows[$position];
        if ((string) $row['COLUMN_NAME'] !== $columnName || (int) $row['SEQ_IN_INDEX'] !== $position + 1 || (int) $row['NON_UNIQUE'] !== 1 || $row['SUB_PART'] !== null) return false;
    }
    return true;
}

function db_preflight_default_matches($actual, string $expected): bool
{
    if ($actual === null) return false;
    $normalize = function ($value) { return strtolower(str_replace([' ', '(', ')', '`'], '', trim((string) $value))); };
    return $normalize($actual) === $normalize($expected);
}
function db_preflight_column_definitions(PDO $pdo, string $table): array
{
    $stmt = $pdo->prepare('SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :name');
    $stmt->execute(['name' => $table]);
    $definitions = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $column) {
        $definitions[(string) $column['COLUMN_NAME']] = [
            'type' => db_preflight_normalize_column_type((string) $column['COLUMN_TYPE']),
            'nullable' => (string) $column['IS_NULLABLE'] === 'YES',
            'auto_increment' => stripos((string) $column['EXTRA'], 'auto_increment') !== false,
            'on_update' => stripos((string) $column['EXTRA'], 'on update') !== false,
            'default' => $column['COLUMN_DEFAULT'],
        ];
    }
    return $definitions;
}

try {
    $failureStage = 'PDO connection initialization';
    $pdo = admin_pdo();

    $failureStage = 'PDO driver metadata';
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

    $failureStage = 'PDO server version metadata';
    $serverVersion = (string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION);

    $failureStage = 'active database selection metadata';
    $activeDatabase = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $databaseSelected = $activeDatabase !== '';

    $failureStage = 'database connection check evaluation';
    $databaseConnectionReady = ($driver === 'mysql') && ($databaseSelected === true);

    $failureStage = 'database connection check detail preparation';
    if ($databaseConnectionReady) {
        $databaseConnectionDetail = 'MySQL/MariaDB connection established; server version ' . $serverVersion . '; active database selected.';
    } else {
        $databaseConnectionDetail = 'Database driver or active database selection is not as expected.';
    }

    // Append the first check directly to isolate it from helper/type issues.
    $failureStage = 'database connection check record append';
    $checks[] = [
        'label' => 'Database connection',
        'ready' => $databaseConnectionReady,
        'detail' => $databaseConnectionDetail,
    ];

    $failureStage = 'initial application schema metadata query';
    $baseTables = [
        'admin_users', 'audit_logs', 'site_settings', 'pages', 'news_posts',
        'activities', 'members', 'volunteers', 'donations', 'finance_transactions', 'contact_messages',
    ];
    // Read the required table inventory in one metadata-only query. This avoids
    // issuing eleven separate prepared statements during the first schema check.
    $baseTableStatement = $pdo->query(
        'SELECT TABLE_NAME FROM information_schema.tables WHERE TABLE_SCHEMA = DATABASE()'
    );

    $failureStage = 'initial application schema metadata fetch';
    if (!($baseTableStatement instanceof PDOStatement)) {
        throw new RuntimeException('Initial schema metadata query did not return a statement.');
    }
    $presentTableNames = $baseTableStatement->fetchAll(PDO::FETCH_COLUMN);
    if (!is_array($presentTableNames)) {
        throw new RuntimeException('Initial schema metadata fetch did not return a table list.');
    }

    $failureStage = 'initial application schema metadata normalization';
    $presentBaseTables = array_fill_keys(array_map('strval', $presentTableNames), true);

    $failureStage = 'initial application schema missing-table evaluation';
    $missingBase = [];
    foreach ($baseTables as $table) {
        if (!isset($presentBaseTables[$table])) {
            $missingBase[] = $table;
        }
    }

    $failureStage = 'initial application schema readiness evaluation';
    $initialSchemaReady = count($missingBase) === 0;

    $failureStage = 'initial application schema detail preparation';
    if ($initialSchemaReady) {
        $initialSchemaDetail = count($baseTables) . ' required tables are present.';
    } else {
        $initialSchemaDetail = 'Missing tables: ' . implode(', ', $missingBase);
    }

    // Append this critical first schema result directly, matching the already
    // successful connection-check path and avoiding the shared helper.
    $failureStage = 'initial application schema direct result append';
    $checks[] = [
        'label' => 'Initial application schema',
        'ready' => $initialSchemaReady,
        'detail' => $initialSchemaDetail,
    ];

    $failureStage = 'canonical locality table existence query';
    $localityTableStatement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name'
    );

    $failureStage = 'canonical locality table existence query execution';
    if (!($localityTableStatement instanceof PDOStatement)) {
        throw new RuntimeException('Canonical locality metadata query did not return a statement.');
    }
    $localityTableStatement->execute(['name' => 'community_localities']);

    $failureStage = 'canonical locality table existence result fetch';
    $localityCount = $localityTableStatement->fetchColumn();
    if ($localityCount === false || !is_numeric($localityCount)) {
        throw new RuntimeException('Canonical locality metadata query returned no valid count.');
    }
    $localityExists = (int) $localityCount > 0;

    $failureStage = 'canonical locality table readiness evaluation';
    $localityReady = ($localityExists === true);

    $failureStage = 'canonical locality table detail preparation';
    $localityDetail = $localityReady
        ? 'community_localities exists; rows were not read or changed.'
        : 'community_localities table is missing.';

    // Keep this result append independent from the shared helper so a failure
    // can be attributed to query, fetch, evaluation, detail preparation or append.
    $failureStage = 'canonical locality table direct result append';
    $checks[] = [
        'label' => 'Canonical locality table',
        'ready' => $localityReady,
        'detail' => $localityDetail,
    ];

    $migrationTable = false;
    $migrationColumns = [];
    $applied = [];
    $migrationTrackingReady = false;

    $failureStage = 'migration tracking table existence query preparation';
    $migrationTableStatement = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name'
    );
    if (!($migrationTableStatement instanceof PDOStatement)) {
        throw new RuntimeException('Migration tracking table metadata query did not return a statement.');
    }

    $failureStage = 'migration tracking table existence query execution';
    $migrationTableStatement->execute(['name' => 'schema_migrations']);

    $failureStage = 'migration tracking table existence result fetch';
    $migrationTableCount = $migrationTableStatement->fetchColumn();
    if ($migrationTableCount === false || !is_numeric($migrationTableCount)) {
        throw new RuntimeException('Migration tracking table metadata query returned no valid count.');
    }

    $failureStage = 'migration tracking table readiness evaluation';
    $migrationTable = (int) $migrationTableCount > 0;

    if ($migrationTable) {
        $failureStage = 'migration tracking columns metadata query preparation';
        $migrationColumnsStatement = $pdo->prepare(
            'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :name'
        );
        if (!($migrationColumnsStatement instanceof PDOStatement)) {
            throw new RuntimeException('Migration tracking columns query did not return a statement.');
        }

        $failureStage = 'migration tracking columns metadata query execution';
        $migrationColumnsStatement->execute(['name' => 'schema_migrations']);

        $failureStage = 'migration tracking columns metadata result fetch';
        $migrationColumnsResult = $migrationColumnsStatement->fetchAll(PDO::FETCH_COLUMN);
        if (!is_array($migrationColumnsResult)) {
            throw new RuntimeException('Migration tracking columns query returned no column list.');
        }

        $failureStage = 'migration tracking columns normalization';
        $migrationColumns = array_map('strval', $migrationColumnsResult);

        $failureStage = 'migration tracking required column evaluation';
        $hasVersionColumn = in_array('version', $migrationColumns, true);

        if ($hasVersionColumn) {
            $failureStage = 'migration tracking version records query';
            $migrationVersionsStatement = $pdo->query('SELECT version FROM schema_migrations');
            if (!($migrationVersionsStatement instanceof PDOStatement)) {
                throw new RuntimeException('Migration tracking version query did not return a statement.');
            }

            $failureStage = 'migration tracking version records result fetch';
            $migrationVersionsResult = $migrationVersionsStatement->fetchAll(PDO::FETCH_COLUMN);
            if (!is_array($migrationVersionsResult)) {
                throw new RuntimeException('Migration tracking version query returned no record list.');
            }

            $failureStage = 'migration tracking version records normalization';
            $applied = array_map('strval', $migrationVersionsResult);

            $failureStage = 'migration tracking readiness evaluation';
            $migrationTrackingReady = true;
        }
    }

    $failureStage = 'migration tracking detail preparation';
    if (!$migrationTable) {
        $migrationTrackingDetail = 'schema_migrations is absent; no migration record was created.';
    } elseif (!$hasVersionColumn) {
        $migrationTrackingDetail = 'schema_migrations exists but its required version column is missing.';
    } else {
        $migrationTrackingDetail = count($applied) . ' migration version records found.';
    }

    $failureStage = 'migration tracking direct result append';
    $checks[] = [
        'label' => 'Migration tracking',
        'ready' => $migrationTrackingReady,
        'detail' => $migrationTrackingDetail,
    ];

    $locality029Ready = false;
    $locality029Detail = 'Cannot inspect locality columns because community_localities is missing.';
    if ($localityExists) {
        $failureStage = 'Migration 029 columns metadata query preparation';
        $localityColumnsStatement = $pdo->prepare(
            'SELECT COLUMN_NAME FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = :name'
        );
        if (!($localityColumnsStatement instanceof PDOStatement)) {
            throw new RuntimeException('Migration 029 columns metadata query did not return a statement.');
        }

        $failureStage = 'Migration 029 columns metadata query execution';
        $localityColumnsStatement->execute(['name' => 'community_localities']);

        $failureStage = 'Migration 029 columns metadata result fetch';
        $localityColumnsResult = $localityColumnsStatement->fetchAll(PDO::FETCH_COLUMN);
        if (!is_array($localityColumnsResult)) {
            throw new RuntimeException('Migration 029 columns metadata query returned no column list.');
        }

        $failureStage = 'Migration 029 columns normalization';
        $localityColumns = array_map('strval', $localityColumnsResult);

        $failureStage = 'Migration 029 required columns evaluation';
        $requiredColumns = ['source_title', 'source_url', 'relationship_status', 'source_checked_on', 'source_publisher', 'source_record_key', 'dataset_version', 'verification_note'];
        $missingColumns = array_values(array_diff($requiredColumns, $localityColumns));

        $failureStage = 'Migration 029 locality type metadata query preparation';
        $typeStatement = $pdo->prepare(
            "SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'locality_type'"
        );
        if (!($typeStatement instanceof PDOStatement)) {
            throw new RuntimeException('Migration 029 locality type metadata query did not return a statement.');
        }

        $failureStage = 'Migration 029 locality type metadata query execution';
        $typeStatement->execute();

        $failureStage = 'Migration 029 locality type metadata result fetch';
        $localityTypeValue = $typeStatement->fetchColumn();
        $localityType = is_string($localityTypeValue) ? $localityTypeValue : '';

        $failureStage = 'Migration 029 required locality types evaluation';
        $requiredTypes = ["'division'", "'district'", "'upazila'", "'city_corporation'", "'municipality'", "'union'", "'ward'", "'mouza'", "'village'", "'neighbourhood'"];
        $missingTypes = [];
        foreach ($requiredTypes as $type) {
            if (strpos($localityType, $type) === false) $missingTypes[] = trim($type, "'");
        }

        $failureStage = 'Migration 029 source-record index metadata query preparation';
        $indexStatement = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND index_name = 'uq_locality_source_record'"
        );
        if (!($indexStatement instanceof PDOStatement)) {
            throw new RuntimeException('Migration 029 source-record index metadata query did not return a statement.');
        }

        $failureStage = 'Migration 029 source-record index metadata query execution';
        $indexStatement->execute();

        $failureStage = 'Migration 029 source-record index metadata result fetch';
        $indexValue = $indexStatement->fetchColumn();
        $hasIndex = is_numeric($indexValue) && (int) $indexValue > 0;

        $failureStage = 'Migration 029 schema readiness evaluation';
        $locality029Ready = !$missingColumns && !$missingTypes && $hasIndex;

        $failureStage = 'Migration 029 schema detail preparation';
        $parts = [];
        if ($missingColumns) $parts[] = 'missing columns: ' . implode(', ', $missingColumns);
        if ($missingTypes) $parts[] = 'missing locality types: ' . implode(', ', $missingTypes);
        if (!$hasIndex) $parts[] = 'source-record unique index missing';
        $locality029Detail = $locality029Ready
            ? 'Required columns, locality types and source-key index are present.'
            : implode('; ', $parts);
    }

    // Append this result directly, matching the earlier verified schema-result
    // path. This keeps the Migration 029 result independent from the shared
    // typed helper while the Production append failure is being isolated.
    $failureStage = 'Migration 029 schema result append';
    $checks[] = [
        'label' => 'Migration 029 schema prerequisites/result',
        'ready' => $locality029Ready,
        'detail' => $locality029Detail,
    ];

    $failureStage = 'Migration 029 tracking record evaluation';
    $locality029Tracked = in_array('029', $applied, true);
    $locality029TrackingDetail = $locality029Tracked
        ? '029 is recorded in schema_migrations.'
        : '029 is not recorded in schema_migrations.';

    $failureStage = 'Migration 029 tracking record append';
    db_preflight_add($checks, 'Migration 029 tracking record', $locality029Tracked, $locality029TrackingDetail);

    $failureStage = 'Migration 030 staging schema';
    $batchExists = db_preflight_table_exists($pdo, 'locality_import_batches');
    $candidateExists = db_preflight_table_exists($pdo, 'locality_import_candidates');
    $batchColumns = $batchExists ? db_preflight_columns($pdo, 'locality_import_batches') : [];
    $candidateColumns = $candidateExists ? db_preflight_columns($pdo, 'locality_import_candidates') : [];
    $requiredBatchColumns = ['id', 'source_publisher', 'source_dataset', 'dataset_version', 'source_url', 'license_status', 'file_sha256', 'total_records', 'valid_records', 'warning_records', 'duplicate_records', 'invalid_records', 'status', 'created_by', 'reviewed_by', 'review_note', 'created_at', 'reviewed_at'];
    $requiredCandidateColumns = ['id', 'batch_id', 'source_record_key', 'locality_type', 'name_bn', 'name_en', 'source_code', 'parent_source_key', 'normalized_name', 'validation_status', 'matched_locality_id', 'validation_message', 'raw_payload_json', 'created_at'];
    // Match Migration 030's declared column types and nullability, not only names.
    $expectedBatchDefinitions = [
        'id' => ['bigint unsigned', false, true], 'source_publisher' => ['varchar(180)', false],
        'source_dataset' => ['varchar(180)', false], 'dataset_version' => ['varchar(40)', false],
        'source_url' => ['varchar(500)', false], 'license_status' => ["enum('unknown','review_required','internal_preview_only','redistribution_approved','restricted')", false],
        'file_sha256' => ['char(64)', false], 'total_records' => ['int unsigned', false],
        'valid_records' => ['int unsigned', false], 'warning_records' => ['int unsigned', false],
        'duplicate_records' => ['int unsigned', false], 'invalid_records' => ['int unsigned', false],
        'status' => ["enum('preview','reviewed','rejected','imported','failed')", false],
        'created_by' => ['bigint unsigned', true], 'reviewed_by' => ['bigint unsigned', true],
        'review_note' => ['varchar(1000)', true], 'created_at' => ['timestamp', false], 'reviewed_at' => ['datetime', true],
    ];
    $expectedCandidateDefinitions = [
        'id' => ['bigint unsigned', false, true], 'batch_id' => ['bigint unsigned', false],
        'source_record_key' => ['varchar(190)', false], 'locality_type' => ['varchar(40)', false],
        'name_bn' => ['varchar(180)', true], 'name_en' => ['varchar(180)', true],
        'source_code' => ['varchar(120)', true], 'parent_source_key' => ['varchar(190)', true],
        'normalized_name' => ['varchar(190)', false],
        'validation_status' => ["enum('pending','valid','warning','invalid','duplicate_batch','duplicate_existing')", false],
        'matched_locality_id' => ['bigint unsigned', true], 'validation_message' => ['varchar(500)', true],
        'raw_payload_json' => ['longtext', false], 'created_at' => ['timestamp', false],
    ];
    $batchDefinitions = $batchExists ? db_preflight_column_definitions($pdo, 'locality_import_batches') : [];
    $candidateDefinitions = $candidateExists ? db_preflight_column_definitions($pdo, 'locality_import_candidates') : [];
    $definitionMismatches = [];
    foreach ([['locality_import_batches', $expectedBatchDefinitions, $batchDefinitions], ['locality_import_candidates', $expectedCandidateDefinitions, $candidateDefinitions]] as $definitionSet) {
        list($tableName, $expectedDefinitions, $actualDefinitions) = $definitionSet;
        foreach ($expectedDefinitions as $columnName => $expectedDefinition) {
            $actualDefinition = isset($actualDefinitions[$columnName]) ? $actualDefinitions[$columnName] : null;
            if ($actualDefinition === null || $actualDefinition['type'] !== $expectedDefinition[0] || $actualDefinition['nullable'] !== $expectedDefinition[1] || $actualDefinition['auto_increment'] !== (isset($expectedDefinition[2]) ? $expectedDefinition[2] : false) || $actualDefinition['on_update']) {
                $definitionMismatches[] = $tableName . '.' . $columnName;
            }
        }
    }
    
    $batchEngineStatement = $pdo->prepare('SELECT ENGINE FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name');
    $batchEngineStatement->execute(['name' => 'locality_import_batches']);
    $batchEngine = (string) $batchEngineStatement->fetchColumn();
    $candidateEngineStatement = $pdo->prepare('SELECT ENGINE FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :name');
    $candidateEngineStatement->execute(['name' => 'locality_import_candidates']);
    $candidateEngine = (string) $candidateEngineStatement->fetchColumn();

    // Migration 030 defines each PRIMARY KEY as the single id column.
    // Require the exact width so a drifted composite key cannot pass preflight.
    $batchPrimaryColumnCountStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_batches' AND index_name = 'PRIMARY'");
    $batchPrimaryColumnCountStatement->execute();
    $batchPrimaryColumnCount = (int) $batchPrimaryColumnCountStatement->fetchColumn();
    $batchPrimaryIdStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_batches' AND index_name = 'PRIMARY' AND column_name = 'id' AND seq_in_index = 1");
    $batchPrimaryIdStatement->execute();
    $batchPrimaryIdCount = (int) $batchPrimaryIdStatement->fetchColumn();
    $batchPrimaryIdReady = $batchPrimaryColumnCount === 1 && $batchPrimaryIdCount === 1;

    $candidatePrimaryColumnCountStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND index_name = 'PRIMARY'");
    $candidatePrimaryColumnCountStatement->execute();
    $candidatePrimaryColumnCount = (int) $candidatePrimaryColumnCountStatement->fetchColumn();
    $candidatePrimaryIdStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND index_name = 'PRIMARY' AND column_name = 'id' AND seq_in_index = 1");
    $candidatePrimaryIdStatement->execute();
    $candidatePrimaryIdCount = (int) $candidatePrimaryIdStatement->fetchColumn();
    $candidatePrimaryIdReady = $candidatePrimaryColumnCount === 1 && $candidatePrimaryIdCount === 1;

    $batchRequiredIndexes = [
        'idx_locality_import_status_created' => ['status', 'created_at'],
        'idx_locality_import_source_version' => ['source_publisher', 'source_dataset', 'dataset_version'],
        'idx_locality_import_hash' => ['file_sha256'],
    ];
    $batchMissingIndexes = [];
    foreach ($batchRequiredIndexes as $indexName => $expectedColumns) {
        if (!db_preflight_index_matches($pdo, 'locality_import_batches', $indexName, $expectedColumns)) $batchMissingIndexes[] = $indexName;
    }

    $candidateRequiredIndexes = [
        'idx_locality_import_candidate_status' => ['batch_id', 'validation_status', 'id'],
        'idx_locality_import_candidate_parent' => ['batch_id', 'parent_source_key'],
        'idx_locality_import_candidate_match' => ['locality_type', 'normalized_name'],
    ];
    $candidateMissingIndexes = [];
    foreach ($candidateRequiredIndexes as $indexName => $expectedColumns) {
        if (!db_preflight_index_matches($pdo, 'locality_import_candidates', $indexName, $expectedColumns)) $candidateMissingIndexes[] = $indexName;
    }

    // Validate both the exact index width and the expected ordered columns.
    // Counting only matching positions would incorrectly accept a third column.
    $uniqueCandidateStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND index_name = 'uq_locality_import_candidate_key'");
    $uniqueCandidateStatement->execute();
    $uniqueCandidateColumnCount = (int) $uniqueCandidateStatement->fetchColumn();

    $uniqueCandidateExpectedStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND index_name = 'uq_locality_import_candidate_key' AND non_unique = 0 AND sub_part IS NULL AND ((seq_in_index = 1 AND column_name = 'batch_id') OR (seq_in_index = 2 AND column_name = 'source_record_key'))");
    $uniqueCandidateExpectedStatement->execute();
    $uniqueCandidateExpectedColumnCount = (int) $uniqueCandidateExpectedStatement->fetchColumn();

    $candidateUniqueKeyReady = $uniqueCandidateColumnCount === 2 && $uniqueCandidateExpectedColumnCount === 2;

    // Require the complete FK to target the staging batch table in this database,
    // with exactly one ordered column matching (batch_id) -> (id).
    $candidateForeignKeyColumnCountStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND constraint_name = 'fk_locality_import_candidate_batch'");
    $candidateForeignKeyColumnCountStatement->execute();
    $candidateForeignKeyColumnCount = (int) $candidateForeignKeyColumnCountStatement->fetchColumn();

    $candidateForeignKeyExpectedStatement = $pdo->prepare("SELECT COUNT(*) FROM information_schema.key_column_usage WHERE table_schema = DATABASE() AND table_name = 'locality_import_candidates' AND constraint_name = 'fk_locality_import_candidate_batch' AND referenced_table_schema = DATABASE() AND referenced_table_name = 'locality_import_batches' AND column_name = 'batch_id' AND referenced_column_name = 'id' AND ordinal_position = 1");
    $candidateForeignKeyExpectedStatement->execute();
    $candidateForeignKeyExpectedCount = (int) $candidateForeignKeyExpectedStatement->fetchColumn();

    $candidateForeignKeyReady = $candidateForeignKeyColumnCount === 1 && $candidateForeignKeyExpectedCount === 1;

    $requiredBatchDefaults = ['license_status' => 'unknown', 'total_records' => '0', 'valid_records' => '0', 'warning_records' => '0', 'duplicate_records' => '0', 'invalid_records' => '0', 'status' => 'preview', 'created_at' => 'CURRENT_TIMESTAMP'];
    $requiredCandidateDefaults = ['validation_status' => 'pending', 'created_at' => 'CURRENT_TIMESTAMP'];
    $defaultMismatches = [];
    foreach ([['locality_import_batches', $requiredBatchDefaults, $batchDefinitions], ['locality_import_candidates', $requiredCandidateDefaults, $candidateDefinitions]] as $defaultSet) {
        list($tableName, $expectedDefaults, $actualDefinitions) = $defaultSet;
        foreach ($expectedDefaults as $columnName => $expectedDefault) {
            $actualDefault = isset($actualDefinitions[$columnName]) ? $actualDefinitions[$columnName]['default'] : null;
            if (!db_preflight_default_matches($actualDefault, $expectedDefault)) $defaultMismatches[] = $tableName . '.' . $columnName;
        }
    }
    $missingBatchColumns = array_values(array_diff($requiredBatchColumns, $batchColumns));
    $missingCandidateColumns = array_values(array_diff($requiredCandidateColumns, $candidateColumns));
    $locality030Ready = $batchExists && $candidateExists && !$missingBatchColumns && !$missingCandidateColumns && !$definitionMismatches
        && $batchEngine === 'InnoDB' && $candidateEngine === 'InnoDB'
        && $batchPrimaryIdReady && $candidatePrimaryIdReady
        && !$batchMissingIndexes && !$candidateMissingIndexes && !$defaultMismatches
        && $candidateUniqueKeyReady && $candidateForeignKeyReady;
    $locality030Details = [];
    if (!$batchExists) $locality030Details[] = 'locality_import_batches table missing';
    if (!$candidateExists) $locality030Details[] = 'locality_import_candidates table missing';
    if ($missingBatchColumns) $locality030Details[] = 'batch columns missing: ' . implode(', ', $missingBatchColumns);
    if ($missingCandidateColumns) $locality030Details[] = 'candidate columns missing: ' . implode(', ', $missingCandidateColumns);
    if ($definitionMismatches) $locality030Details[] = 'column type/nullability mismatch: ' . implode(', ', $definitionMismatches);
    if ($defaultMismatches) $locality030Details[] = 'column default mismatch: ' . implode(', ', $defaultMismatches);
    if ($batchExists && $batchEngine !== 'InnoDB') $locality030Details[] = 'locality_import_batches must use InnoDB';
    if ($candidateExists && $candidateEngine !== 'InnoDB') $locality030Details[] = 'locality_import_candidates must use InnoDB';
    if ($batchExists && !$batchPrimaryIdReady) $locality030Details[] = 'locality_import_batches PRIMARY KEY(id) missing or has extra columns';
    if ($candidateExists && !$candidatePrimaryIdReady) $locality030Details[] = 'locality_import_candidates PRIMARY KEY(id) missing or has extra columns';
    if ($batchMissingIndexes) $locality030Details[] = 'batch indexes missing: ' . implode(', ', $batchMissingIndexes);
    if ($candidateMissingIndexes) $locality030Details[] = 'candidate indexes missing: ' . implode(', ', $candidateMissingIndexes);
    if ($candidateExists && !$candidateUniqueKeyReady) $locality030Details[] = 'candidate batch/source-record unique key missing or incorrect';
    if ($candidateExists && !$candidateForeignKeyReady) $locality030Details[] = 'candidate batch foreign key missing or incorrect';
    db_preflight_add($checks, 'Migration 030 staging schema', $locality030Ready, $locality030Ready
        ? 'Both staging tables and all required columns are present; candidate rows remain isolated from canonical localities.'
        : implode('; ', $locality030Details));
    db_preflight_add($checks, 'Migration 030 tracking record', in_array('030', $applied, true), in_array('030', $applied, true) ? '030 is recorded in schema_migrations.' : '030 is not recorded in schema_migrations.');
    
    $failureStage = 'Migration 031 BBS/BGISP schema';
    $locality031Ready = false;
    if ($localityExists && $candidateExists) {
        $localityColumns = db_preflight_columns($pdo, 'community_localities');
        $candidateColumns = db_preflight_columns($pdo, 'locality_import_candidates');
        $typeStmt = $pdo->prepare("SELECT COLUMN_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'community_localities' AND column_name = 'locality_type'");
        $typeStmt->execute();
        $typeDefinition = (string) $typeStmt->fetchColumn();
        $locality031Ready = in_array('code_system', $localityColumns, true)
            && in_array('source_code_system', $candidateColumns, true)
            && strpos($typeDefinition, "'thana'") !== false
            && strpos($typeDefinition, "'metropolitan_thana'") !== false;
    }
    db_preflight_add($checks, 'Migration 031 BBS/BGISP geocode schema', $locality031Ready, $locality031Ready
        ? 'Distinct code-system fields and BBS Thana / Metropolitan Thana types are present.'
        : 'Required code-system columns or BBS Thana locality types are missing.');
    db_preflight_add($checks, 'Migration 031 tracking record', in_array('031', $applied, true), in_array('031', $applied, true) ? '031 is recorded in schema_migrations.' : '031 is not recorded in schema_migrations.');

    $failureStage = 'Migration 032 visitor source attribution schema';
    $sourceTableExists = db_preflight_table_exists($pdo, 'visitor_event_sources');
    $sourceColumns = $sourceTableExists ? db_preflight_columns($pdo, 'visitor_event_sources') : [];
    $requiredSourceColumns = ['event_id', 'source_type', 'source_name', 'source_medium'];
    $missingSourceColumns = array_values(array_diff($requiredSourceColumns, $sourceColumns));
    $source032Ready = $sourceTableExists && !$missingSourceColumns;
    db_preflight_add($checks, 'Migration 032 visitor source attribution schema', $source032Ready, !$sourceTableExists
        ? 'visitor_event_sources is missing.'
        : ($source032Ready ? 'Separate normalized source/medium attribution columns are present.' : 'Missing columns: ' . implode(', ', $missingSourceColumns)));
    db_preflight_add($checks, 'Migration 032 tracking record', in_array('032', $applied, true), in_array('032', $applied, true) ? '032 is recorded in schema_migrations.' : '032 is not recorded in schema_migrations.');

    $failureStage = 'Migration 033 visitor location schema';
    $locationTableExists = db_preflight_table_exists($pdo, 'visitor_event_locations');
    $locationColumns = $locationTableExists ? db_preflight_columns($pdo, 'visitor_event_locations') : [];
    $requiredLocationColumns = ['event_id', 'country_code', 'region_name', 'city_name', 'geo_source', 'database_version'];
    $missingLocationColumns = array_values(array_diff($requiredLocationColumns, $locationColumns));
    $location033Ready = $locationTableExists && !$missingLocationColumns;
    db_preflight_add($checks, 'Migration 033 approximate visitor location schema', $location033Ready, !$locationTableExists
        ? 'visitor_event_locations is missing.'
        : ($location033Ready ? 'Only approximate country/region/city labels and source version columns are present.' : 'Missing columns: ' . implode(', ', $missingLocationColumns)));
    db_preflight_add($checks, 'Migration 033 tracking record', in_array('033', $applied, true), in_array('033', $applied, true) ? '033 is recorded in schema_migrations.' : '033 is not recorded in schema_migrations.');

    $failureStage = 'backup and restore evidence schema';
    $backupOperationsExists = db_preflight_table_exists($pdo, 'backup_operations');
    $backupRestoreTestsExists = db_preflight_table_exists($pdo, 'backup_restore_tests');
    $backupTablesReady = $backupOperationsExists && $backupRestoreTestsExists;
    $backupEvidence = 'Backup evidence tables are missing.';
    if ($backupTablesReady) {
        $backupColumns = db_preflight_columns($pdo, 'backup_operations');
        $restoreColumns = db_preflight_columns($pdo, 'backup_restore_tests');
        $missingBackupColumns = array_values(array_diff(['status'], $backupColumns));
        $missingRestoreColumns = array_values(array_diff(['result', 'environment_type'], $restoreColumns));
        if ($missingBackupColumns || $missingRestoreColumns) {
            $backupTablesReady = false;
            $details = [];
            if ($missingBackupColumns) $details[] = 'backup_operations missing columns: ' . implode(', ', $missingBackupColumns);
            if ($missingRestoreColumns) $details[] = 'backup_restore_tests missing columns: ' . implode(', ', $missingRestoreColumns);
            $backupEvidence = 'Backup evidence tables exist but their schema is incomplete: ' . implode('; ', $details) . '.';
        } else {
            $verifiedCount = (int) $pdo->query("SELECT COUNT(*) FROM backup_operations WHERE status = 'verified'")->fetchColumn();
            $restorePassCount = (int) $pdo->query("SELECT COUNT(*) FROM backup_restore_tests WHERE result = 'passed' AND environment_type = 'isolated_staging'")->fetchColumn();
            $backupEvidence = 'Recorded metadata: ' . $verifiedCount . ' verified backup row(s), ' . $restorePassCount . ' passed restore-test row(s). This page cannot verify archive bytes or independently prove a restore.';
        }
    }
    db_preflight_add($checks, 'Backup / restore evidence records', $backupTablesReady, $backupEvidence);
} catch (Throwable $exception) {
    error_log('Madokmukto database preflight failed ref=' . $failureReference . ' stage=' . $failureStage
        . ' type=' . get_class($exception) . ' message=' . str_replace(["\\r", "\\n"], ' ', $exception->getMessage())
        . ' file=' . $exception->getFile() . ' line=' . $exception->getLine());
    $message = 'Database preflight could not complete at ' . $failureStage . '. Reference: ' . $failureReference . '. No database changes were made.';
    $errors[] = $message;
    // A failed/incomplete run must never display every evaluated check as ready.
    $checks[] = ['label' => 'Preflight completion', 'ready' => false, 'detail' => $message];
}

$readyCount = 0;
foreach ($checks as $check) if ($check['ready']) $readyCount++;
?><!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Database Preflight | মাদকমুক্ত ফাউন্ডেশন</title>
<link rel="stylesheet" href="../assets/css/admin-ui.css?v=20261213-admin-shell1">
<style>
.database-preflight{width:min(920px,calc(100% - 28px));margin:0 auto;padding:24px 0 40px}
.database-preflight .panel{background:#fff;border:1px solid #e1e9df;border-radius:14px;padding:20px;margin:16px 0}
.database-preflight .muted{color:#718078;font-size:14px;line-height:1.7}
.database-preflight table{width:100%;border-collapse:collapse}
.database-preflight th,.database-preflight td{text-align:left;padding:12px;border-bottom:1px solid #edf1ec;vertical-align:top;font-size:14px}
.database-preflight .ready{color:#176344;font-weight:700}
.database-preflight .pending{color:#98630b;font-weight:700}
.database-preflight .notice{background:#fff7df;color:#765514;padding:13px;border-radius:9px;font-size:13px;line-height:1.8;margin-top:14px}
.database-preflight .error{background:#fff0ec;color:#943d2a;padding:12px;border-radius:9px;margin:12px 0}
@media(max-width:640px){.database-preflight .panel{padding:14px}.database-preflight th,.database-preflight td{padding:9px 6px;font-size:12px}}
</style>
</head>
<body class="admin-module-page">
<?php admin_render_header($user, 'Database Preflight', 'database-preflight'); ?>
<main id="admin-main-content" class="database-preflight" tabindex="-1">
<h1>Production Database Preflight</h1>
<p class="muted">এটি কেবল-পঠনযোগ্য পরীক্ষা। বর্তমান সংযোগ, প্রয়োজনীয় টেবিল, Migration 029/030/031/032/033-এর কাঠামো এবং ব্যাকআপ-সংক্রান্ত নথির অবস্থা দেখায়। কোনো Migration, INSERT, UPDATE, DELETE বা Import চালায় না।</p>
<section class="panel">
<h2>পরীক্ষার সারাংশ</h2>
<p><strong><?= (int) $readyCount ?> / <?= count($checks) ?> checks ready</strong></p>
<?php foreach ($errors as $error): ?><div class="error"><?= admin_escape($error) ?></div><?php endforeach; ?>
<table>
<thead><tr><th>পরীক্ষা</th><th>অবস্থা</th><th>বিস্তারিত</th></tr></thead>
<tbody>
<?php foreach ($checks as $check): ?>
<tr>
<td><?= admin_escape($check['label']) ?></td>
<td class="<?= $check['ready'] ? 'ready' : 'pending' ?>"><?= $check['ready'] ? 'প্রস্তুত' : 'যাচাই বাকি' ?></td>
<td><?= admin_escape($check['detail']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<div class="notice"><strong>গুরুত্বপূর্ণ:</strong> Backup Operations টেবিলের তথ্য কেবল নথিভুক্ত metadata। এই পেজ archive checksum, encrypted backup file বা বাস্তব restore স্বাধীনভাবে যাচাই করে না। সব check প্রস্তুত দেখালেও এটি Migration চালানোর অনুমোদন নয়। Migration 029/030 প্রয়োগের আগে আলাদা backup ও restore যাচাই এবং migration-specific approval আবশ্যক।</div>
</section>
</main>
</body>
</html>
