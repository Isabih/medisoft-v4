<?php
/* =============================================================================
   Migration 016 - record a REMOVED invoice line in fp_billed_acts
   -----------------------------------------------------------------------------
   fp_billed_acts is the audit log that answers "why was she charged that". It
   already records how a line came to exist - created, updated, or restored
   after a previous delete - but there was no way to write down that a line was
   TAKEN OFF the invoice, because the Orders & billing panel had no way to take
   one off. It does now, so the log needs the fourth word.

   Without this the delete would either write a wrong outcome or fail on the
   enum, and the one question the log exists to answer - "who removed this line
   and when" - would have no answer at all.

   'deleted' rather than 'removed' or 'voided': the host's own vocabulary is
   orders.deleted / deleted_at, and the log should read in the same words as
   the table it describes.

   Idempotent - checks the enum first.
   ============================================================================= */

return [
    'name' => "fp_billed_acts.outcome accepts 'deleted'",

    'verify' => function (PDO $dbh): bool {
        return fp_mig_enum_has($dbh, 'fp_billed_acts', 'outcome', 'deleted');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_enum_has($dbh, 'fp_billed_acts', 'outcome', 'deleted')) {
            $say("outcome already accepts 'deleted' - nothing to do.");
            return;
        }
        $dbh->exec(
            "ALTER TABLE fp_billed_acts
             MODIFY COLUMN outcome ENUM('created','updated','restored','deleted')
             NOT NULL DEFAULT 'created'");
        $say("outcome now accepts: created, updated, restored, deleted.");
    },
];
