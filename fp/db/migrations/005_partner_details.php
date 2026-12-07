<?php
/* =============================================================================
   Migration 005 - partner details on the enrollment
   -----------------------------------------------------------------------------
   The consultation's "Household and partner context" section asks for the
   partner's name, date of birth and phone number, and marks all three
   REQUIRED - the nurse cannot complete a consultation without them when the
   client is accompanied.

   They were saved nowhere at all.

   Two separate faults met in the middle:

     - the three inputs in index.html carried no `id`, and
       FP_API.collectConsultationPayload() collects `#page-consultation
       input[id]` - so they were dropped from the payload before it left the
       browser, not even reaching fp_consultations.form_data; and
     - fp_enrollments had no column that could hold them, so there was nowhere
       for a fix to put them either.

   This migration supplies the missing columns. The partner is a STANDING fact
   about the household - the same man at the next visit - so the enrollment is
   where he belongs, beside marital_status, rather than being re-typed into
   every consultation.

   Nullable throughout: most clients attend alone, and a column that forced a
   partner on them would be worse than the bug.

   Idempotent - it checks for each column first, so running it on a database
   that already has them changes nothing and reports so.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_005_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Partner name / date of birth / phone on fp_enrollments',

    'verify' => function (PDO $dbh): bool {
        foreach (['partner_name', 'partner_dob', 'partner_phone'] as $c) {
            if (!fp_mig_005_has_column($dbh, 'fp_enrollments', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        /* Widths follow the columns already on this table: names are
           varchar(60) like `profession`, and a phone number is short. The DOB
           is a DATE, not a string, so an age can be derived from it later
           without parsing. */
        $adds = [
            'partner_name'  => "ADD COLUMN partner_name  VARCHAR(80)  NULL AFTER marital_status",
            'partner_dob'   => "ADD COLUMN partner_dob   DATE         NULL AFTER partner_name",
            'partner_phone' => "ADD COLUMN partner_phone VARCHAR(30)  NULL AFTER partner_dob",
        ];

        $todo = [];
        foreach ($adds as $col => $clause) {
            if (fp_mig_005_has_column($dbh, 'fp_enrollments', $col)) {
                $say("fp_enrollments.$col already exists - leaving it alone.");
                continue;
            }
            $todo[] = $clause;
        }

        if (!$todo) { $say('All three partner columns are already present - nothing to change.'); return; }

        /* One ALTER for all of them: MySQL rebuilds the table per statement, so
           three separate ALTERs would rebuild it three times. */
        $dbh->exec('ALTER TABLE fp_enrollments ' . implode(', ', $todo));
        $say('Added ' . count($todo) . ' partner column(s) to fp_enrollments.');
    },
];
