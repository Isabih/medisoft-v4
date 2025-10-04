<?php
// save_field.php
header('Content-Type: application/json');
require __DIR__ . '/../link2.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['ok' => false, 'error' => 'Invalid request method']);
        exit;
    }

    $db = (new Database())->connect();

    // Whitelist of allowed fields
        // bonding_with_baby: 'Bonding with baby',
        // substance_use: 'Substance use',
        // substance_use_confident: 'Substance use confident',
        // social_network: 'Social network',
        // hiv_catchup: 'HIV catch-up',
        // rpr_catchup: 'RPR catch-up',
        // fp_method_received: 'Family planning method received',
        // fp_method: 'Family planning method',
        // iron_folate: 'Iron/Folate',
        // advice_local_cooling: 'Advice local cooling',
        // advice_oral_analgesia: 'Advice oral analgesia',
        // advice_pharmacological_relief: 'Advice pharmacological relief',
        // advice_non_pharmacological_engorgement: 'Advice non-pharmacological engorgement',
        // advice_non_pharmacological_mastitis: 'Advice non-pharmacological mastitis',
        // advice_prevention_constipation: 'Advice prevention constipation',
        // advice_other_1: 'Other advice 1',
        // advice_other_2: 'Other advice 2',
        // advice_other_3: 'Other advice 3',
        // baby_danger_signs: 'Baby danger signs',
        // baby_danger_signs_list: 'Baby danger signs list',
        // baby_under_treatment: 'Baby under treatment',
        // baby_condition_stabilized: 'Baby condition stabilized',
        // baby_medications: 'Baby medications',
        // baby_medications_home: 'Baby medications home',
        // baby_temperature: 'Baby temperature',
        // baby_heart_rate: 'Baby heart rate',
        // baby_respirations: 'Baby respirations',
        // baby_weight: 'Baby weight',
        // baby_skin_colour: 'Baby skin colour',
        // baby_movement_tone: 'Baby movement and tone',
        // baby_cord_appearance: 'Baby cord appearance',
        // baby_abnormalities: 'Baby abnormalities',
        // baby_abnormalities_desc: 'Baby abnormalities description',
        // baby_passing_urine: 'Baby passing urine',
        // baby_passing_stool: 'Baby passing stool',
        // baby_eye_abnormalities: 'Baby eye abnormalities',
        // baby_hearing_impairment: 'Baby hearing impairment',
        // baby_hyperbilirubinaemia: 'Baby hyperbilirubinaemia',
        // baby_care_confident: 'Baby care confident',
        // baby_prevention_1: 'Baby prevention 1', 
        // baby_prevention_2: 'Baby prevention 2',
        // baby_prevention_3: 'Baby prevention 3',
        // baby_prevention_4: 'Baby prevention 4',
        // baby_next_appointment_date: 'Baby next appointment date',
        // baby_healthcare_provider: 'Baby healthcare provider',
        // baby_discharge_form_sign: 'Baby discharge form sign' 

    $allowed = [
        // Labour Care Tracking
        'ruptured_membranes_date','time_of_entry','labour_onset','active_labour_date',
        'gravida','para','live_children','abortions','stillbirths',
        'companions','pain_relief','oral_fluid','posture',
        'baseline_fhr','fhr_accdec','amniotic_fluid','fetal_position','caput','moulding',
        'pulse','respirations','systolic_bp','diastolic_bp','temperature',
        'urine_findings','urine_volume',
        'contractions_10min','contraction_duration',
        'oxytocin','medicine','iv_fluids','assessment','plan','notes',

        // Labour & Newborn Records
        'labour_date','labour_time','mode_childbirth','conducted_by','uterotonics','dose',
        'placenta_time','placenta_mode','administration_time','placenta_complete',
        'fundus_contracted','blood_loss_ml','perineum','repaired_by','complications',
        'pph_present','pph_management','pph_blood_loss_ml','pph_date','pph_time',
        'lmp_date','ga_weeks','newborn_outcome','cord_cut_time',
        'apgar_1min','apgar_5min','resuscitation','gender','weight_kg',
        'skin_to_skin','bf_within_1h','congenital_malformations',
        'discharge_date','discharge_time','hiv_status_admission','syphilis_status_admission',
        'syphilis_status_date','haemoglobin','haemoglobin_date','danger_signs',
        'danger_signs_list','under_treatment','condition_stabilized','temperature',
        'pulse','pallor','breasts','uterine_height','uterine_tone','uterine_tenderness',
        'caesarean_incision','lochia_colour','lochia_odour','lochia_amount',
        'voiding_difficulty','urinary_incontinence','bowel_function','fecal_incontinence',
        'perineum_condition','genital_tears','ppd_screening','bonding_with_baby',
        'substance_use','substance_use_confident','social_network','hiv_catchup',
        'rpr_catchup','fp_method_received','fp_method','iron_folate',
        'advice_local_cooling','advice_oral_analgesia','advice_pharmacological_relief',
        'advice_non_pharmacological_engorgement','advice_non_pharmacological_mastitis',
        'advice_prevention_constipation','advice_other_1','advice_other_2','advice_other_3',
        'baby_danger_signs','baby_danger_signs_list','baby_under_treatment',
        'baby_condition_stabilized','baby_medications','baby_medications_home',
        'baby_temperature','baby_heart_rate','baby_respirations','baby_weight',
        'baby_skin_colour','baby_movement_tone','baby_cord_appearance','baby_abnormalities',
        'baby_abnormalities_desc','baby_passing_urine','baby_passing_stool',
        'baby_eye_abnormalities','baby_hearing_impairment','baby_hyperbilirubinaemia',
        'baby_care_confident','baby_prevention_1','baby_prevention_2','baby_prevention_3',
        'baby_prevention_4','baby_next_appointment_date','baby_healthcare_provider',
        'baby_discharge_form_sign'
    ];

    // Inputs
    $id         = isset($_POST['id']) ? trim($_POST['id']) : '';
    // $fosaid     = isset($_POST['fosaid']) ? trim($_POST['fosaid']) : '';
    $patient_id = isset($_POST['patient_id']) ? trim($_POST['patient_id']) : '';
    $field      = isset($_POST['field']) ? trim($_POST['field']) : '';
    $value      = isset($_POST['value']) ? trim($_POST['value']) : '';

    // Validate field
    if (!$field || !in_array($field, $allowed, true)) {
        echo json_encode(['ok' => false, 'error' => 'Invalid field']);
        exit;
    }

    if (!$patient_id) {
        echo json_encode(['ok' => false, 'error' => 'Missing patient ID']);
        exit;
    }

    // Fields that should be NULL if blank
    $nullIfEmpty = [
        'ruptured_membranes_date','time_of_entry','active_labour_date',
        'gravida','para','live_children','abortions','stillbirths',
        'companions','pain_relief','oral_fluid',
        'labour_date','labour_time','placenta_time','administration_time',
        'pph_date','pph_time','cord_cut_time','discharge_date','discharge_time',
        'apgar_1min','apgar_5min','weight_kg'
    ];

    $paramValue = ($value === '' && in_array($field, $nullIfEmpty, true)) ? null : $value;

    // 1. If explicit record ID is provided, update that row
    if ($id !== '' && ctype_digit($id) && (int)$id > 0) {
        $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':val', $paramValue);
        $stmt->bindValue(':id', (int)$id, PDO::PARAM_INT);
        $stmt->execute();

        echo json_encode(['ok' => true, 'id' => (int)$id, 'op' => 'update']);
        exit;
    }

    // 2. If no ID, check if patient already has a record
    $stmt = $db->prepare("SELECT id FROM labour_care_entries WHERE patient_id = :cid LIMIT 1");
    $stmt->execute([':cid' => $patient_id]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Update existing
        $sql = "UPDATE labour_care_entries SET `$field` = :val WHERE patient_id = :cid";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':val', $paramValue);
        $stmt->bindValue(':cid', $patient_id);
        $stmt->execute();

        echo json_encode(['ok' => true, 'id' => $existing['id'], 'op' => 'update']);
        exit;
    }

    // 3. No record → insert new
    $sql = "INSERT INTO labour_care_entries (patient_id, `$field`)
            VALUES (:cid,  :val)";
    $stmt = $db->prepare($sql);
    $stmt->bindValue(':cid', $patient_id);
    // $stmt->bindValue(':fosaid', $fosaid);
    $stmt->bindValue(':val', $paramValue);
    $stmt->execute();

    $newId = (int)$db->lastInsertId();
    echo json_encode(['ok' => true, 'id' => $newId, 'op' => 'insert']);
    exit;

} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
    exit;
}
