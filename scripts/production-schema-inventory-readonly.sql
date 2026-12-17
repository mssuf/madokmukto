-- MADOKMUKTO FOUNDATION: READ-ONLY SCHEMA / FOREIGN KEY INVENTORY
-- Run only with a dedicated SELECT-only database account.
-- This file contains SELECT statements only. It performs no DDL or DML.
-- Do not export row data, credentials, personal information, or raw secrets.

-- 1. Engine/version and selected database (mask database name in shared reports).
SELECT VERSION() AS mysql_version,
       @@version_comment AS mysql_distribution,
       DATABASE() AS selected_database,
       CURRENT_USER() AS authenticated_database_account;

-- 2. Table inventory and storage engine.
SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_ROWS,
       DATA_LENGTH, INDEX_LENGTH, CREATE_TIME, UPDATE_TIME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;

-- 3. Column inventory.
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, COLUMN_TYPE,
       IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME, ORDINAL_POSITION;

-- 4. Primary and unique key inventory.
SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
FROM information_schema.TABLE_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE()
  AND CONSTRAINT_TYPE IN ('PRIMARY KEY', 'UNIQUE')
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

-- 5. Foreign keys, including referential actions.
SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME,
       kcu.COLUMN_NAME, kcu.REFERENCED_TABLE_SCHEMA,
       kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
       rc.UPDATE_RULE, rc.DELETE_RULE, kcu.ORDINAL_POSITION
FROM information_schema.KEY_COLUMN_USAGE AS kcu
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
  ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
 AND rc.TABLE_NAME = kcu.TABLE_NAME
WHERE kcu.CONSTRAINT_SCHEMA = DATABASE()
  AND kcu.REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.ORDINAL_POSITION;

-- 6. Actor references to central admin_users (if present in this schema).
SELECT kcu.TABLE_NAME, kcu.CONSTRAINT_NAME, kcu.COLUMN_NAME,
       kcu.REFERENCED_TABLE_NAME, kcu.REFERENCED_COLUMN_NAME,
       rc.UPDATE_RULE, rc.DELETE_RULE
FROM information_schema.KEY_COLUMN_USAGE AS kcu
LEFT JOIN information_schema.REFERENTIAL_CONSTRAINTS AS rc
  ON rc.CONSTRAINT_SCHEMA = kcu.CONSTRAINT_SCHEMA
 AND rc.CONSTRAINT_NAME = kcu.CONSTRAINT_NAME
 AND rc.TABLE_NAME = kcu.TABLE_NAME
WHERE kcu.CONSTRAINT_SCHEMA = DATABASE()
  AND kcu.REFERENCED_TABLE_NAME = 'admin_users'
ORDER BY kcu.TABLE_NAME, kcu.CONSTRAINT_NAME;

-- 7. Migration/version tables: inventory names only; inspect the actual schema
-- before preparing any version query. Do not assume a migration table name.
SELECT TABLE_NAME
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
  AND (LOWER(TABLE_NAME) LIKE '%migration%'
       OR LOWER(TABLE_NAME) LIKE '%schema%version%')
ORDER BY TABLE_NAME;
