<?php
/* =============================================================================
   Migration 006 - "Accompanied by partner" on the enrollment
   -----------------------------------------------------------------------------
   The Yes/No answer beside Marital status was required and, like the partner
   details before migration 005, went nowhere: `accompanied-by` is a hidden
   input, and hidden inputs reached no column of their own.

   Worse for the nurse than the partner fields were, because of what the form
   does with the answer: choosing **No** hides the whole Partner details
   section, and with it the panel that shows what is on file. So a "No" was
   invisible everywhere - indistinguishable on screen from never having been
   asked. This column is what lets the answer be displayed either way.

   It lives beside partner_name / partner_dob / partner_phone because it is the
   same fact viewed from one side: who the client's partner is, and whether he
   came. It records the answer AT THE MOST RECENT VISIT and is overwritten by
   the next one; the per-visit answer is kept, as it always was, in the
   completed consultation's form_data.

   ENUM rather than a free string: the form offers exactly two answers, and a
   column that could hold "yes", "Y" or "oui" would make every later query
   guess.

   Idempotent - checks first, so re-running changes nothing.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_006_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Accompanied-by-partner answer on fp_enrollments',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_006_has_column($dbh, 'fp_enrollments', 'accompanied_by');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_006_has_column($dbh, 'fp_enrollments', 'accompanied_by')) {
            $say('fp_enrollments.accompanied_by already exists - nothing to change.');
            return;
        }
        /* NULL is a third, real state: "not answered yet". It must stay
           distinguishable from "No", which is the entire point of the
           migration. */
        $dbh->exec(
            "ALTER TABLE fp_enrollments
             ADD COLUMN accompanied_by ENUM('Yes','No') NULL AFTER partner_phone");
        $say('Added fp_enrollments.accompanied_by.');
    },
];
