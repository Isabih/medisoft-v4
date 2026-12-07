<?php
/* =============================================================================
   fp/api/_noid_schema.php - schema of the clients-without-ID table
   -----------------------------------------------------------------------------
   Side-effect free on purpose (no session, no headers, no output): it is
   required by api/noid.php (which makes sure the table exists, so the feature
   works the first time it is opened) and by migration 019, so the table is
   defined in exactly ONE place - the same pattern as api/_registry_schema.php.

   What the table is: clients registered from FP Registrations > Register new
   client > "No ID". They are kept apart from fp_registry_clients (which needs an
   ID document). patient_id stays NULL until the FIRST "Start consultation",
   which creates the Medisoft patient (temporary UPID) and links it here.
   ============================================================================= */

/** Columns added after the first release, in the order they are added: name => definition. */
function fp_noid_added_columns(): array
{
    return [
        'method' => 'VARCHAR(40) NULL AFTER reason_no_id',   /* current FP method key */
    ];
}

/** @return string[] statements, each safe to run repeatedly */
function fp_noid_ddl(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS fp_no_id_clients (
           id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           client_code        VARCHAR(20)  NOT NULL,
           given_name         VARCHAR(150) NOT NULL,
           family_name        VARCHAR(150) NOT NULL,
           full_name          VARCHAR(300) NOT NULL,
           sex                ENUM('Female','Male') NOT NULL,
           date_of_birth      DATE NOT NULL,
           phone              VARCHAR(30)  NULL,
           reason_no_id       VARCHAR(40)  NOT NULL,
           method             VARCHAR(40)  NULL,
           guardian_name      VARCHAR(200) NULL,
           guardian_phone     VARCHAR(30)  NULL,
           guardian_id_no     VARCHAR(40)  NULL,
           district           VARCHAR(80)  NULL,
           sector             VARCHAR(80)  NULL,
           cell               VARCHAR(80)  NULL,
           village            VARCHAR(80)  NULL,
           notes              TEXT NULL,
           enrolled_date      DATE NOT NULL,
           status             ENUM('Active','Discharged') NOT NULL DEFAULT 'Active',
           patient_id         INT NULL,
           registered_by      INT NULL,
           registered_by_name VARCHAR(120) NULL,
           created_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
           updated_at         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
           UNIQUE KEY fp_uq_noid_code (client_code),
           INDEX fp_idx_noid_name (full_name),
           INDEX fp_idx_noid_phone (phone),
           INDEX fp_idx_noid_date (enrolled_date),
           INDEX fp_idx_noid_patient (patient_id)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

function fp_noid_table_exists(PDO $pdo): bool
{
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'fp_no_id_clients'");
    $st->execute();
    return (int)$st->fetchColumn() > 0;
}

/** Columns from fp_noid_added_columns() the table does not have yet (['(table)'] when it is missing). */
function fp_noid_missing(PDO $pdo): array
{
    if (!fp_noid_table_exists($pdo)) return ['(table)'];
    $st = $pdo->prepare(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = 'fp_no_id_clients'");
    $st->execute();
    $have = array_map('strtolower', $st->fetchAll(PDO::FETCH_COLUMN));
    return array_values(array_diff(array_keys(fp_noid_added_columns()), $have));
}

/**
 * Bring a table from an earlier release up to date. Only ever ADDS columns and
 * the patient_id index; never touches existing data.
 *
 * @return string[] what was added (empty when already current)
 */
function fp_noid_upgrade(PDO $pdo): array
{
    $added = [];
    foreach (fp_noid_missing($pdo) as $col) {
        $def = fp_noid_added_columns()[$col] ?? null;
        if ($def === null) continue;
        $pdo->exec("ALTER TABLE fp_no_id_clients ADD COLUMN `$col` $def");
        $added[] = $col;
    }
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = 'fp_no_id_clients'
           AND index_name = 'fp_idx_noid_patient'");
    $st->execute();
    if ((int)$st->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE fp_no_id_clients ADD INDEX fp_idx_noid_patient (patient_id)');
        $added[] = 'index fp_idx_noid_patient';
    }
    return $added;
}

/** Create the table when it is missing and add any newer columns. Cheap after the first call per request. */
function fp_noid_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    if (!fp_noid_table_exists($pdo)) {
        foreach (fp_noid_ddl() as $sql) $pdo->exec($sql);
    } else {
        fp_noid_upgrade($pdo);
    }
    $done = true;
}
