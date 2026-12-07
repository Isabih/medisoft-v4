<?php
/* =============================================================================
   Migration 013 - fp_eligibility_working
   -----------------------------------------------------------------------------
   The WHO MEC matrix is 33 criteria answered Y/N against 11 methods, and it is
   the single most consequential thing in the consultation: it is what decides
   which methods the client may be offered at all.

   Until now those 33 answers lived in a JavaScript object (FP_ELIG_ANSWERS),
   mirrored into the browser's local draft, and reached the database only when
   "Complete Consultation" was pressed - as rows in fp_consultation_eligibility.
   A closed tab, a crashed browser, a nurse moving to another machine, or a
   visit finished the next morning lost all 33, and with them the reasoning
   behind the method that was offered.

   This table is the WORKING copy: answered as the nurse answers, per visit.
   fp_consultation_eligibility stays exactly as it is - the archive, written
   once at completion and joined to a consultation_id. Two tables because they
   answer two different questions: "what is she being assessed as right now"
   and "what was recorded for that consultation".

   Keyed by PATIENT AND VISIT DATE, like fp_lab_requests (migration 012): an
   assessment belongs to a visit. One row per criterion rather than a JSON blob,
   so a half-finished assessment is as queryable as a finished one and matches
   the shape of the archive table.

   Idempotent - creates only when absent.
   ============================================================================= */

return [
    'name' => 'fp_eligibility_working - WHO MEC answers as they are given',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_eligibility_working');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_table_exists($dbh, 'fp_eligibility_working')) {
            $say('fp_eligibility_working already exists - nothing to change.');
            return;
        }

        /* No foreign key to patients: the module keeps a clean separation from
           the host tables (db/selftest.php asserts it). */
        $dbh->exec(
            "CREATE TABLE fp_eligibility_working (
                id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
                patient_id     INT NOT NULL,
                upid           VARCHAR(40) NULL,
                visit_date     DATE NOT NULL,

                /* 'A10', 'B1', 'C1' ... - the row number in the WHO MEC table. */
                criterion_code VARCHAR(10) NOT NULL,
                answer         ENUM('Y','N') NOT NULL,
                /* Did the nurse answer it, or did the clinical form answer it? */
                source         ENUM('auto','manual') NOT NULL DEFAULT 'manual',
                /* Which field answered it, when source = 'auto'. */
                auto_source    VARCHAR(60) NULL,
                /* The nurse changed an auto answer - the most important flag
                   here, because it is a clinician overruling the system. */
                overridden     TINYINT(1) NOT NULL DEFAULT 0,

                updated_by     INT NULL,
                created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                               ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uniq_patient_date_code (patient_id, visit_date, criterion_code),
                KEY idx_date (visit_date)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $say('Created fp_eligibility_working (one row per criterion, per client, per visit).');
    },
];
