<?php
header('Content-Type: application/json');
// 25 Nov 2026: logged-in users only (patient-level data), and only valid YYYY-MM-DD dates.
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) { http_response_code(401); echo json_encode(['status' => 'error', 'message' => 'Your session has ended. Log in again.']); exit; }
session_write_close();
foreach (['from_date', 'to_date'] as $hzK) {
    if (isset($_GET[$hzK]) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET[$hzK])) { http_response_code(400); echo json_encode(['status' => 'error', 'message' => 'Invalid date']); exit; }
}
include '../../link2.php';

$pdo  = (new Database())->connect();
$from = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to   = isset($_GET['to_date'])   ? $_GET['to_date']   : date('Y-m-d');

// maternity table has duplicate rows per patient — use a deduplicated subquery
// admission_date is the date filter; date_time_delivery for delivery-specific indicators
// Coded values observed:
//   mode_delivery:        1=SVD, 2=C/S
//   maternal_outcome:     1=Good, 4=Relatively good, 2=Bad, 3=Death  (labour-guide/delivery-hearts.php; fixed 25 Nov 2026 - was read as 2=Death)
//   postpartum_hemorrhage:1=Yes, 2=No
//   hypertensive_disorder:3=Pre-eclampsia, 6=Eclampsia (others exist)
//   prolonged_labor:      1=Yes, 2=No
//   post_abortion:        1=Yes, 2=No
//   late_postpartum_mother/newborn: 1=Yes, 2=No
//   immidiate_oxytocin:   1=Yes, 2=No
//   received_intrenvenous:1=Yes, 2=No
//   pph_management_given: 1=Yes
//   hyper_management_given:1=Yes

// Deduplicated base — one row per patient per admission
$base = "
    SELECT * FROM maternity m
    WHERE m.id = (
        SELECT MIN(m2.id) FROM maternity m2
        WHERE m2.patient_id = m.patient_id
          AND DATE(m2.admission_date) = DATE(m.admission_date)
    )
";

// 25 Nov 2026: this report reads the maternity record (maternity, newborn_details, maternity_transfer,
// surveillance). On a database where the maternity migrations never ran, install them once - the same
// repair as Settings > Database Migrations (backup first, CREATE / ADD only, nothing deleted) - instead of
// failing with "Base table or view not found".
try {
    $hzNeed = ['maternity', 'newborn_details', 'maternity_transfer', 'surveillance'];
    $hzIn = implode(',', array_fill(0, count($hzNeed), '?'));
    $hzQ = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ($hzIn)");
    $hzQ->execute($hzNeed);
    if ((int) $hzQ->fetchColumn() < count($hzNeed)) {
        require_once __DIR__ . '/../../app/models/care/ModuleAutoInstall.php';
        ModuleAutoInstall::ensure($pdo, ['maternity'], 'auto-install (ANC & maternity report)');
    }
} catch (Throwable $e) {
    error_log('[mat_report] maternity tables check: ' . $e->getMessage());
}

// Women transferred to a higher level in the period (maternity_transfer, migration 060). 0 if the
// table is not there yet (maternity migrations not run on this database).
function mat_transfers(PDO $pdo, string $from, string $to): int
{
    try {
        $s = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM maternity_transfer
                             WHERE transfer_datetime >= :f AND transfer_datetime < DATE_ADD(:t, INTERVAL 1 DAY)");
        $s->execute([':f' => $from, ':t' => $to]);
        return (int) $s->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

try {

    // ════════════════════════════════════════════════════════
    // XIII. OBSTETRICAL COMPLICATIONS
    // ════════════════════════════════════════════════════════

    // Helper: count by condition within date range
    function q($pdo, $where, $from, $to) {
        $sql = "SELECT COUNT(DISTINCT patient_id) FROM maternity m
                WHERE m.id = (SELECT MIN(m2.id) FROM maternity m2
                              WHERE m2.patient_id = m.patient_id
                                AND DATE(m2.admission_date) = DATE(m.admission_date))
                  AND DATE(m.admission_date) BETWEEN :f AND :t
                  AND ($where)";
        $s = $pdo->prepare($sql);
        $s->execute([':f' => $from, ':t' => $to]);
        return (int)$s->fetchColumn();
    }

    // A. Cases and Deaths
    // 1. Total abortions (post_abortion = 1)
    $obs[1]['cases']  = q($pdo, "m.post_abortion = 1", $from, $to);
    $obs[1]['deaths'] = 0; // no death field specific to abortion

    // 2. Spontaneous abortions — number_abortions > 0
    $obs[2]['cases']  = q($pdo, "m.number_abortions > 0", $from, $to);
    $obs[2]['deaths'] = 0;

    // 3. Threatened abortion — post_abortion = 2 (threatened/incomplete)
    $obs[3]['cases']  = q($pdo, "m.post_abortion = 2", $from, $to);
    $obs[3]['deaths'] = 0;

    // 4. Antepartum Haemorrhage — noted_complications = 6 (bleeding)
    $obs[4]['cases']  = q($pdo, "m.noted_complications = 6", $from, $to);
    $obs[4]['deaths'] = 0;

    // 5. PPH — postpartum_hemorrhage = 1
    $obs[5]['cases']  = q($pdo, "m.postpartum_hemorrhage = 1", $from, $to);
    $obs[5]['deaths'] = q($pdo, "m.postpartum_hemorrhage = 1 AND m.maternal_outcome = 3", $from, $to);

    // 6. Other postpartum infection — no specific field, 0
    $obs[6]['cases']  = 0;
    $obs[6]['deaths'] = 0;

    // 7. Prolonged/Obstructed labor — prolonged_labor = 1
    $obs[7]['cases']  = q($pdo, "m.prolonged_labor = 1", $from, $to);
    $obs[7]['deaths'] = q($pdo, "m.prolonged_labor = 1 AND m.maternal_outcome = 3", $from, $to);

    // 8. Eclampsia — hypertensive_disorder = 6
    $obs[8]['cases']  = q($pdo, "m.hypertensive_disorder = 6", $from, $to);
    $obs[8]['deaths'] = q($pdo, "m.hypertensive_disorder = 6 AND m.maternal_outcome = 3", $from, $to);

    // 9. Severe Pre-Eclampsia — hypertensive_disorder = 3
    $obs[9]['cases']  = q($pdo, "m.hypertensive_disorder = 3", $from, $to);
    $obs[9]['deaths'] = q($pdo, "m.hypertensive_disorder = 3 AND m.maternal_outcome = 3", $from, $to);

    // 10. Other direct obstetrical complications
    $obs[10]['cases']  = 0;
    $obs[10]['deaths'] = 0;

    // 11. Severe anemia — from ANC lab panel Hgb < 7
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT lp.patient_id) FROM anc_lab_panel lp
        JOIN anc_followup f ON lp.consultation_id = f.consultation_id
        WHERE lp.hemoglobin IS NOT NULL AND lp.hemoglobin != ''
          AND CAST(lp.hemoglobin AS DECIMAL(5,2)) < 7
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f' => $from, ':t' => $to]);
    $obs[11]['cases']  = (int)$s->fetchColumn();
    $obs[11]['deaths'] = 0;

    // 12. HIV/Opportunistic infections — hiv_status_admission = Positive
    $obs[12]['cases']  = q($pdo, "m.hiv_status_admission = 'Positive'", $from, $to);
    $obs[12]['deaths'] = 0;

    // 13. Other indirect obstetrical complications
    $obs[13]['cases']  = 0;
    $obs[13]['deaths'] = 0;

    // B. Emergency Obstetric Interventions
    // 1. IV Antibiotics — received_intrenvenous = 1
    $obs['b1'] = q($pdo, "m.received_intrenvenous = 1", $from, $to);

    // 2. Parenteral uterotonic (oxytocin) for PPH — uterotonic_3stage = 1
    $obs['b2'] = q($pdo, "m.uterotonic_3stage = 1", $from, $to);

    // 3. Manual removal of placenta — placenta_delivery = 2 (manual)
    $obs['b3'] = q($pdo, "m.placenta_delivery = 2", $from, $to);

    // 4. Post-abortion care (MVA/curettage) — post_abortion = 1
    $obs['b4'] = q($pdo, "m.post_abortion = 1", $from, $to);

    // 5. Vacuum extraction — mode_delivery = 3
    $obs['b5'] = q($pdo, "m.mode_delivery = 3", $from, $to);

    // 6. Magnesium sulfate for pre/eclampsia — hyper_management_given = 1
    $obs['b6'] = q($pdo, "m.hyper_management_given = 1", $from, $to);

    // C. Referrals to a higher level — the transfer note (maternity_transfer, migration 060).
    //    (Was maternal_outcome = 3, which is a maternal DEATH, not a referral.)
    $obs['c'] = mat_transfers($pdo, $from, $to);


    // ════════════════════════════════════════════════════════
    // XIV. DELIVERIES
    // ════════════════════════════════════════════════════════

    /* 25 Nov 2026: rebuilt on the live delivery record. This section used to read `labour_care_entries`,
       a table retired on 6 Oct 2026 (maternity migration 030 renames it to _legacy_labour_care_entries), so
       on every centre the whole report failed with "Table ... labour_care_entries doesn't exist".
       Mothers: `maternity` (one delivery = patient + delivery day, dated by date_time_delivery).
       Babies:  `newborn_details` (one row per newborn), codes from labour-guide/newborn-hearts.php:
                state_newborn 1 Alive / 2 Stillborn · condition_birth 1 Fresh / 2 Macerated ·
                yes/no fields 1 Yes / 2 No · weight in grams.  */
    $dEnd = date('Y-m-d', strtotime($to . ' +1 day'));
    $dp = [':f' => $from, ':t' => $dEnd];
    // deliveries (mothers) matching a condition
    $dq = function ($where, $join = '') use ($pdo, $dp) {
        $s = $pdo->prepare("SELECT COUNT(DISTINCT m.patient_id, DATE(m.date_time_delivery)) FROM maternity m $join
                             WHERE m.date_time_delivery >= :f AND m.date_time_delivery < :t AND ($where)");
        $s->execute($dp);
        return (int) $s->fetchColumn();
    };
    // newborns matching a condition; ga = the mother's gestational age at that delivery
    $nq = function ($where) use ($pdo, $dp) {
        $s = $pdo->prepare("SELECT COUNT(*) FROM (
                                SELECT n.*, (SELECT MAX(m.gestational_age_weeks) FROM maternity m
                                              WHERE m.patient_id = n.patient_id AND DATE(m.date_time_delivery) = DATE(n.date_time_delivery)) AS ga
                                  FROM newborn_details n
                                 WHERE n.date_time_delivery >= :f AND n.date_time_delivery < :t) x
                             WHERE ($where)");
        $s->execute($dp);
        return (int) $s->fetchColumn();
    };

    $del[1]  = $dq("1=1");                                                         // deliveries at the facility
    $del[2]  = $dq("m.perineum IN (3, 4, 5)");                                    // 2nd, 3rd, 4th degree tear
    $del[3]  = $nq("x.cleft_palate = 1");                                         // cleft palate / lip
    $del[4]  = $nq("x.congenital_malformation = 1 AND (x.cleft_palate IS NULL OR x.cleft_palate <> 1)");
    $age = "JOIN patients p ON p.patient_id = m.patient_id AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'";
    $del[5]  = $dq("TIMESTAMPDIFF(YEAR, p.age, m.date_time_delivery) < 14", $age);
    $del[6]  = $dq("TIMESTAMPDIFF(YEAR, p.age, m.date_time_delivery) BETWEEN 14 AND 17", $age);
    $del[7]  = $dq("TIMESTAMPDIFF(YEAR, p.age, m.date_time_delivery) BETWEEN 18 AND 19", $age);
    // multiple pregnancies: deliveries with more than one newborn recorded
    $s = $pdo->prepare("SELECT COUNT(*) FROM (SELECT n.patient_id FROM newborn_details n
                         WHERE n.date_time_delivery >= :f AND n.date_time_delivery < :t
                         GROUP BY n.patient_id, DATE(n.date_time_delivery) HAVING COUNT(*) > 1) x");
    $s->execute($dp);
    $del[8]  = (int) $s->fetchColumn();
    $del[9]  = $dq("m.gestational_age_weeks BETWEEN 24 AND 34");                  // delivered at 24-34 weeks
    $del[10] = 0;                                                                 // corticosteroid: not recorded
    $del[11] = 0;                                                                 // PPROM: not recorded
    $del[12] = 0;                                                                 // PPROM + antibiotics: not recorded
    $del[13] = $dq("m.immidiate_oxytocin = 1 OR m.uterotonic_3stage = 1");        // oxytocin, 3rd stage
    $del[14] = $dq("m.maternal_outcome = 3");                                     // maternal death (3 = Death)
    $del[15] = mat_transfers($pdo, $from, $to);                                   // referred (transfer note)
    $del[16] = $nq("x.state_newborn = 1");                                        // live births
    $del[17] = $nq("x.state_newborn = 1 AND x.weight > 0 AND x.weight < 2500");
    $del[18] = $nq("x.state_newborn = 1 AND x.ga BETWEEN 22 AND 36");             // premature: before 37 weeks
    $del[19] = $nq("x.state_newborn = 1 AND x.weight > 0 AND x.weight <= 2000");
    $del[20] = $nq("x.state_newborn = 2 AND x.condition_birth = 1 AND (x.ga >= 28 OR x.weight >= 1000)");
    $del[21] = $nq("x.state_newborn = 2 AND x.condition_birth = 2 AND (x.ga >= 28 OR x.weight >= 1000)");
    $del[22] = $nq("x.state_newborn = 2 AND x.condition_birth = 1 AND x.weight >= 2500");
    $del[23] = $nq("x.death_within_30 = 1");                                      // died within 30 min
    $del[24] = $nq("x.breast_fed_1hour = 1");
    $del[25] = $nq("x.state_newborn = 1 AND x.cry_birth = 2");                    // did not cry/breathe
    $del[26] = $nq("x.state_newborn = 1 AND x.cry_birth = 2 AND x.resuscitation_action = 1 AND x.resuscitation_cry_5 = 1");
    $del[27] = $dq("m.compainion_choice = 1");                                    // companion of choice present
    $del[28] = $dq("p.disability = 1", "JOIN patients p ON p.patient_id = m.patient_id");


    // ════════════════════════════════════════════════════════
    // XV. POSTNATAL CARE
    // ════════════════════════════════════════════════════════
    // Source: maternity table — late_postpartum_mother/newborn = 1 means done
    // postnatal table has basic records too

    function pnq($pdo, $where, $from, $to) {
        $sql = "SELECT COUNT(DISTINCT patient_id) FROM maternity m
                WHERE m.id = (SELECT MIN(m2.id) FROM maternity m2
                              WHERE m2.patient_id = m.patient_id
                                AND DATE(m2.admission_date) = DATE(m.admission_date))
                  AND DATE(m.admission_date) BETWEEN :f AND :t
                  AND ($where)";
        $s = $pdo->prepare($sql);
        $s->execute([':f' => $from, ':t' => $to]);
        return (int)$s->fetchColumn();
    }

    // 1. PNC1 visit at 24h — postpartum_done_on IS NOT NULL (mother) / postnatal_done_on (newborn)
    $pnc[1]['mother']  = pnq($pdo, "m.postpartum_done_on IS NOT NULL", $from, $to);
    $pnc[1]['newborn'] = pnq($pdo, "m.postnatal_done_on IS NOT NULL", $from, $to);

    // 2. Mothers screened for anemia PNC1 — late_postpartum_mother = 1
    $pnc[2]['mother']  = pnq($pdo, "m.late_postpartum_mother = 1", $from, $to);
    $pnc[2]['newborn'] = 'N/A';

    // 3. Mothers received Iron/Folic PNC1 — from ANC prevention_education iron_folic
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT pe.patient_id) FROM anc_prevention_education pe
        JOIN anc_followup f ON pe.consultation_id = f.consultation_id
        WHERE pe.iron_folic = 'Yes' AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f' => $from, ':t' => $to]);
    $pnc[3]['mother']  = (int)$s->fetchColumn();
    $pnc[3]['newborn'] = 'N/A';

    // 4. PNC2 at 3rd day — postnatal_no >= 2
    $pnc[4]['mother']  = pnq($pdo, "m.postnatal_no >= 2", $from, $to);
    $pnc[4]['newborn'] = pnq($pdo, "m.late_postpartum_newborn >= 2", $from, $to);

    // 5. PNC3 7-14 days — postnatal_no >= 3
    $pnc[5]['mother']  = pnq($pdo, "m.postnatal_no >= 3", $from, $to);
    $pnc[5]['newborn'] = pnq($pdo, "m.late_postpartum_newborn >= 3", $from, $to);

    // 6. PNC4 at 6 weeks — postnatal_no >= 4
    $pnc[6]['mother']  = pnq($pdo, "m.postnatal_no >= 4", $from, $to);
    $pnc[6]['newborn'] = pnq($pdo, "m.late_postpartum_newborn >= 4", $from, $to);

    // 7. Screened by MUAC PNC4 — from labour_care_entries pallor field as proxy
    $pnc[7]['mother']  = 0;
    $pnc[7]['newborn'] = 'N/A';

    // 8. Malnourished MUAC < 21 PNC4
    $pnc[8]['mother']  = 0;
    $pnc[8]['newborn'] = 'N/A';

    // 9. Screened for anemia PNC4
    $pnc[9]['mother']  = pnq($pdo, "m.postnatal_no >= 4", $from, $to);
    $pnc[9]['newborn'] = 'N/A';

    // 10. Mother with anemia Hb < 9.5 PNC visits
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT lp.patient_id) FROM anc_lab_panel lp
        JOIN anc_followup f ON lp.consultation_id = f.consultation_id
        WHERE lp.hemoglobin IS NOT NULL AND lp.hemoglobin != ''
          AND CAST(lp.hemoglobin AS DECIMAL(5,2)) < 9.5
          AND f.followup_date BETWEEN :f AND :t
    ");
    $s->execute([':f' => $from, ':t' => $to]);
    $pnc[10]['mother']  = (int)$s->fetchColumn();
    $pnc[10]['newborn'] = 'N/A';

    // 11. Screened for depression PNC1 — no specific field, 0
    $pnc[11]['mother']  = 0;
    $pnc[11]['newborn'] = 'N/A';

    // 12. Moderate/severe depression PNC1 — no specific field, 0
    $pnc[12]['mother']  = 0;
    $pnc[12]['newborn'] = 'N/A';

    echo json_encode([
        'status'       => 'success',
        'from'         => $from,
        'to'           => $to,
        'obstetrical'  => $obs,
        'deliveries'   => $del,
        'postnatal'    => $pnc,
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
