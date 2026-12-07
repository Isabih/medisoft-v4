<?php
/* =============================================================================
   Migration 007 - consultation type and pathway on the enrollment
   -----------------------------------------------------------------------------
   "Consultation type" and "Is patient coming for Vasectomy or Tubal ligation?"
   are the two answers that open the rest of the form: the pathway decides which
   clinical sections exist, and the type frames the whole visit. Both are
   required.

   Both reached the database only when "Complete Consultation" was pressed, and
   the pathway not even then in a form the nurse could see - `vasec-tubal` is a
   hidden input. A visit abandoned halfway kept neither, and nothing on screen
   ever showed what had been recorded.

   These columns hold THE ANSWER AT THE MOST RECENT VISIT, exactly like
   accompanied_by (migration 006). They are a working record and a display
   source, not the archive: the per-visit answer is written to
   fp_consultations.consult_type / .pathway when the consultation is completed,
   and that is what the register and the HMIS report read.

   pathway is an ENUM of the two values api/consultations.php already writes.
   consult_type is a VARCHAR because its list lives in api/reference.php and is
   meant to be edited without a schema change.

   Idempotent - checks each column first.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_007_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Consultation type and pathway on fp_enrollments',

    'verify' => function (PDO $dbh): bool {
        foreach (['consult_type', 'pathway'] as $c) {
            if (!fp_mig_007_has_column($dbh, 'fp_enrollments', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        $adds = [
            'consult_type' => "ADD COLUMN consult_type VARCHAR(40) NULL AFTER accompanied_by",
            /* NULL is "not chosen yet" and must stay distinguishable from
               'reversible', which is a real clinical decision. */
            'pathway'      => "ADD COLUMN pathway ENUM('reversible','permanent') NULL AFTER consult_type",
        ];

        $todo = [];
        foreach ($adds as $col => $clause) {
            if (fp_mig_007_has_column($dbh, 'fp_enrollments', $col)) {
                $say("fp_enrollments.$col already exists - leaving it alone.");
                continue;
            }
            $todo[] = $clause;
        }

        if (!$todo) { $say('Both columns are already present - nothing to change.'); return; }

        /* One ALTER: MySQL rebuilds the table per statement. */
        $dbh->exec('ALTER TABLE fp_enrollments ' . implode(', ', $todo));
        $say('Added ' . count($todo) . ' column(s) to fp_enrollments.');
    },
];
