<?php
/* =============================================================================
   Migration 014 - the follow-up visit, in full
   -----------------------------------------------------------------------------
   "Add follow-up visit" asks twenty-one questions. fp_followups had columns for
   twelve of them, and db/check-followups.php found the table EMPTY - not one
   follow-up visit had ever been written, on an install that has been in use.

   Two reasons, both fixed here and in api/followup-visit.php:

   1. Nine fields had nowhere to go - consultation type, practitioner code
      (which the form marks REQUIRED), chief complaints, liver / breasts / legs,
      conclusion, previous method, and how long the method will last. The
      clinical conclusion of a follow-up visit had no column.

   2. What did have columns arrived only when "Complete Consultation" was
      pressed, and arrived by RE-PARSING the summary text the modal had written
      into a table cell: weight scraped back out of "62 kg", blood pressure out
      of "120/80", and the whole gynaecological exam flattened into one string
      like "Vulva: Normal - Cervical: Normal". A follow-up visit recorded in a
      consultation that was never completed was lost entirely.

   The gynaecological answers also get their own columns. "Vulva: Normal -
   Cervical: Abnormal" in a single VARCHAR cannot answer "how many abnormal
   cervical findings this quarter", which is the only reason to record it.
   gyn_exam stays as the human summary, so nothing that reads it breaks.

   upid / created_by / created_at / updated_at: every other fp_ table carries
   them, and a clinical record with no author is not a record.

   Idempotent - checks each column first.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_014_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Follow-up visit: the nine missing fields, structured gyn exam, attribution',

    'verify' => function (PDO $dbh): bool {
        if (!fp_mig_table_exists($dbh, 'fp_followups')) return false;
        foreach (['visit_type', 'practitioner_code', 'complaints',
                  'exam_liver', 'exam_breasts', 'exam_legs',
                  'gyn_vulva', 'gyn_cervical', 'gyn_uterus', 'gyn_others',
                  'conclusion', 'previous_method', 'method_period',
                  'upid', 'created_by', 'created_at', 'updated_at'] as $c) {
            if (!fp_mig_014_has_column($dbh, 'fp_followups', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        if (!fp_mig_table_exists($dbh, 'fp_followups')) {
            throw new RuntimeException('fp_followups does not exist - run the module installer first.');
        }

        $adds = [
            /* Visit information */
            'visit_type'        => "ADD COLUMN visit_type        VARCHAR(40)  NULL AFTER visit_date",
            'practitioner_code' => "ADD COLUMN practitioner_code VARCHAR(60)  NULL AFTER practitioner",
            'complaints'        => "ADD COLUMN complaints        TEXT         NULL AFTER practitioner_code",

            /* General exam - the three the table never had */
            'exam_liver'        => "ADD COLUMN exam_liver        VARCHAR(20)  NULL AFTER bp_dia",
            'exam_breasts'      => "ADD COLUMN exam_breasts      VARCHAR(20)  NULL AFTER exam_liver",
            'exam_legs'         => "ADD COLUMN exam_legs         VARCHAR(20)  NULL AFTER exam_breasts",

            /* Gynaecological exam, one answer per column. gyn_exam stays as the
               human-readable summary the register and the printed form show. */
            'gyn_vulva'         => "ADD COLUMN gyn_vulva         VARCHAR(20)  NULL AFTER gyn_exam",
            'gyn_cervical'      => "ADD COLUMN gyn_cervical      VARCHAR(20)  NULL AFTER gyn_vulva",
            'gyn_uterus'        => "ADD COLUMN gyn_uterus        VARCHAR(20)  NULL AFTER gyn_cervical",
            'gyn_others'        => "ADD COLUMN gyn_others        VARCHAR(160) NULL AFTER gyn_uterus",

            /* Conclusion */
            'conclusion'        => "ADD COLUMN conclusion        VARCHAR(60)  NULL AFTER observations",
            'previous_method'   => "ADD COLUMN previous_method   VARCHAR(80)  NULL AFTER conclusion",
            'method_period'     => "ADD COLUMN method_period     VARCHAR(40)  NULL AFTER method_provided",

            /* Identity and attribution */
            'upid'              => "ADD COLUMN upid              VARCHAR(40)  NULL AFTER patient_id",
            'created_by'        => "ADD COLUMN created_by        INT          NULL",
            'created_at'        => "ADD COLUMN created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP",
            'updated_at'        => "ADD COLUMN updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP",
        ];

        $todo = [];
        foreach ($adds as $col => $clause) {
            if (fp_mig_014_has_column($dbh, 'fp_followups', $col)) {
                $say("fp_followups.$col already exists - leaving it alone.");
                continue;
            }
            $todo[] = $clause;
        }

        if (!$todo) { $say('All columns are already present - nothing to change.'); return; }

        /* One ALTER: MySQL rebuilds the table per statement. */
        $dbh->exec('ALTER TABLE fp_followups ' . implode(', ', $todo));
        $say('Added ' . count($todo) . ' column(s) to fp_followups.');

        /* consultation_id must be optional: a follow-up visit is now saved the
           moment it is recorded, and only linked to a consultation when that
           consultation is completed. */
        try {
            $dbh->exec("ALTER TABLE fp_followups MODIFY consultation_id INT UNSIGNED NULL");
            $say('consultation_id is nullable - a follow-up is saved before the consultation is completed.');
        } catch (Throwable $e) {
            $say('Could not relax consultation_id (' . $e->getMessage() . ') - it may already be nullable.');
        }
    },
];
