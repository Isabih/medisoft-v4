<?php
/* =============================================================================
   Migration 009 - previous family planning use
   -----------------------------------------------------------------------------
   "Previous family planning use" asks whether the client has used
   contraception before and, when she has, which method, for whom, for how long,
   when she stopped and why. The first answer is required.

   Like the obstetric block before migration 008, all six reached the database
   only when "Complete Consultation" was pressed.

   They join fp_obstetric_history rather than getting a table of their own: it
   is the same subject (the client's reproductive history), the same shape (one
   row per client, the latest known state), and the same lifetime. A second
   one-row-per-client table beside it would have to be joined every time and
   kept in step for no gain.

   All nullable: most of these are only meaningful when prev_utilization is
   'Yes', and the form hides them otherwise.

   Idempotent - checks each column first.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_009_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Previous family planning use on fp_obstetric_history',

    'verify' => function (PDO $dbh): bool {
        if (!fp_mig_table_exists($dbh, 'fp_obstetric_history')) return false;
        foreach (['prev_utilization', 'prev_method', 'prev_used_by',
                  'prev_duration', 'prev_stopped', 'prev_reason'] as $c) {
            if (!fp_mig_009_has_column($dbh, 'fp_obstetric_history', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!fp_mig_table_exists($dbh, 'fp_obstetric_history')) {
            throw new RuntimeException(
                'fp_obstetric_history does not exist - migration 008 must run first.');
        }

        $adds = [
            /* Yes / No / Unknown, from FP_REF.yesNoUnk - VARCHAR rather than
               ENUM because that reference list is editable without a schema
               change, and an ENUM would silently coerce a new value to ''. */
            'prev_utilization' => "ADD COLUMN prev_utilization VARCHAR(10)  NULL AFTER sexual_partners",
            'prev_method'      => "ADD COLUMN prev_method      VARCHAR(60)  NULL AFTER prev_utilization",
            'prev_used_by'     => "ADD COLUMN prev_used_by     VARCHAR(20)  NULL AFTER prev_method",
            'prev_duration'    => "ADD COLUMN prev_duration    VARCHAR(40)  NULL AFTER prev_used_by",
            /* A DATE, so "how long since she stopped" is arithmetic, not parsing. */
            'prev_stopped'     => "ADD COLUMN prev_stopped     DATE         NULL AFTER prev_duration",
            'prev_reason'      => "ADD COLUMN prev_reason      VARCHAR(120) NULL AFTER prev_stopped",
        ];

        $todo = [];
        foreach ($adds as $col => $clause) {
            if (fp_mig_009_has_column($dbh, 'fp_obstetric_history', $col)) {
                $say("fp_obstetric_history.$col already exists - leaving it alone.");
                continue;
            }
            $todo[] = $clause;
        }

        if (!$todo) { $say('All six columns are already present - nothing to change.'); return; }

        $dbh->exec('ALTER TABLE fp_obstetric_history ' . implode(', ', $todo));
        $say('Added ' . count($todo) . ' previous-FP-use column(s) to fp_obstetric_history.');
    },
];
