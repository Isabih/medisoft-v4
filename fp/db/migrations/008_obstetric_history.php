<?php
/* =============================================================================
   Migration 008 - fp_obstetric_history
   -----------------------------------------------------------------------------
   The "Reproductive / obstetric context" block holds seventeen fields, two of
   them required (gravidity, parity) and a third (children died) as well. All
   seventeen carry ids, so they DO ride in the payload and land in
   fp_consultations.form_data - but only when "Complete Consultation" is
   pressed. Until then they live in the browser's local draft and nowhere else,
   and a visit interrupted before the end loses the lot.

   They are also the block that feeds the eligibility matrix, so re-typing them
   at the next visit is not a minor annoyance: it is re-deriving a clinical
   verdict from memory.

   A TABLE, not more columns on fp_enrollments
   -------------------------------------------
   fp_enrollments is about the client's FP registration - method, status,
   dates. Seventeen obstetric fields would swamp it, and obstetric history is
   its own subject with its own lifetime: it changes slowly, independently of
   any enrolment, and it is meaningful for a woman who never enrols at all.
   One row per patient, holding the latest known state; the per-visit snapshot
   stays in the completed consultation's form_data, which is the archive.

   Counts are TINYINT UNSIGNED (0-255): a gravidity beyond that is a typo, and
   the API clamps to a plausible range before writing anyway. Dates are DATE
   so an interval can be computed without parsing. Everything is NULLABLE -
   a nurse may know parity and not the LMP, and a half-filled history is worth
   keeping.

   Idempotent - creates only when absent.
   ============================================================================= */

return [
    'name' => 'fp_obstetric_history - reproductive / obstetric context per client',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_obstetric_history');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_table_exists($dbh, 'fp_obstetric_history')) {
            $say('fp_obstetric_history already exists - nothing to change.');
            return;
        }

        /* No foreign key to patients: the module keeps a clean separation from
           the host tables (db/selftest.php asserts it), so the link is by
           patient_id and enforced in the API, exactly as fp_enrollments does. */
        $dbh->exec(
            "CREATE TABLE fp_obstetric_history (
                id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
                patient_id        INT NOT NULL,
                upid              VARCHAR(40) NULL,

                gravidity         TINYINT UNSIGNED NULL,
                parity            TINYINT UNSIGNED NULL,
                children_alive    TINYINT UNSIGNED NULL,
                children_died     TINYINT UNSIGNED NULL,
                desired_children  TINYINT UNSIGNED NULL,
                complications     VARCHAR(40) NULL,

                pregnancy_status  VARCHAR(20) NULL,
                breastfeeding     VARCHAR(10) NULL,
                last_delivery     DATE NULL,
                last_abortion     DATE NULL,
                lmp               DATE NULL,
                cycle_regularity  VARCHAR(20) NULL,

                birth_spacing     VARCHAR(20) NULL,
                birth_limitation  VARCHAR(30) NULL,
                desired_method    VARCHAR(60) NULL,
                sexual_activity   VARCHAR(20) NULL,
                sexual_partners   TINYINT UNSIGNED NULL,

                updated_by        INT NULL,
                created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                                  ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                /* One row per client - the save is an upsert on this key. */
                UNIQUE KEY uniq_patient (patient_id)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $say('Created fp_obstetric_history (one row per client).');
    },
];
