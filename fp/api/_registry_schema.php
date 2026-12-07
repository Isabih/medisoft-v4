<?php
/* =============================================================================
   fp/api/_registry_schema.php - schema of the FP-registered clients table
   -----------------------------------------------------------------------------
   Side-effect free on purpose (no session, no headers, no output): it is
   required by api/registry.php and api/registry-link.php (which make sure the
   table exists, so the feature works the first time it is opened) and by the
   migration runner (017 creates the table, 018 adds the Medisoft link and the
   insurance columns), so the table is defined in exactly ONE place.

   What the table is: clients who were REGISTERED FROM INSIDE the FP module
   (FP List > New Client > "Register new patient"). Each one carries the identity
   the registration form captures: ID document (National ID / passport / other),
   UPID, names, sex, date of birth, phone, nationality, residence, the full
   district > sector > cell > village address and - since the form became the full
   Medisoft registration - the insurance and card number.

   A registration is written in ONE transaction together with the Medisoft
   patient (patients + upid_patients), the FP enrolment and today's FP queue
   entry, so patient_id is always set for new rows. Rows saved by the two
   previous versions of this feature can carry patient_id = NULL (never linked)
   or profile_complete = 0 (linked with placeholder insurance); they are left
   as they are - registering the same person again completes an unlinked one.
   ============================================================================= */

/** Columns added after 017, in the order they are added: name => definition. */
function fp_registry_link_columns(): array
{
    return [
        'given_name'           => 'VARCHAR(150) NULL AFTER full_name',
        'family_name'          => 'VARCHAR(150) NULL AFTER given_name',
        'patient_id'           => 'INT NULL',
        'linked_at'            => 'DATETIME NULL',
        'linked_by'            => 'INT NULL',
        'profile_complete'     => 'TINYINT(1) NOT NULL DEFAULT 0',
        'profile_completed_at' => 'DATETIME NULL',
        'profile_completed_by' => 'INT NULL',
        'insurance'            => 'VARCHAR(40) NULL',
        'insurance_number'     => 'VARCHAR(80) NULL',
    ];
}

/** @return string[] statements, each safe to run repeatedly */
function fp_registry_ddl(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS fp_registry_clients (
           id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           client_code          VARCHAR(20)  NOT NULL,
           full_name            VARCHAR(200) NOT NULL,
           given_name           VARCHAR(150) NULL,
           family_name          VARCHAR(150) NULL,
           sex                  ENUM('Female','Male') NOT NULL,
           date_of_birth        DATE NOT NULL,
           phone                VARCHAR(30)  NULL,
           doc_type             ENUM('nid','passport','other') NOT NULL DEFAULT 'nid',
           national_id          VARCHAR(20)  NULL,
           passport_no          VARCHAR(30)  NULL,
           other_id             VARCHAR(60)  NULL,
           upid                 VARCHAR(40)  NULL,
           upid_temporary       TINYINT(1)   NOT NULL DEFAULT 0,
           country_of_residence VARCHAR(80)  NULL,
           nationality          VARCHAR(80)  NULL,
           province             VARCHAR(80)  NULL,
           district             VARCHAR(80)  NULL,
           sector               VARCHAR(80)  NULL,
           cell                 VARCHAR(80)  NULL,
           village              VARCHAR(80)  NULL,
           district_id          INT NULL,
           sector_id            INT NULL,
           cell_id              INT NULL,
           village_id           INT NULL,
           enrolled_date        DATE NOT NULL,
           status               ENUM('Active','Discharged') NOT NULL DEFAULT 'Active',
           registered_by        INT NULL,
           registered_by_name   VARCHAR(120) NULL,
           patient_id           INT NULL,
           linked_at            DATETIME NULL,
           linked_by            INT NULL,
           profile_complete     TINYINT(1) NOT NULL DEFAULT 0,
           profile_completed_at DATETIME NULL,
           profile_completed_by INT NULL,
           insurance            VARCHAR(40) NULL,
           insurance_number     VARCHAR(80) NULL,
           created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
           updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
           UNIQUE KEY fp_uq_regcl_code (client_code),
           UNIQUE KEY fp_uq_regcl_nid  (national_id),
           INDEX fp_idx_regcl_upid     (upid),
           INDEX fp_idx_regcl_passport (passport_no),
           INDEX fp_idx_regcl_other    (other_id),
           INDEX fp_idx_regcl_name     (full_name),
           INDEX fp_idx_regcl_enrolled (enrolled_date),
           INDEX fp_idx_regcl_patient  (patient_id)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

/**
 * Bring a table created by 017 up to date (migration 018 does the same, so a
 * centre that never runs the migration still works the first time the page is
 * opened). Only ever ADDS columns / an index; never touches existing data.
 *
 * @return string[] what was added (empty when already current)
 */
function fp_registry_upgrade(PDO $pdo): array
{
    $st = $pdo->prepare(
        "SELECT column_name FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = 'fp_registry_clients'");
    $st->execute();
    $have = array_map('strtolower', $st->fetchAll(PDO::FETCH_COLUMN));

    $added = [];
    foreach (fp_registry_link_columns() as $col => $def) {
        if (in_array($col, $have, true)) continue;
        $pdo->exec("ALTER TABLE fp_registry_clients ADD COLUMN `$col` $def");
        $added[] = $col;
    }

    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = 'fp_registry_clients'
           AND index_name = 'fp_idx_regcl_patient'");
    $st->execute();
    if ((int)$st->fetchColumn() === 0) {
        $pdo->exec('ALTER TABLE fp_registry_clients ADD INDEX fp_idx_regcl_patient (patient_id)');
        $added[] = 'index fp_idx_regcl_patient';
    }
    return $added;
}

/** Create the table when it is missing and add any newer columns. Cheap after the first call per request. */
function fp_registry_ensure(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $st = $pdo->prepare(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'fp_registry_clients'");
    $st->execute();
    if ((int)$st->fetchColumn() === 0) {
        foreach (fp_registry_ddl() as $sql) $pdo->exec($sql);
    } else {
        fp_registry_upgrade($pdo);
    }
    $done = true;
}
