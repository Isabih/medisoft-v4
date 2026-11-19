<?php
/**
 * Physical stock count - schema (self-healing, like _rms_tables.php's ensure_rms_tables()).
 *
 * Fresh install: creates stock_count_sessions / stock_count_lines from scratch, batch-aware
 * from the start. Existing install (from before batch/expiry tracking was added, 2026-09-21):
 * adds the batchno/expdate columns and swaps the old one-line-per-product unique key for
 * one-line-per-product-per-batch, via information_schema checks - no manual migration to run,
 * and safe to call on every request (it no-ops once the schema is already current).
 *
 * A product can have several batch lines in the same session (UNIQUE now covers
 * (session_id, prod_id, batchno) instead of just (session_id, prod_id)) - re-entering the same
 * batch edits that one line; a different batch number is a new line, one row per physical batch
 * actually on the shelf.
 */
function ensure_stock_count_tables(PDO $pdo)
{
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_count_sessions (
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

    $pdo->exec("CREATE TABLE IF NOT EXISTS stock_count_lines (
        id                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id                INT UNSIGNED NOT NULL,
        prod_id                   INT NOT NULL,
        batchno                   VARCHAR(30) NOT NULL DEFAULT '',
        expdate                   DATE NULL,
        counted_qty               INT NOT NULL,
        system_balance_at_count   INT NOT NULL DEFAULT 0,
        counted_by                INT NOT NULL,
        counted_at                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        applied_at                DATETIME NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_session_product_batch (session_id, prod_id, batchno),
        KEY idx_prod (prod_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    /* Upgrade path for a facility whose stock_count_lines was created by the original
       (pre-batch) migration: session_id+prod_id unique, no batchno/expdate columns. */
    $cols = $pdo->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_count_lines'")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('batchno', $cols, true)) {
        $pdo->exec("ALTER TABLE stock_count_lines ADD COLUMN batchno VARCHAR(30) NOT NULL DEFAULT '' AFTER prod_id");
    }
    if (!in_array('expdate', $cols, true)) {
        $pdo->exec("ALTER TABLE stock_count_lines ADD COLUMN expdate DATE NULL AFTER batchno");
    }
    $keys = $pdo->query("SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS
                          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'stock_count_lines'")->fetchAll(PDO::FETCH_COLUMN);
    if (in_array('uniq_session_product', $keys, true) && !in_array('uniq_session_product_batch', $keys, true)) {
        $pdo->exec("ALTER TABLE stock_count_lines DROP INDEX uniq_session_product, ADD UNIQUE KEY uniq_session_product_batch (session_id, prod_id, batchno)");
    }
}
