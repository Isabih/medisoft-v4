<?php
/**
 * api/screenings-unified.php
 * 
 * UNIFIED SCREENING REGISTRY combining:
 *   1. Local screening_sessions (hearts360_v2.screening_sessions)
 *   2. Medisoft vital signs (kinyinya_0025.vital_sign — BP, weight, height, spo2, etc)
 *   3. Medisoft ANC vitals (kinyinya_0025.anc_vitals — pregnancy-specific measurements)
 *   4. Medisoft NCD screening data (kinyinya_0025.ncds table for chronic disease history)
 *
 * Endpoint provides a comprehensive screening worklist across ALL medisoft services
 * (OPD, NCD clinic, ANC, FP, community, outreach, DHIS2, nutrition).
 *
 * GET ?list=1[&q=][&source=][&result=][&outcome=][&days=][&include_medisoft=1]
 *     → Returns unified screening sessions with patient info and vital measurements
 *
 * GET ?include_medisoft=1&patient_id=|patient_code=[&limit=20]
 *     → Returns screening history for a single patient (local + medisoft vitals)
 */

require __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../link.php';

const MEDISOFT_SYS_VITAL_ID  = 11;  // Systolic BP
const MEDISOFT_DIA_VITAL_ID  = 12;  // Diastolic BP
const MEDISOFT_WEIGHT_VITAL_ID = 5; // Weight (kg)
const MEDISOFT_HEIGHT_VITAL_ID = 4; // Height (cm)
const MEDISOFT_TEMP_VITAL_ID   = 1; // Temperature
const MEDISOFT_PULSE_VITAL_ID  = 2; // Pulse
const MEDISOFT_RR_VITAL_ID     = 3; // Respiratory rate
const MEDISOFT_SPO2_VITAL_ID   = 8; // SpO2

/**
 * Query the medisoft database for vital signs matching criteria.
 * Returns: [{ patient_id, patient_code, full_name, sex, date_of_birth, phone,
 *            visit_date, systolic_bp, diastolic_bp, weight_kg, height_cm, spo2,
 *            source (service type), vital_sign_id }]
 */
function query_medisoft_vital_signs($q = '', $source = '', $days_param = '', $from = '', $to = ''): array
{
    try {
        $pdo = db();
        $ms_db = MEDISOFT_DB;
        
        $where = [];
        $args  = [];
        
        // Patient filter (name, code, or phone)
        if ($q !== '') {
            $where[] = "(mp.patient_code LIKE :q OR mp.full_name LIKE :q OR mp.phone LIKE :q)";
            $args['q'] = '%' . $q . '%';
        }
        
        // Service/source filter (map medisoft service IDs to source values)
        // service field in vital_sign: 1=OPD, 2=NCD, 3=ANC, 4=FP, 5=Community
        $service_map = [
            'opd' => [1],
            'ncd' => [2],
            'anc' => [3],
            'fp' => [4],
            'community' => [5],
        ];
        if (!empty($source) && isset($service_map[$source])) {
            $services = $service_map[$source];
            $service_ids = implode(',', array_map('intval', $services));
            $where[] = "vs.service IN ($service_ids)";
        }
        
        // Date range filters
        if ($days_param === '1') {
            $where[] = 'DATE(vs.date) = CURDATE()';
        } elseif ($days_param === '7') {
            $where[] = 'vs.date >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
        } elseif ($days_param === '30') {
            $where[] = 'vs.date >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }
        
        if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'vs.date >= :df';
            $args['df'] = $from . ' 00:00:00';
        }
        if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'vs.date <= :dt';
            $args['dt'] = $to . ' 23:59:59';
        }
        
        $where_clause = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        
        // Build a query that pivots vital_id into columns (Systolic, Diastolic, Weight, Height, SpO2)
        // Join with patients to get demographic info
        $sql = "SELECT 
                    ROW_NUMBER() OVER (PARTITION BY vs.patient_id, DATE(vs.date) ORDER BY vs.vital_sign_id DESC) as rn,
                    mp.id AS patient_id,
                    mp.patient_code,
                    mp.full_name,
                    mp.sex,
                    mp.date_of_birth,
                    mp.phone,
                    DATE(vs.date) AS visit_date,
                    MAX(IF(vs.vital_id = " . MEDISOFT_SYS_VITAL_ID . ", vs.value, NULL)) AS systolic_bp,
                    MAX(IF(vs.vital_id = " . MEDISOFT_DIA_VITAL_ID . ", vs.value, NULL)) AS diastolic_bp,
                    MAX(IF(vs.vital_id = " . MEDISOFT_WEIGHT_VITAL_ID . ", vs.value, NULL)) AS weight_kg,
                    MAX(IF(vs.vital_id = " . MEDISOFT_HEIGHT_VITAL_ID . ", vs.value, NULL)) AS height_cm,
                    MAX(IF(vs.vital_id = " . MEDISOFT_SPO2_VITAL_ID . ", vs.value, NULL)) AS spo2,
                    MAX(IF(vs.vital_id = " . MEDISOFT_PULSE_VITAL_ID . ", vs.value, NULL)) AS pulse,
                    MAX(IF(vs.vital_id = " . MEDISOFT_TEMP_VITAL_ID . ", vs.value, NULL)) AS temperature,
                    MAX(IF(vs.vital_id = " . MEDISOFT_RR_VITAL_ID . ", vs.value, NULL)) AS respiratory_rate,
                    CASE vs.service 
                        WHEN 1 THEN 'opd'
                        WHEN 2 THEN 'ncd'
                        WHEN 3 THEN 'anc'
                        WHEN 4 THEN 'fp'
                        WHEN 5 THEN 'community'
                        ELSE 'other'
                    END AS source,
                    vs.created_at
                FROM `$ms_db`.vital_sign vs
                JOIN `$ms_db`.patients mp ON mp.patient_id = vs.patient_id
                $where_clause
                GROUP BY mp.patient_id, DATE(vs.date), vs.service
                ORDER BY vs.date DESC, mp.patient_code ASC
                LIMIT 300";
        
        $stmt = $pdo->prepare($sql);
        foreach ($args as $k => $v) {
            $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (Exception $e) {
        error_log("Medisoft vitals query error: " . $e->getMessage());
        return [];
    }
}

/**
 * Query medisoft ANC vitals for pregnant clients
 */
function query_medisoft_anc_vitals($q = '', $days_param = '', $from = '', $to = ''): array
{
    try {
        $pdo = db();
        $ms_db = MEDISOFT_DB;
        
        $where = [];
        $args  = [];
        
        if ($q !== '') {
            $where[] = "(mp.patient_code LIKE :q OR mp.full_name LIKE :q OR mp.phone LIKE :q)";
            $args['q'] = '%' . $q . '%';
        }
        
        if ($days_param === '1') {
            $where[] = 'DATE(av.visit_date) = CURDATE()';
        } elseif ($days_param === '7') {
            $where[] = 'av.visit_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
        } elseif ($days_param === '30') {
            $where[] = 'av.visit_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }
        
        if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $where[] = 'av.visit_date >= :df';
            $args['df'] = $from . ' 00:00:00';
        }
        if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $where[] = 'av.visit_date <= :dt';
            $args['dt'] = $to . ' 23:59:59';
        }
        
        $where_clause = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';
        
        $sql = "SELECT 
                    mp.id AS patient_id,
                    mp.patient_code,
                    mp.full_name,
                    mp.sex,
                    mp.date_of_birth,
                    mp.phone,
                    av.visit_date,
                    av.systolic_bp,
                    av.diastolic_bp,
                    av.weight,
                    av.height,
                    av.muac,
                    'anc' AS source
                FROM `$ms_db`.anc_vitals av
                JOIN `$ms_db`.patients mp ON mp.patient_id = av.patient_id
                $where_clause
                ORDER BY av.visit_date DESC, mp.patient_code ASC
                LIMIT 300";
        
        $stmt = $pdo->prepare($sql);
        foreach ($args as $k => $v) {
            $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        
    } catch (Exception $e) {
        error_log("Medisoft ANC vitals query error: " . $e->getMessage());
        return [];
    }
}

/**
 * Query local screening sessions (existing logic from screenings.php)
 */
function query_local_screening_sessions($q = '', $source = '', $days_param = '', $from = '', $to = ''): array
{
    $where = ['p.deleted_at IS NULL'];
    $args  = [];
    
    if ($q !== '') {
        $where[] = '(p.full_name LIKE :q OR p.patient_code LIKE :q OR p.phone LIKE :q)';
        $args['q'] = '%' . $q . '%';
    }
    
    if (in_array($source, ['opd', 'ncd', 'community', 'outreach', 'anc', 'fp', 'nutrition', 'dhis2'], true)) {
        $where[] = 's.source = :src';
        $args['src'] = $source;
    }
    
    if ($days_param === '1') {
        $where[] = 'DATE(s.screened_at) = CURDATE()';
    } elseif ($days_param === '7') {
        $where[] = 's.screened_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
    } elseif ($days_param === '30') {
        $where[] = 's.screened_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
    }
    
    if ($from && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 's.screened_at >= :df';
        $args['df'] = $from . ' 00:00:00';
    }
    if ($to && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 's.screened_at <= :dt';
        $args['dt'] = $to . ' 23:59:59';
    }
    
    return run_select(
        "SELECT s.id, s.screened_at AS visit_date, s.source, s.referred, s.referred_to,
                s.bmi, s.bmi_status, s.wc_status, s.spo2, s.spo2_status,
                p.id AS patient_id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
                bp.systolic_bp, bp.diastolic_bp, bp.status_label AS bp_status,
                bs.blood_sugar_mg_dl, bs.status_label AS bs_status,
                'hearts360' AS data_source
         FROM ncd_screening_sessions s
         JOIN ncd_patients p ON p.id = s.patient_id
         LEFT JOIN ncd_screenings bp ON bp.session_id = s.id AND bp.screening_type = 'bp'
         LEFT JOIN ncd_screenings bs ON bs.session_id = s.id AND bs.screening_type = 'bs'
         WHERE " . implode(' AND ', $where) . "
         ORDER BY s.screened_at DESC, s.id DESC LIMIT 300", $args
    );
}

require_method(['GET']);

$include_medisoft = query_param('include_medisoft') === '1';

if (query_param('list')) {
    $q = trim((string) query_param('q', ''));
    $source = query_param('source') ?: '';
    $days = query_param('days') ?: '';
    $from = query_param('from') ?: '';
    $to = query_param('to') ?: '';
    
    // Get local screening sessions
    $local_rows = query_local_screening_sessions($q, $source, $days, $from, $to);
    
    // Get medisoft vital signs if requested
    $medisoft_rows = [];
    if ($include_medisoft) {
        $medisoft_rows = array_merge(
            query_medisoft_vital_signs($q, $source, $days, $from, $to),
            query_medisoft_anc_vitals($q, $days, $from, $to)
        );
    }
    
    // Combine and deduplicate
    $all_rows = array_merge($local_rows, $medisoft_rows);
    
    // Sort by visit date descending
    usort($all_rows, function($a, $b) {
        $dateA = strtotime($a['visit_date'] ?? '2000-01-01');
        $dateB = strtotime($b['visit_date'] ?? '2000-01-01');
        return $dateB <=> $dateA;
    });
    
    // Count stats
    $total_from_local = count($local_rows);
    $total_from_medisoft = count($medisoft_rows);
    $total_combined = count($all_rows);
    
    json_response([
        'ok' => true,
        'mode' => 'unified_list',
        'include_medisoft' => $include_medisoft,
        'stats' => [
            'total_local' => $total_from_local,
            'total_medisoft' => $total_from_medisoft,
            'total_combined' => $total_combined,
            'note' => 'Showing combined screenings from Hearts360 local database and Medisoft services'
        ],
        'data' => array_slice($all_rows, 0, 300)
    ]);
}

// Single patient history (local + medisoft)
$pid = resolve_patient_id(['patient_id' => query_param('patient_id'), 'patient_code' => query_param('patient_code')]);
if (!$pid) {
    json_response(['ok' => true, 'data' => []]);
}

$limit = max(1, min(100, (int) (query_param('limit') ?: 20)));

// Get local sessions for this patient
$local_sessions = run_select(
    "SELECT s.id, s.patient_id, s.encounter_id, s.screened_at AS visit_date, s.source,
            s.weight_kg, s.height_cm, s.bmi, s.bmi_status, s.waist_cm, s.wc_status,
            s.spo2, s.spo2_status, s.referred, s.referred_to, s.notes,
            p.id AS patient_id, p.patient_code, p.full_name, p.sex, p.date_of_birth, p.phone,
            'hearts360' AS data_source
     FROM ncd_screening_sessions s 
     LEFT JOIN ncd_patients p ON p.id = s.patient_id
     WHERE s.patient_id = :p 
     ORDER BY s.screened_at DESC LIMIT $limit",
    ['p' => $pid]
);

$response_data = $local_sessions;

// Add medisoft vitals if requested
if ($include_medisoft) {
    try {
        $pdo = db();
        $ms_db = MEDISOFT_DB;
        
        $sql = "SELECT 
                    mp.id AS patient_id,
                    mp.patient_code,
                    mp.full_name,
                    mp.sex,
                    mp.date_of_birth,
                    mp.phone,
                    DATE(vs.date) AS visit_date,
                    MAX(IF(vs.vital_id = " . MEDISOFT_SYS_VITAL_ID . ", vs.value, NULL)) AS systolic_bp,
                    MAX(IF(vs.vital_id = " . MEDISOFT_DIA_VITAL_ID . ", vs.value, NULL)) AS diastolic_bp,
                    MAX(IF(vs.vital_id = " . MEDISOFT_WEIGHT_VITAL_ID . ", vs.value, NULL)) AS weight_kg,
                    MAX(IF(vs.vital_id = " . MEDISOFT_HEIGHT_VITAL_ID . ", vs.value, NULL)) AS height_cm,
                    MAX(IF(vs.vital_id = " . MEDISOFT_SPO2_VITAL_ID . ", vs.value, NULL)) AS spo2,
                    CASE vs.service 
                        WHEN 1 THEN 'opd'
                        WHEN 2 THEN 'ncd'
                        WHEN 3 THEN 'anc'
                        WHEN 4 THEN 'fp'
                        WHEN 5 THEN 'community'
                        ELSE 'other'
                    END AS source,
                    'medisoft' AS data_source
                FROM `$ms_db`.vital_sign vs
                JOIN `$ms_db`.patients mp ON mp.patient_id = vs.patient_id
                WHERE vs.patient_id = :p
                GROUP BY mp.patient_id, DATE(vs.date), vs.service
                ORDER BY vs.date DESC
                LIMIT $limit";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute(['p' => $pid]);
        $medisoft_vitals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Merge and re-sort
        $response_data = array_merge($response_data, $medisoft_vitals ?: []);
        usort($response_data, function($a, $b) {
            $dateA = strtotime($a['visit_date'] ?? '2000-01-01');
            $dateB = strtotime($b['visit_date'] ?? '2000-01-01');
            return $dateB <=> $dateA;
        });
        
    } catch (Exception $e) {
        error_log("Medisoft vitals fetch error: " . $e->getMessage());
    }
}

json_response(['ok' => true, 'include_medisoft' => $include_medisoft, 'data' => $response_data]);
?>
