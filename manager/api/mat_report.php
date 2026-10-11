<?php
header('Content-Type: application/json');
include '../../link2.php';

$pdo  = (new Database())->connect();
$from = isset($_GET['from_date']) ? $_GET['from_date'] : date('Y-m-d', strtotime('-30 days'));
$to   = isset($_GET['to_date'])   ? $_GET['to_date']   : date('Y-m-d');

// maternity table has duplicate rows per patient — use a deduplicated subquery
// admission_date is the date filter; date_time_delivery for delivery-specific indicators
// Coded values observed:
//   mode_delivery:        1=SVD, 2=C/S
//   maternal_outcome:     1=Alive, 2=Death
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
    $obs[5]['deaths'] = q($pdo, "m.postpartum_hemorrhage = 1 AND m.maternal_outcome = 2", $from, $to);

    // 6. Other postpartum infection — no specific field, 0
    $obs[6]['cases']  = 0;
    $obs[6]['deaths'] = 0;

    // 7. Prolonged/Obstructed labor — prolonged_labor = 1
    $obs[7]['cases']  = q($pdo, "m.prolonged_labor = 1", $from, $to);
    $obs[7]['deaths'] = q($pdo, "m.prolonged_labor = 1 AND m.maternal_outcome = 2", $from, $to);

    // 8. Eclampsia — hypertensive_disorder = 6
    $obs[8]['cases']  = q($pdo, "m.hypertensive_disorder = 6", $from, $to);
    $obs[8]['deaths'] = q($pdo, "m.hypertensive_disorder = 6 AND m.maternal_outcome = 2", $from, $to);

    // 9. Severe Pre-Eclampsia — hypertensive_disorder = 3
    $obs[9]['cases']  = q($pdo, "m.hypertensive_disorder = 3", $from, $to);
    $obs[9]['deaths'] = q($pdo, "m.hypertensive_disorder = 3 AND m.maternal_outcome = 2", $from, $to);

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

    // C. Referrals — maternal_outcome = 3 (referred)
    $obs['c'] = q($pdo, "m.maternal_outcome = 3", $from, $to);


    // ════════════════════════════════════════════════════════
    // XIV. DELIVERIES
    // ════════════════════════════════════════════════════════

    // Use labour_care_entries as primary source (has richer delivery data)
    // Fall back to maternity for fields not in labour_care_entries

    function lq($pdo, $where, $from, $to) {
        $sql = "SELECT COUNT(DISTINCT patient_id) FROM labour_care_entries
                WHERE DATE(labour_date) BETWEEN :f AND :t AND ($where)";
        $s = $pdo->prepare($sql);
        $s->execute([':f' => $from, ':t' => $to]);
        return (int)$s->fetchColumn();
    }

    // 1. Deliveries at health facility
    $s = $pdo->prepare("SELECT COUNT(DISTINCT patient_id) FROM labour_care_entries
                        WHERE DATE(labour_date) BETWEEN :f AND :t");
    $s->execute([':f' => $from, ':t' => $to]);
    $del[1] = (int)$s->fetchColumn();

    // 2. Perineal tear — perineum field not null/not intact
    $del[2] = lq($pdo, "perineum IS NOT NULL AND perineum NOT IN ('','Intact')", $from, $to);

    // 3. Cleft palate/lip — congenital_malformations contains cleft
    $del[3] = lq($pdo, "congenital_malformations LIKE '%cleft%'", $from, $to);

    // 4. Other congenital malformation
    $del[4] = lq($pdo, "congenital_malformations IS NOT NULL AND congenital_malformations != '' AND congenital_malformations NOT LIKE '%cleft%'", $from, $to);

    // 5,6,7. Deliveries by age — join to patients via maternity
    $ageDelivery = $pdo->prepare("
        SELECT
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), l.labour_date) < 14 THEN 1 ELSE 0 END) AS u14,
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), l.labour_date) BETWEEN 14 AND 17 THEN 1 ELSE 0 END) AS a1417,
          SUM(CASE WHEN TIMESTAMPDIFF(YEAR, STR_TO_DATE(p.age,'%Y-%m-%d'), l.labour_date) BETWEEN 18 AND 19 THEN 1 ELSE 0 END) AS a1819
        FROM labour_care_entries l
        JOIN patients p ON CAST(l.patient_id AS UNSIGNED) = p.patient_id
        WHERE DATE(l.labour_date) BETWEEN :f AND :t
          AND p.age REGEXP '^[0-9]{4}-[0-9]{2}-[0-9]{2}$'
    ");
    $ageDelivery->execute([':f' => $from, ':t' => $to]);
    $ad = $ageDelivery->fetch(PDO::FETCH_ASSOC);
    $del[5] = (int)($ad['u14']   ?? 0);
    $del[6] = (int)($ad['a1417'] ?? 0);
    $del[7] = (int)($ad['a1819'] ?? 0);

    // 8. Multiple pregnancies — gravida > 1 in labour_care_entries
    $del[8] = lq($pdo, "gravida > 1", $from, $to);

    // 9. Premature delivery risk 24-34 weeks — ga_weeks BETWEEN 24 AND 34
    $del[9] = lq($pdo, "ga_weeks BETWEEN 24 AND 34", $from, $to);

    // 10. Received corticosteroid (no specific field — 0 for now)
    $del[10] = 0;

    // 11. PPROM — ruptured_membranes_date IS NOT NULL
    $del[11] = lq($pdo, "ruptured_membranes_date IS NOT NULL", $from, $to);

    // 12. PPROM with prophylactic antibiotics (no specific field — 0)
    $del[12] = 0;

    // 13. Oxytocin immediately after birth — uterotonics IS NOT NULL
    $del[13] = lq($pdo, "uterotonics IS NOT NULL AND uterotonics != ''", $from, $to);

    // 14. Maternal deaths during/after delivery — maternal_outcome = 2 in maternity
    $del[14] = q($pdo, "m.maternal_outcome = 2", $from, $to);

    // 15. Mothers referred to higher level — maternal_outcome = 3
    $del[15] = q($pdo, "m.maternal_outcome = 3", $from, $to);

    // 16. Live births — newborn_outcome = 'Live'
    $del[16] = lq($pdo, "newborn_outcome = 'Live'", $from, $to);

    // 17. Birth weight < 2500g (alive)
    $del[17] = lq($pdo, "weight_kg < 2.5 AND newborn_outcome = 'Live'", $from, $to);

    // 18. Premature newborn alive 22-37 weeks
    $del[18] = lq($pdo, "ga_weeks BETWEEN 22 AND 37 AND newborn_outcome = 'Live'", $from, $to);

    // 19. Birth weight <= 2000g alive
    $del[19] = lq($pdo, "weight_kg <= 2.0 AND newborn_outcome = 'Live'", $from, $to);

    // 20. Stillbirths fresh >= 28 weeks
    $del[20] = lq($pdo, "newborn_outcome = 'Stillbirth' AND ga_weeks >= 28", $from, $to);

    // 21. Stillbirths macerated — no specific field, 0
    $del[21] = 0;

    // 22. Stillbirths fresh >= 2500g
    $del[22] = lq($pdo, "newborn_outcome = 'Stillbirth' AND weight_kg >= 2.5", $from, $to);

    // 23. Deaths at birth within 30 min — apgar_1min = 0
    $del[23] = lq($pdo, "apgar_1min = 0 AND newborn_outcome = 'Live'", $from, $to);

    // 24. Newborns breastfed within 1 hour
    $del[24] = lq($pdo, "bf_within_1h = 'Y'", $from, $to);

    // 25. Live newborns who didn't cry/breathe at birth
    $del[25] = lq($pdo, "resuscitation IS NOT NULL AND resuscitation != 'None'", $from, $to);

    // 26. Resuscitated successfully
    $del[26] = lq($pdo, "resuscitation IS NOT NULL AND resuscitation != 'None' AND newborn_outcome = 'Live'", $from, $to);

    // 27. Women accompanied by partner during delivery
    $del[27] = lq($pdo, "companions = 1", $from, $to);

    // 28. Person with disabilities
    $s = $pdo->prepare("
        SELECT COUNT(DISTINCT l.patient_id) FROM labour_care_entries l
        JOIN patients p ON CAST(l.patient_id AS UNSIGNED) = p.patient_id
        WHERE DATE(l.labour_date) BETWEEN :f AND :t AND p.disability = 1
    ");
    $s->execute([':f' => $from, ':t' => $to]);
    $del[28] = (int)$s->fetchColumn();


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
