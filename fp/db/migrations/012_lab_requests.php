<?php
/* =============================================================================
   Migration 012 - fp_lab_requests
   -----------------------------------------------------------------------------
   "Priority", "Sample type" and "Notes for lab" sat under the Requested
   investigations section with nowhere to go and nobody to tell.

   A lab request in Medisoft IS an invoice line: orders.type = 'laboratoire',
   item = acts.act_id, and the laboratory's pending list is a query over that
   table. db/check-lab-request.php reads the real schema, and orders has NO
   free-text column, no priority and no sample type - so these three answers
   could not be attached to the request even in principle. They were not
   "saved late", they were addressed to nobody.

   They are also NOT a standing fact about the client. "Routine, urine" is true
   of one request on one day; carrying it forward as her latest known state
   would be an invention. So this table is keyed by PATIENT AND VISIT DATE, one
   row per request, unlike fp_obstetric_history and fp_clinical_screening which
   hold one row per client.

   What this does and does not fix
   -------------------------------
   It makes the three answers part of the FP record: stored, shown back, and
   carried with the visit. It does NOT put them in front of the laboratory -
   that would mean changing the host's orders table and its lab screens, which
   this module deliberately does not touch (db/selftest.php asserts the
   separation). The section helper on the form now says so plainly rather than
   letting a nurse believe a note reaches the bench.

   Idempotent - creates only when absent.
   ============================================================================= */

return [
    'name' => 'fp_lab_requests - priority, sample type and notes per visit',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_lab_requests');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_table_exists($dbh, 'fp_lab_requests')) {
            $say('fp_lab_requests already exists - nothing to change.');
            return;
        }

        /* No foreign key to patients or to orders: the module keeps a clean
           separation from the host tables (db/selftest.php asserts it), so the
           link is by patient_id and enforced in the API. */
        $dbh->exec(
            "CREATE TABLE fp_lab_requests (
                id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
                patient_id   INT NOT NULL,
                upid         VARCHAR(40) NULL,
                /* The consultation date - these answers belong to ONE request,
                   not to the client. */
                visit_date   DATE NOT NULL,

                priority     VARCHAR(20)  NULL,
                sample_type  VARCHAR(20)  NULL,
                notes        VARCHAR(255) NULL,

                updated_by   INT NULL,
                created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                             ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                /* One row per client per visit - the save is an upsert on this. */
                UNIQUE KEY uniq_patient_date (patient_id, visit_date),
                KEY idx_date (visit_date)
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $say('Created fp_lab_requests (one row per client per visit date).');
    },
];
