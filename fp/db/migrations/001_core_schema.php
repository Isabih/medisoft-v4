<?php
/* =============================================================================
   Migration 001 - core FP schema
   -----------------------------------------------------------------------------
   The 13 core fp_ tables, the 3 fp_v_ views and the reference seeds
   (fp_methods, fp_stock_items). Runs 001_core_schema.sql.

   FROZEN. Once this has been applied at any health centre it must never be
   edited - a centre that already ran it would never see the change, and the
   checksum guard would flag every other centre as tampered. Schema changes
   go in a new numbered migration.
   ============================================================================= */

return [
    'name' => 'Core FP schema (tables, views, reference seeds)',
    'sql'  => __DIR__ . '/001_core_schema.sql',

    /* Already-applied test, used when adopting a centre that installed FP
       before migrations existed. */
    'verify' => function (PDO $dbh): bool {
        return fp_mig_all_exist($dbh, [
            'fp_methods', 'fp_enrollments', 'fp_consultations',
            'fp_consultation_eligibility', 'fp_consultation_rows',
            'fp_appointments', 'fp_deliveries', 'fp_followups',
            'fp_followup_actions', 'fp_chw_assignments', 'fp_sms_queue',
            'fp_stock_items', 'fp_stock_movements',
            'fp_v_deliveries', 'fp_v_pp_uptake_monthly', 'fp_v_missed_monthly',
        ]);
    },
];
