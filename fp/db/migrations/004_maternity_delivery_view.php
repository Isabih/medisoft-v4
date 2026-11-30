<?php
/* =============================================================================
   Migration 004 - point fp_v_deliveries at the centre's real maternity data
   -----------------------------------------------------------------------------
   Migration 001 creates fp_v_deliveries reading only fp_deliveries, FP's manual
   fallback table. On a fresh centre that table is empty, so the postpartum
   worklist, KPI A and the HMIS PPFP column all report zero - not because no
   mother delivered, but because FP was not looking where the midwives write.
   That is exactly what happened here: 10 real deliveries sat in `maternity`
   while the view returned 0.

   This migration rebuilds the view over whichever delivery sources the centre
   actually has. The SQL is assembled by db/fp-deliveries-view.php, which is
   also what db/maternity-link.php uses, so the install-time definition and the
   re-link definition cannot drift apart.

   A centre with no maternity module and no labour form is a legitimate outcome:
   the view stays manual-only and this migration records itself as applied, so
   it does not re-run every time. Re-run it deliberately with
   db/maternity-link.php?run=yes once that centre starts recording deliveries.
   ============================================================================= */

require_once __DIR__ . '/../fp-deliveries-view.php';

return [
    'name' => 'Link fp_v_deliveries to the maternity / labour records',

    /* Adoption test for a centre that installed before migrations existed:
       already applied if the view reads a maternity source, or if the centre
       has no maternity source to read. */
    'verify' => function (PDO $dbh): bool {
        return fp_deliveries_view_is_linked($dbh)
            || !fp_delivery_sources_present($dbh);
    },

    'up' => function (PDO $dbh, callable $say): void {
        $built = fp_deliveries_view_sql($dbh);

        if ($built['manualOnly']) {
            $say('No maternity source on this database (neither `maternity`.date_time_delivery');
            $say('nor `maternal_records`.delivery_datetime). fp_v_deliveries stays manual-only.');
            $say('Re-link with db/maternity-link.php?run=yes once deliveries are recorded.');
            return;
        }

        foreach ($built['sources'] as $table => $s) {
            $n = (int)$dbh->query(
                "SELECT COUNT(DISTINCT `{$s['id']}`, DATE(`{$s['col']}`))
                 FROM `$table` WHERE `{$s['col']}` " . FP_LIVE_DATE)->fetchColumn();
            $say(sprintf('  source %-17s %4d deliveries  (%s)', $table, $n, $s['label']));
        }

        $dbh->exec($built['sql']);

        $total = (int)$dbh->query("SELECT COUNT(*) FROM fp_v_deliveries")->fetchColumn();
        $say(sprintf('fp_v_deliveries linked to %s (+ manual fallback) - %d row(s).',
            implode(' + ', array_keys($built['sources'])), $total));
    },
];
