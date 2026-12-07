<?php
/* =============================================================================
   Migration 002 - billing bridge
   -----------------------------------------------------------------------------
   fp_method_acts (method -> medical act rules) and fp_billed_acts (what FP put
   on the host invoice). Runs 002_billing_bridge.sql.

   Site-dependent by design: the seed rules resolve act ids by act NAME against
   the centre's OWN `acts` table, and insert nothing where the name is absent.
   That is correct - a centre whose tarification does not carry
   "Insertion of subdermal contraceptive implant" has nothing to bill it to -
   but it means the rule count varies per centre. db/migrate.php prints the
   unmatched act names after this migration so the gap is visible on the day
   of install rather than the first time a nurse inserts an implant.

   FROZEN once applied - see 001.
   ============================================================================= */

return [
    'name' => 'Billing bridge (method -> act rules, billed-act log)',
    'sql'  => __DIR__ . '/002_billing_bridge.sql',

    'verify' => function (PDO $dbh): bool {
        return fp_mig_all_exist($dbh, ['fp_method_acts', 'fp_billed_acts']);
    },

    /* Runs after the SQL. Reports, never fails: a missing act is a
       configuration gap for the centre to fill, not a broken migration. */
    'after' => function (PDO $dbh, callable $say): void {
        $seedActs = [
            'Insertion of subdermal contraceptive implant',
            'Removal of subdermal contraceptive implant',
            'Insertion of intrauterine contraceptive device',
            'Removal of intrauterine contraceptive device',
            'Individual counseling/therapy session',
            'Pregnancy test',
        ];
        $rules = (int)$dbh->query("SELECT COUNT(*) FROM fp_method_acts")->fetchColumn();
        $say(sprintf('%d billing rule(s) seeded from this centre\'s tarification.', $rules));

        $st = $dbh->prepare("SELECT COUNT(*) FROM acts WHERE act = ?");
        $gaps = [];
        foreach ($seedActs as $a) {
            $st->execute([$a]);
            if (!(int)$st->fetchColumn()) $gaps[] = $a;
        }
        if ($gaps) {
            $say('TARIFICATION GAP - this centre has no act named:');
            foreach ($gaps as $g) $say('    - ' . $g);
            $say('  Add them in Tarification > ACTS MEDICAL, then re-run this migration');
            $say('  (it is idempotent) or add rows to fp_method_acts by hand.');
        } else {
            $say('All seed acts found in this centre\'s tarification.');
        }
    },
];
