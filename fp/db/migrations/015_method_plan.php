<?php
/* =============================================================================
   Migration 015 - the rest of the method decision
   -----------------------------------------------------------------------------
   "Method decision and plan" asks seven things. Two of them were filed the
   moment they were chosen (migration before this one): the chosen method and
   its product, into current_method / current_method_label. The other five
   reached the database ONLY when "Complete Consultation" was pressed:

     Method offered          fp_consultations.method_offered
     Method initiation date  fp_consultations.method_init_date
     First appointment date  fp_consultations.first_appt_date
     The period the method will last   form_data only - no column anywhere
     Justification for a caution-flagged method   fp_consultations.caution_note

   The last one is the one that matters most. It is REQUIRED whenever a method
   the WHO MEC matrix flags with caution is chosen, and it is the clinician's
   reason for going ahead anyway - "cause of hypertension". It is the single
   sentence an auditor, or the next nurse, would look for to understand why this
   client is on this method. It survived only if the consultation was completed.

   These columns hold THE CURRENT PLAN, exactly like current_method beside them.
   fp_consultations remains the per-visit archive; nothing here replaces it.

   first_appt_date needs no column: fp_enrollments.next_visit already is the
   client's next appointment, and it drives the worklist, the Overdue status and
   the appointment book. It was simply never written from this form.

   Idempotent - checks each column first.
   ============================================================================= */

/** True when a column already exists on a table. */
function fp_mig_015_has_column(PDO $dbh, string $table, string $column): bool {
    try {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $column]);
        return (int)$st->fetchColumn() > 0;
    } catch (Throwable $e) { return false; }
}

return [
    'name' => 'Method offered, initiation date, period and caution note on fp_enrollments',

    'verify' => function (PDO $dbh): bool {
        foreach (['method_offered', 'method_offered_label', 'method_init_date',
                  'method_period', 'caution_note', 'eligible_methods'] as $c) {
            if (!fp_mig_015_has_column($dbh, 'fp_enrollments', $c)) return false;
        }
        return true;
    },

    'up' => function (PDO $dbh, callable $say): void {
        $adds = [
            /* Key + label, the same pair as current_method / current_method_label:
               the key is what a report groups by, the label is what a human
               reads, and "Injectables / Depo-Provera" cannot be recovered from
               the key alone. */
            'method_offered'       => "ADD COLUMN method_offered       VARCHAR(20)  NULL AFTER current_method_label",
            'method_offered_label' => "ADD COLUMN method_offered_label VARCHAR(80)  NULL AFTER method_offered",
            /* A DATE, so "how long has she been on this method" is arithmetic. */
            'method_init_date'     => "ADD COLUMN method_init_date     DATE         NULL AFTER method_offered_label",
            /* Free text - "3 months", "5 years", "12 years" - because the answer
               depends on the product and the reference list is editable. */
            'method_period'        => "ADD COLUMN method_period        VARCHAR(40)  NULL AFTER method_init_date",
            /* Why a caution-flagged method was chosen anyway. */
            'caution_note'         => "ADD COLUMN caution_note         VARCHAR(255) NULL AFTER method_period",
            /* The matrix verdict as the nurse left it - the textarea says she
               may adjust it, so her edit is an answer, not a derived value. */
            'eligible_methods'     => "ADD COLUMN eligible_methods     VARCHAR(500) NULL AFTER caution_note",
        ];

        $todo = [];
        foreach ($adds as $col => $clause) {
            if (fp_mig_015_has_column($dbh, 'fp_enrollments', $col)) {
                $say("fp_enrollments.$col already exists - leaving it alone.");
                continue;
            }
            $todo[] = $clause;
        }

        if (!$todo) { $say('All columns are already present - nothing to change.'); return; }

        /* One ALTER: MySQL rebuilds the table per statement. */
        $dbh->exec('ALTER TABLE fp_enrollments ' . implode(', ', $todo));
        $say('Added ' . count($todo) . ' column(s) to fp_enrollments.');
    },
];
