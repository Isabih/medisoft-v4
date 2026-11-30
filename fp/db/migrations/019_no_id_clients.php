<?php
/* =============================================================================
   Migration 019 - fp_no_id_clients (FP clients registered WITHOUT an ID)
   -----------------------------------------------------------------------------
   FP Registrations > Register new client first asks "Does the client have an
   ID?". A client with no ID is saved in this table (name, sex, date of birth,
   phone, why no ID, current FP method, address) and managed on the
   "FP List (No ID)" page. patient_id is filled by the first "Start
   consultation", which creates the Medisoft patient (temporary UPID).

   The definition lives in api/_noid_schema.php so the API (which also makes
   sure the table exists) and this migration cannot drift apart.

   Idempotent - creates the table when missing, otherwise only adds what an
   earlier release lacks (the `method` column, the patient_id index). Never
   touches existing rows. verify() lets `migrate.php?action=adopt` record a centre
   that already has the table (the API creates it on first use).
   ============================================================================= */

require_once __DIR__ . '/../../api/_noid_schema.php';

return [
    'name' => 'fp_no_id_clients - FP clients registered without an ID (FP List No ID)',

    'verify' => function (PDO $dbh): bool {
        return fp_noid_missing($dbh) === [];
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!fp_noid_table_exists($dbh)) {
            foreach (fp_noid_ddl() as $sql) $dbh->exec($sql);
            $say('Created fp_no_id_clients.');
            return;
        }
        $added = fp_noid_upgrade($dbh);
        $say($added ? 'Added: ' . implode(', ', $added) . '.' : 'fp_no_id_clients is already current - nothing to do.');
    },
];
