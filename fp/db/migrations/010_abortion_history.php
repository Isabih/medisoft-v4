<?php
/* =============================================================================
   Migration 010 - abortion history (the answer, not just the date)
   -----------------------------------------------------------------------------
   "Last abortion" was a bare date input. A date cannot answer the question it
   is asked: an empty box means BOTH "she has never had one" and "nobody asked",
   and those are different facts. A nurse reading the record later cannot tell
   which she is looking at, so the field is worth nothing as evidence.

   had_abortion holds the answer - 'Yes' or 'No' - and last_abortion stays as
   the detail that only exists when the answer is Yes. The form hides the date
   picker until then, and clears it if the answer changes to No, so the two
   columns cannot contradict each other.

   VARCHAR(10) rather than ENUM, for the same reason as prev_utilization
   (migration 009): the yes/no reference list lives in api/reference.php and is
   meant to be editable without a schema change, and an ENUM would silently
   coerce an unlisted value to ''.

   Idempotent - checks the column first.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_010_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Abortion history (had_abortion) on fp_obstetric_history',

    'verify' => function (PDO $dbh): bool {
        if (!fp_mig_table_exists($dbh, 'fp_obstetric_history')) return false;
        return fp_mig_010_has_column($dbh, 'fp_obstetric_history', 'had_abortion');
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!fp_mig_table_exists($dbh, 'fp_obstetric_history')) {
            throw new RuntimeException(
                'fp_obstetric_history does not exist - migration 008 must run first.');
        }
        if (fp_mig_010_has_column($dbh, 'fp_obstetric_history', 'had_abortion')) {
            $say('fp_obstetric_history.had_abortion already exists - leaving it alone.');
            return;
        }

        $dbh->exec("ALTER TABLE fp_obstetric_history
                    ADD COLUMN had_abortion VARCHAR(10) NULL AFTER last_delivery");
        $say('Added had_abortion to fp_obstetric_history.');

        /* A row that already carries a date is evidence of an abortion, so the
           answer for it is known: backfill rather than leaving it blank and
           making the nurse re-answer something the record already proves. */
        $n = $dbh->exec("UPDATE fp_obstetric_history
                            SET had_abortion = 'Yes'
                          WHERE last_abortion IS NOT NULL AND had_abortion IS NULL");
        $say($n ? "Backfilled had_abortion='Yes' for $n row(s) that already hold a date."
                : 'No existing rows held an abortion date - nothing to backfill.');
    },
];
