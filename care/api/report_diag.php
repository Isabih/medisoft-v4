<?php
// Diagnosis report API. Read-only counts from diag_client for chosen diagnoses or an HMIS indicator.

header('Content-Type: application/json');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO); never hardcode the database

$action = isset($_GET['action']) ? trim((string) $_GET['action']) : 'counts';

function hz_fail($msg, $code = 400)
{
    http_response_code($code);
    echo json_encode(['status' => 'error', 'message' => $msg]);
    exit;
}

function hz_dob_expr($col)
{
    return "(CASE
        WHEN NULLIF(TRIM($col), '') IS NULL THEN NULL
        WHEN TRIM($col) REGEXP '^[0-9]{4}-[0-9]{1,2}-[0-9]{1,2}$' THEN STR_TO_DATE(TRIM($col), '%Y-%m-%d')
        WHEN TRIM($col) REGEXP '^[0-9]{1,2}-[0-9]{1,2}-[0-9]{4}$' THEN STR_TO_DATE(TRIM($col), '%d-%m-%Y')
        ELSE NULL
    END)";
}

function hz_indicator_model($dbh)
{
    $file = __DIR__ . '/../../app/models/hmis/HmisIndicatorModel.php';
    if (!is_file($file)) return null;
    require_once $file;
    if (!class_exists('HmisIndicatorModel')) return null;
    return new HmisIndicatorModel($dbh);
}

try {
    if ($action === 'indicators') {
        $model = hz_indicator_model($dbh);
        if (!$model) hz_fail('HMIS indicator list is not available on this server', 500);
        $rows = [];
        foreach ($model->getIndicators() as $r) {
            $name = $r['hmis_indicator_name'];
            $rows[] = ['name' => $name, 'diag_ids' => $model->getMappedDiagnosisIds($name)];
        }
        echo json_encode(['status' => 'success', 'rows' => $rows], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'search') {
        $q = trim((string) ($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) {
            echo json_encode(['status' => 'success', 'rows' => [], 'short' => true]);
            exit;
        }
        $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
        $st = $dbh->prepare("SELECT id, TRIM(english) AS english, TRIM(french) AS french
                             FROM diags
                             WHERE english LIKE :a OR french LIKE :b OR id = :c
                             ORDER BY (id = :d) DESC, english ASC
                             LIMIT 20");
        $id = ctype_digit($q) ? (int) $q : -1;
        $st->bindValue(':a', $like); $st->bindValue(':b', $like);
        $st->bindValue(':c', $id, PDO::PARAM_INT); $st->bindValue(':d', $id, PDO::PARAM_INT);
        $st->execute();
        echo json_encode(['status' => 'success', 'rows' => $st->fetchAll(PDO::FETCH_ASSOC)], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action !== 'counts') hz_fail('Unknown action');

    $from  = (string) ($_GET['date_from'] ?? '');
    $to    = (string) ($_GET['date_to'] ?? '');
    /* scope: pcmi (diagnoses made during a PCIME KIDS visit, keyed on orders.service = 7,
       unchanged), svc (diagnoses made on a day the patient was in queue `service`,
       keyed on clientts -- the adult queues, where orders.service and
       diag_client.service are mostly 0 and cannot scope anything), or all. */
    $scope = (string) ($_GET['scope'] ?? 'pcmi');
    if (!in_array($scope, ['pcmi', 'svc', 'all'], true)) $scope = 'pcmi';
    $svc = isset($_GET['service']) ? (int) $_GET['service'] : 0;
    if ($scope === 'svc' && $svc < 1) hz_fail('scope=svc needs a service');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) hz_fail('Dates must be Y-m-d');
    if ($from > $to) hz_fail('date_from is after date_to');

    $ids = [];
    $indicator = trim((string) ($_GET['indicator'] ?? ''));
    if ($indicator !== '') {
        $model = hz_indicator_model($dbh);
        if (!$model || !$model->indicatorExists($indicator)) hz_fail('Unknown HMIS indicator');
        $ids = $model->getMappedDiagnosisIds($indicator);
    } else {
        foreach (explode(',', (string) ($_GET['ids'] ?? '')) as $v) {
            $v = trim($v);
            if ($v !== '' && ctype_digit($v)) $ids[] = (int) $v;
        }
    }
    $ids = array_values(array_unique($ids));
    if (!$ids) hz_fail('Choose at least one diagnosis');
    if (count($ids) > 60) hz_fail('Too many diagnoses at once (max 60)');

    $in  = implode(',', array_fill(0, count($ids), '?'));
    $dob = hz_dob_expr('p.age');
    $scopeSql = '';
    if ($scope === 'pcmi') {
        $scopeSql = "AND EXISTS (SELECT 1 FROM orders o WHERE o.client_id = dc.client_id AND DATE(o.`date`) = DATE(dc.`date`) AND o.service = 7)";
    } elseif ($scope === 'svc') {
        $scopeSql = "AND EXISTS (SELECT 1 FROM clientts cq WHERE cq.client_id = dc.client_id AND DATE(cq.`date`) = DATE(dc.`date`)
                                 AND cq.service_id = " . (int) $svc . " AND (cq.deleted IS NULL OR cq.deleted = 0))";
    }

    $cq = $dbh->prepare("
        SELECT d.id, TRIM(d.english) AS english, TRIM(d.french) AS french,
               COUNT(dc.client_id) AS total,
               SUM(CASE WHEN $dob IS NOT NULL AND DATEDIFF(dc.`date`, $dob) < 1826 AND p.sex = 1 THEN 1 ELSE 0 END) AS u5_m,
               SUM(CASE WHEN $dob IS NOT NULL AND DATEDIFF(dc.`date`, $dob) < 1826 AND p.sex = 2 THEN 1 ELSE 0 END) AS u5_f,
               SUM(CASE WHEN $dob IS NOT NULL AND DATEDIFF(dc.`date`, $dob) >= 1826 AND p.sex = 1 THEN 1 ELSE 0 END) AS o5_m,
               SUM(CASE WHEN $dob IS NOT NULL AND DATEDIFF(dc.`date`, $dob) >= 1826 AND p.sex = 2 THEN 1 ELSE 0 END) AS o5_f,
               SUM(CASE WHEN dc.client_id IS NOT NULL AND ($dob IS NULL OR p.sex NOT IN (1,2)) THEN 1 ELSE 0 END) AS unknown_age_sex
        FROM diags d
        LEFT JOIN diag_client dc
               ON dc.diag_id = d.id
              AND DATE(dc.`date`) BETWEEN ? AND ?
              AND (dc.deleted IS NULL OR dc.deleted = 0)
              $scopeSql
        LEFT JOIN patients p ON p.patient_id = dc.client_id
        WHERE d.id IN ($in)
        GROUP BY d.id, d.english, d.french
        ORDER BY total DESC, d.english ASC
    ");
    $cq->execute(array_merge([$from, $to], $ids));
    $counts = [];
    foreach ($cq->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $counts[] = [
            'id' => (int) $r['id'], 'english' => $r['english'], 'french' => $r['french'],
            'total' => (int) $r['total'],
            'u5_m' => (int) $r['u5_m'], 'u5_f' => (int) $r['u5_f'],
            'o5_m' => (int) $r['o5_m'], 'o5_f' => (int) $r['o5_f'],
            'unknown' => (int) $r['unknown_age_sex'],
        ];
    }

    $limit = 500;
    $pq = $dbh->prepare("
        SELECT DATE(dc.`date`) AS d, dc.diag_id, dc.client_id,
               TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, ''))) AS name,
               p.beneficiary, p.sex, p.age AS dob,
               DATEDIFF(dc.`date`, $dob) AS age_days
        FROM diag_client dc
        INNER JOIN patients p ON p.patient_id = dc.client_id
        WHERE dc.diag_id IN ($in)
          AND DATE(dc.`date`) BETWEEN ? AND ?
          AND (dc.deleted IS NULL OR dc.deleted = 0)
          $scopeSql
        ORDER BY dc.`date` DESC, dc.client_id DESC
        LIMIT " . ($limit + 1) . "
    ");
    $pq->execute(array_merge($ids, [$from, $to]));
    $patients = [];
    while ($r = $pq->fetch(PDO::FETCH_ASSOC)) {
        $name = trim((string) $r['name']);
        if ($name === '') $name = trim((string) $r['beneficiary']);
        if ($name === '') $name = 'Patient #' . (int) $r['client_id'];
        $patients[] = [
            'date' => $r['d'], 'diag_id' => (int) $r['diag_id'], 'client_id' => (int) $r['client_id'],
            'name' => $name, 'dob' => trim((string) $r['dob']),
            'sex' => ((int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : null)),
            'age_days' => $r['age_days'] === null ? null : (int) $r['age_days'],
        ];
    }
    $truncated = count($patients) > $limit;
    if ($truncated) array_pop($patients);

    echo json_encode([
        'status' => 'success',
        'scope' => $scope, 'service' => $scope === 'svc' ? $svc : null, 'date_from' => $from, 'date_to' => $to,
        'indicator' => $indicator !== '' ? $indicator : null,
        'rows' => $counts, 'patients' => $patients, 'truncated' => $truncated,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Report failed']);
}
