<?php
/**
 * Distribution (counter) count - schema (self-healing, same pattern as _rms_tables.php's
 * ensure_rms_tables() and _stock_count_tables.php's ensure_stock_count_tables()).
 *
 * This is a separate, independent count from the store-side one: its own session/lines
 * tables, its own open/closed lifecycle, its own "migrated" flag. The two are never combined -
 * finalizing the store count never touches this table and vice versa - because they answer
 * different questions ("what's on the store shelf" vs "what's at the dispensing counter").
 *
 * dist_count_lines mirrors stock_count_lines's batch-aware shape (UNIQUE(session_id, prod_id,
 * batchno), so a product can have several batch lines in one session; re-entering the same
 * batch edits that line, a different batch number is a new one) but tracks
 * system_qty_at_count (a snapshot of products.qtty at the moment that batch was counted)
 * instead of a stock-ledger balance, since the counter has no ledger to read from.
 *
 * Also adds products.batchno / products.expdate here (idempotent, information_schema-guarded):
 * the counter has never tracked batch/expiry before - products is a flat qty column, not a
 * ledger like stock - so finalize (dist_count.php) needs somewhere to write the
 * soonest-expiring counted batch's info for a product once counting is done.
 */
function ensure_dist_count_tables(PDO $pdo)
{
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS dist_count_sessions (
        id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        started_by  INT NOT NULL,
        started_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        status      ENUM('open','closed') NOT NULL DEFAULT 'open',
        note        VARCHAR(255) NULL,
        closed_by   INT NULL,
        closed_at   DATETIME NULL,
        PRIMARY KEY (id),
        KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dist_count_lines (
        id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id            INT UNSIGNED NOT NULL,
        prod_id               INT NOT NULL,
        batchno               VARCHAR(30) NOT NULL DEFAULT '',
        expdate               DATE NULL,
        counted_qty           INT NOT NULL,
        system_qty_at_count   INT NOT NULL DEFAULT 0,
        counted_by            INT NOT NULL,
        counted_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        applied_at            DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_session_product_batch (session_id, prod_id, batchno),
        KEY idx_prod (prod_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* products has never carried batch/expiry before - add the columns Phase 2's finalize
       writes the soonest-expiring counted batch into (nullable: most products won't have been
       through a distribution count yet). */
    $cols = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products'")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('batchno', $cols, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN batchno VARCHAR(30) NULL");
    }
    if (!in_array('expdate', $cols, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN expdate DATE NULL");
    }
}
