<?php
/* =============================================================================
   fp/api/_registry_schema.php - schema of the FP-registered clients table
   -----------------------------------------------------------------------------
   Side-effect free on purpose (no session, no headers, no output): it is
   required both by api/registry.php (which makes sure the table exists, so the
   feature works the first time it is opened) and by db/migrations/017_*.php
   (the migration runner), so the table is defined in exactly ONE place.

   What the table is: clients who were REGISTERED FROM INSIDE the FP module
   (FP List > New Client > "Register new patient"), mirroring how the NCD module
   keeps its own ncd_patients. They are NOT rows of the Medisoft `patients`
   register - the host is never written. Each one carries the identity the NCD
   registration form captures: ID document (National ID / passport / other),
   UPID, names, sex, date of birth, phone, nationality, residence and the full
   district > sector > cell > village address.
   ============================================================================= */

/** @return string[] statements, each safe to run repeatedly */
function fp_registry_ddl(): array
{
    return [
        "CREATE TABLE IF NOT EXISTS fp_registry_clients (
           id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
           client_code          VARCHAR(20)  NOT NULL,
           full_name            VARCHAR(200) NOT NULL,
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
           created_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
           updated_at           TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
           UNIQUE KEY fp_uq_regcl_code (client_code),
           UNIQUE KEY fp_uq_regcl_nid  (national_id),
           INDEX fp_idx_regcl_upid     (upid),
           INDEX fp_idx_regcl_passport (passport_no),
           INDEX fp_idx_regcl_other    (other_id),
           INDEX fp_idx_regcl_name     (full_name),
           INDEX fp_idx_regcl_enrolled (enrolled_date)
         ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
}

/** Create the table when it is missing. Cheap after the first call per request. */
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
    }
    $done = true;
}
