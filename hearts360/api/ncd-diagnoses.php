<?php
/**
 * Get current NCD diagnoses for a patient (for Old Cases)
 * 
 * GET /api/ncd-diagnoses.php?patient_id=123
 * 
 * Returns: {
 *   success: bool,
 *   diagnoses: [
 *     {
 *       id: number,
 *       diagnosis_code: string,
 *       diagnosis_name: string,
 *       classification: string,
 *       status: 'active' | 'resolved' | 'inactive',
 *       onset_date: string,
 *       is_chronic: bool
 *     }
 *   ]
 * }
 */

require_once __DIR__ . '/../includes/bootstrap.php';

require_method(['GET']);

try {
    $patient_id = (int)($_GET['patient_id'] ?? 0);
    if (!$patient_id) {
        json_response(['success' => false, 'message' => 'Missing patient_id'], 400);
    }

    $db = db();

    // Detect diagnosis catalog table used by this deployment.
        $catRow = run_select(
                "SELECT table_name AS t
           FROM information_schema.tables
          WHERE table_schema = DATABASE()
            AND table_name IN ('ncd_condition_catalog','ncd_conditions')
          ORDER BY FIELD(table_name, 'ncd_condition_catalog', 'ncd_conditions')
          LIMIT 1"
    );
    if (!$catRow) {
        throw new Exception('No diagnosis catalog table found (expected ncd_condition_catalog or ncd_conditions)');
    }
    $catalogTable = (string)$catRow[0]['t'];

    // Detect control-status column variant on patient_conditions.
    $hasLatestControl = (bool) run_select(
        "SELECT 1
           FROM information_schema.columns
          WHERE table_schema = DATABASE()
            AND table_name = 'ncd_patient_conditions'
            AND column_name = 'latest_control_status'
          LIMIT 1"
    );
    $hasControl = (bool) run_select(
        "SELECT 1
           FROM information_schema.columns
          WHERE table_schema = DATABASE()
            AND table_name = 'ncd_patient_conditions'
            AND column_name = 'control_status'
          LIMIT 1"
    );
    $controlExpr = $hasLatestControl
        ? 'pc.latest_control_status'
        : ($hasControl ? 'pc.control_status' : '"unknown"');

    // Get patient's active diagnoses (Old Cases with NCDs).
    if ($catalogTable === 'ncd_condition_catalog') {
        $sql = "SELECT
                    pc.id,
                    c.code AS diagnosis_code,
                    c.name AS diagnosis_name,
                    c.icd11_code,
                    pc.status,
                    pc.diagnosis_date,
                    {$controlExpr} AS latest_control_status,
                    1 AS is_chronic,
                    CASE
                        WHEN c.code LIKE 'E%' THEN 'Endocrine'
                        WHEN c.code LIKE 'I%' THEN 'Cardiovascular'
                        WHEN c.code LIKE 'J%' THEN 'Respiratory'
                        WHEN c.code LIKE 'K%' THEN 'Gastrointestinal'
                        WHEN c.code LIKE 'N%' THEN 'Genitourinary'
                        ELSE 'Other'
                    END AS classification
                FROM ncd_patient_conditions pc
                JOIN ncd_condition_catalog c ON pc.condition_id = c.id
                                WHERE pc.patient_id = ? AND pc.status = 'active'
                                    AND NOT (
                                        LOWER(COALESCE(c.code, '')) = 'hf'
                                        OR LOWER(COALESCE(c.name, '')) LIKE '%heart failure%'
                                        OR UPPER(COALESCE(c.icd11_code, '')) = 'BD10'
                                    )
                ORDER BY pc.diagnosis_date DESC";
    } else {
        $sql = "SELECT
                    pc.id,
                    d.code AS diagnosis_code,
                    COALESCE(d.display_name, d.name) AS diagnosis_name,
                    d.icd11_code,
                    pc.status,
                    pc.diagnosis_date,
                    {$controlExpr} AS latest_control_status,
                    COALESCE(d.is_chronic, 1) AS is_chronic,
                    CASE
                        WHEN d.code LIKE 'E%' THEN 'Endocrine'
                        WHEN d.code LIKE 'I%' THEN 'Cardiovascular'
                        WHEN d.code LIKE 'J%' THEN 'Respiratory'
                        WHEN d.code LIKE 'K%' THEN 'Gastrointestinal'
                        WHEN d.code LIKE 'N%' THEN 'Genitourinary'
                        ELSE 'Other'
                    END AS classification
                FROM ncd_patient_conditions pc
                JOIN ncd_conditions d ON pc.condition_id = d.id
                                WHERE pc.patient_id = ? AND pc.status = 'active'
                                    AND NOT (
                                        LOWER(COALESCE(d.code, '')) = 'hf'
                                        OR LOWER(COALESCE(COALESCE(d.display_name, d.name), '')) LIKE '%heart failure%'
                                        OR UPPER(COALESCE(d.icd11_code, '')) = 'BD10'
                                    )
                ORDER BY pc.diagnosis_date DESC";
    }

    $stmt = $db->prepare($sql);
    $stmt->execute([$patient_id]);
    $diagnoses = $stmt->fetchAll(PDO::FETCH_ASSOC);

    json_response([
        'success' => true,
        'patient_id' => $patient_id,
        'diagnoses' => $diagnoses
    ]);

} catch (Exception $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
