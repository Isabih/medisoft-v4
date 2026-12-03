<?php
/* =============================================================================
   Migration 020 - user category on completed FP consultations
   -----------------------------------------------------------------------------
   The consultation captures whether the client is a new user, new accepter,
   or active user. HMIS uses this classification instead of inferring every
   count from consultation order.

   Idempotent - adds the nullable column only when it is missing. Existing
   consultations remain NULL and continue through the legacy inference path.
   ============================================================================= */

function fp_mig_020_has_user_category(PDO $dbh): bool
{
    $st = $dbh->prepare(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'fp_consultations'
           AND column_name = 'user_category'");
    $st->execute();
    return (int)$st->fetchColumn() > 0;
}

return [
    'name' => 'fp_consultations.user_category for HMIS classification',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_table_exists($dbh, 'fp_consultations')
            && fp_mig_020_has_user_category($dbh);
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_020_has_user_category($dbh)) {
            $say('fp_consultations.user_category already exists - leaving it alone.');
            return;
        }
        $dbh->exec(
            "ALTER TABLE fp_consultations
             ADD COLUMN user_category VARCHAR(20) NULL AFTER caution_note");
        $say('Added fp_consultations.user_category.');
    },
];
