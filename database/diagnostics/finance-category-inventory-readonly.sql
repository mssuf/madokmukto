-- RED TEAM: read-only Finance category inventory
-- Target: isolated, sanitized STAGING database ONLY.
-- This script reads category/type/date/count metadata only.
-- It intentionally excludes donor names, phone numbers, descriptions,
-- receipt/reference values, amounts, and administrator identifiers.
-- No INSERT, UPDATE, DELETE, DDL, migration, or journal posting is performed.

-- MySQL 8.x / MariaDB: begin an explicitly read-only transaction.
SET TRANSACTION READ ONLY;
START TRANSACTION READ ONLY;

-- 1) Verify the expected table and required columns exist in this schema.
SELECT
    TABLE_NAME,
    COLUMN_NAME,
    DATA_TYPE,
    IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'finance_transactions'
  AND COLUMN_NAME IN (
      'transaction_type',
      'category',
      'transaction_date'
  )
ORDER BY ORDINAL_POSITION;

-- 2) Inventory exact stored category strings, grouped by transaction type.
-- Counts and date bounds are aggregate metadata; no personal fields are read.
SELECT
    transaction_type,
    category,
    COUNT(*) AS row_count,
    MIN(transaction_date) AS first_seen,
    MAX(transaction_date) AS last_seen
FROM finance_transactions
GROUP BY transaction_type, category
ORDER BY transaction_type, category;

-- 3) Compact totals to reconcile the inventory output.
SELECT
    transaction_type,
    COUNT(*) AS category_count,
    SUM(category_rows) AS transaction_rows
FROM (
    SELECT
        transaction_type,
        category,
        COUNT(*) AS category_rows
    FROM finance_transactions
    GROUP BY transaction_type, category
) AS category_inventory
GROUP BY transaction_type
ORDER BY transaction_type;

COMMIT;
