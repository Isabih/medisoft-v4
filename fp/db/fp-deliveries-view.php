<?php
/* =============================================================================
   fp/db/fp-deliveries-view.php - the ONE definition of fp_v_deliveries.
   -----------------------------------------------------------------------------
   The FP module reads deliveries only through this view (postpartum worklist
   tab, KPI A "Postpartum contraception uptake", fp_v_pp_uptake_monthly, and the
   HMIS PPFP column). Two places build it - migration 004 at install time and
   db/maternity-link.php for re-linking or rollback afterwards - so the SQL
   lives here and neither can drift from the other.

   Why it is built in PHP rather than shipped as static SQL: Medisoft records a
   delivery in different places at different centres.

     1. `maternity`.date_time_delivery        - the maternity module's Delivery
                                                tab (labour-guide/delivery.php)
     2. `maternal_records`.delivery_datetime  - the standalone labour form
     3. `fp_deliveries`                       - FP's own manual fallback, for
                                                home births / CHW reports that
                                                reach neither form

   A centre may have one, two or none of the first two. The view is assembled
   from whichever exist, so the same migration produces a correct view whether
   the centre uses the maternity module, the labour form, or neither.

   Duplicate handling: both delivery forms save one row per visit and often
   write twice, and a mother can appear in both sources. Rows collapse to ONE
   per patient + delivery date, keeping whichever source knows her discharge
   date (the HMIS "PPFP before discharge" indicator needs it).

   fp_status: she counts as "started FP" when a COMPLETED FP consultation with
   a chosen method exists ON OR AFTER her delivery date - a method chosen
   before the delivery is not postpartum uptake. The value is her current
   method key, or 'started' when the enrollment has none yet.
   ============================================================================= */

/* Zero dates are stored as '0000-00-00 00:00:00' on these hosts and MySQL 8 in
   strict mode refuses to even READ one, so every filter is a range test rather
   than IS NOT NULL. */
const FP_LIVE_DATE = "> '1970-01-01'";

/** Delivery sources, in the order they are trusted. */
const FP_DELIVERY_SOURCES = [
    'maternity'        => ['col' => 'date_time_delivery', 'id' => 'patient_id',
                           'discharge' => 'discharge_date',
                           'label' => 'maternity module Delivery tab'],
    'maternal_records' => ['col' => 'delivery_datetime',  'id' => 'client_id',
                           'discharge' => 'discharge_date_mother',
                           'label' => 'standalone labour form'],
];

if (!function_exists('fp_has_column')) {
    function fp_has_column(PDO $dbh, string $table, string $col): bool {
        $st = $dbh->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
        $st->execute([$table, $col]);
        return (int)$st->fetchColumn() > 0;
    }
}

/** Which delivery sources does THIS centre actually have? */
function fp_delivery_sources_present(PDO $dbh): array {
    $found = [];
    foreach (FP_DELIVERY_SOURCES as $table => $s) {
        if (fp_has_column($dbh, $table, $s['col'])) $found[$table] = $s;
    }
    return $found;
}

/**
 * The view definition for this centre.
 *
 * @return array{sql:?string, sources:array, manualOnly:bool}
 *         sql is null when the centre has no maternity source at all - the
 *         caller should then leave the manual-only definition in place.
 */
function fp_deliveries_view_sql(PDO $dbh): array {
    $available = fp_delivery_sources_present($dbh);
    if (!$available) {
        return ['sql' => null, 'sources' => [], 'manualOnly' => true];
    }

    /* Host tables and fp_ tables use different collations - normalise every
       string column of every UNION arm to utf8mb4_unicode_ci or the UNION
       fails with "Illegal mix of collations". */
    $U = fn(string $expr) => "CONVERT($expr USING utf8mb4) COLLATE utf8mb4_unicode_ci";

    $AGE_EXPR  = "CASE WHEN p.age REGEXP '^[0-9]+$' THEN CAST(p.age AS UNSIGNED)
                       WHEN p.age REGEXP '^[0-9]{4}-' THEN TIMESTAMPDIFF(YEAR, p.age, CURDATE())
                       ELSE NULL END";
    $NAME_EXPR = $U("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(p.given_name,''),' ',COALESCE(p.family_name,''))),''), p.beneficiary, CONCAT('Patient #', p.patient_id))");
    $FP_STATUS_EXPR = $U(
        "CASE WHEN EXISTS (SELECT 1 FROM fp_consultations fc
                           WHERE fc.patient_id = d.patient_id
                             AND fc.status = 'completed'
                             AND fc.chosen_method IS NOT NULL
                             AND fc.consult_date >= d.delivery_date)
              THEN COALESCE((SELECT e.current_method FROM fp_enrollments e
                             WHERE e.patient_id = d.patient_id), 'started')
              ELSE 'none' END");

    $live = FP_LIVE_DATE;
    $arms = [];
    foreach ($available as $table => $s) {
        $dis = (!empty($s['discharge']) && fp_has_column($dbh, $table, $s['discharge']))
            ? "CASE WHEN `{$s['discharge']}` $live THEN DATE(`{$s['discharge']}`) ELSE NULL END"
            : "NULL";
        $arms[] = "SELECT CAST(`{$s['id']}` AS UNSIGNED) AS patient_id,
                          DATE(`{$s['col']}`) AS delivery_date,
                          $dis AS discharge_date
                   FROM `$table` WHERE `{$s['col']}` $live AND `{$s['id']}` IS NOT NULL";
    }

    /* UNION ALL + GROUP BY (rather than a plain UNION) so a mother recorded in
       two sources, only one of which knows her discharge date, keeps it. */
    $unioned = "SELECT patient_id, delivery_date, MAX(discharge_date) AS discharge_date
                FROM (" . implode("\n                      UNION ALL\n                      ", $arms) . ") u
                GROUP BY patient_id, delivery_date";

    $sql =
        "CREATE OR REPLACE VIEW fp_v_deliveries AS
         SELECT d.patient_id                 AS patient_id,
                " . $U("up.upid") . "        AS upid,
                $NAME_EXPR                   AS name,
                $AGE_EXPR                    AS age_years,
                " . $U("p.tel") . "          AS contact,
                d.delivery_date              AS delivery_date,
                d.discharge_date             AS discharge_date,
                $FP_STATUS_EXPR              AS fp_status
         FROM ($unioned) d
         JOIN patients p            ON p.patient_id = d.patient_id
         LEFT JOIN upid_patients up ON up.patient_id = d.patient_id
         UNION
         SELECT f.patient_id,
                " . $U("f.upid") . ",
                " . $U("f.name") . ",
                f.age_years,
                " . $U("f.contact") . ",
                f.delivery_date,
                NULL AS discharge_date,
                " . $U("f.fp_status") . "
         FROM fp_deliveries f
         WHERE NOT EXISTS (SELECT 1 FROM ($unioned) dd
                           WHERE dd.patient_id = f.patient_id
                             AND dd.delivery_date = f.delivery_date)";

    return ['sql' => $sql, 'sources' => $available, 'manualOnly' => false];
}

/** The original manual-only definition, used by maternity-link.php's rollback. */
function fp_deliveries_view_manual_only(): string {
    return "CREATE OR REPLACE VIEW fp_v_deliveries AS
            SELECT patient_id, upid, name, age_years, contact, delivery_date,
                   NULL AS discharge_date, fp_status
            FROM fp_deliveries";
}

/** True when fp_v_deliveries is currently reading a real maternity source. */
function fp_deliveries_view_is_linked(PDO $dbh): bool {
    try {
        $def = (string)$dbh->query(
            "SELECT view_definition FROM information_schema.views
             WHERE table_schema = DATABASE() AND table_name = 'fp_v_deliveries'")->fetchColumn();
    } catch (Throwable $e) { return false; }
    if ($def === '') return false;
    foreach (array_keys(FP_DELIVERY_SOURCES) as $t) {
        if (stripos($def, '`' . $t . '`') !== false) return true;
    }
    return false;
}
