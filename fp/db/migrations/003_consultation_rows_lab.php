<?php
/* =============================================================================
   Migration 003 - allow 'lab' rows on a consultation
   -----------------------------------------------------------------------------
   fp_consultation_rows.row_type originally ended at 'exam_result'. When the lab
   bridge landed, api/consultations.php began writing rows of type 'lab' - and
   on a database still carrying the old ENUM that INSERT fails and rolls back
   the WHOLE consultation save. A nurse who requested a lab test lost the entire
   visit, with no clue why.

   Centres installed from migration 001 already have the widened ENUM (the
   snapshot was taken after the fix), so this migration is written to check
   first and do nothing when the value is already allowed. Both paths end in
   the same state.
   ============================================================================= */

return [
    'name' => "Allow row_type 'lab' on fp_consultation_rows",

    'verify' => function (PDO $dbh): bool {
        return fp_mig_enum_has($dbh, 'fp_consultation_rows', 'row_type', 'lab');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (fp_mig_enum_has($dbh, 'fp_consultation_rows', 'row_type', 'lab')) {
            $say("row_type already allows 'lab' - nothing to change.");
            return;
        }
        $dbh->exec(
            "ALTER TABLE fp_consultation_rows
             MODIFY COLUMN row_type
             ENUM('diagnosis','drug','consumable','exam_result','lab') NOT NULL");
        $say("row_type widened to include 'lab'.");
    },
];
