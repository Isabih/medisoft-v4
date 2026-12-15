<?php
// Patient search API. Read-only lookup across the register with each patient's last visit in the given service.

header('Content-Type: application/json');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
session_write_close();
require_once __DIR__ . '/../../link.php';       // supplies $dbh (PDO); never hardcode the database
require_once __DIR__ . '/hz_clinical.php';      // hz_group() / hz_age_days(), shared with worklist.php

$q       = trim((string) ($_GET['q'] ?? ''));
$service = isset($_GET['service']) ? (int) $_GET['service'] : 7;
$date    = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$limit   = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 25;

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $date = date('Y-m-d');

if (mb_strlen($q) < 2) {
    echo json_encode(['status' => 'success', 'q' => $q, 'rows' => [], 'truncated' => false, 'short' => true]);
    exit;
}


try {
    $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $q) . '%';
    $asId = ctype_digit($q) ? (int) $q : -1;
    $idFilters = '';
    if (ctype_digit($q)) {
        $idFilters = "
           OR CAST(p.patient_id AS CHAR) LIKE :patient_id_prefix
           OR EXISTS (
               SELECT 1
               FROM clientts search_visit
               WHERE search_visit.client_id = p.patient_id
                 AND CAST(search_visit.client_id AS CHAR) LIKE :client_id_prefix
           )";
    }

    $st = $dbh->prepare("
        SELECT p.patient_id,
               TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, ''))) AS name,
               p.beneficiary, p.age AS dob, p.sex, p.tel,
               u.upid
        FROM patients p
        LEFT JOIN upid_patients u ON u.patient_id = p.patient_id
        WHERE p.patient_id = :pid
           OR u.upid LIKE :l1
           OR p.given_name LIKE :l2
           OR p.family_name LIKE :l3
           OR p.beneficiary LIKE :l4
           OR TRIM(CONCAT(COALESCE(p.given_name, ''), ' ', COALESCE(p.family_name, ''))) LIKE :l5
           $idFilters
        ORDER BY (p.patient_id = :pid2) DESC, p.patient_id DESC
        LIMIT :lim
    ");
    $st->bindValue(':pid',  $asId, PDO::PARAM_INT);
    $st->bindValue(':pid2', $asId, PDO::PARAM_INT);
    foreach (['l1', 'l2', 'l3', 'l4', 'l5'] as $k) $st->bindValue(':' . $k, $like, PDO::PARAM_STR);
    if (ctype_digit($q)) {
        $idPrefix = $q . '%';
        $st->bindValue(':patient_id_prefix', $idPrefix, PDO::PARAM_STR);
        $st->bindValue(':client_id_prefix', $idPrefix, PDO::PARAM_STR);
    }
    $st->bindValue(':lim', $limit + 1, PDO::PARAM_INT);   // one extra: is there more?
    $st->execute();
    $found = $st->fetchAll(PDO::FETCH_ASSOC);

    $truncated = count($found) > $limit;
    if ($truncated) array_pop($found);

    $ids = [];
    foreach ($found as $r) $ids[] = (int) $r['patient_id'];
    $ids = array_values(array_unique($ids));

    $last = [];
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $vq = $dbh->prepare("
            SELECT client_id, MAX(DATE(`date`)) AS last_visit, MIN(DATE(`date`)) AS first_visit,
                   COUNT(DISTINCT DATE(`date`)) AS visits,
                   SUM(CASE WHEN DATE(`date`) = ? THEN 1 ELSE 0 END) AS today
            FROM clientts
            WHERE client_id IN ($in) AND service_id = ? AND `date` > '1970-01-01'
              AND (deleted IS NULL OR deleted = 0)
            GROUP BY client_id
        ");
        $vq->execute(array_merge([$date], $ids, [$service]));
        while ($r = $vq->fetch(PDO::FETCH_ASSOC)) {
            $last[(int) $r['client_id']] = [
                'last_visit'  => $r['last_visit'],
                'first_visit' => $r['first_visit'],
                'visits'      => (int) $r['visits'],
                'today'      => (int) $r['today'] > 0,
            ];
        }
    }

    $out = [];
    foreach ($found as $r) {
        $cid  = (int) $r['patient_id'];
        $days = hz_age_days($r['dob'], $date);
        $name = trim((string) $r['beneficiary']);
        if ($name === '') $name = trim((string) $r['name']);
        if ($name === '') $name = 'Patient #' . $cid;
        $seen = $last[$cid] ?? null;

        $out[] = [
            'client_id'  => $cid,
            'patient_id' => $cid,
            'name'       => $name,
            'beneficiary'=> trim((string) $r['beneficiary']),
            'upid'       => $r['upid'] ?: null,
            'tel'        => $r['tel'] ?: null,
            'sex'        => ((int) $r['sex'] === 1 ? 'M' : ((int) $r['sex'] === 2 ? 'F' : null)),
            'age_days'   => $days,
            'group'      => hz_queue_group($r['dob'], $date, $service),
            'last_visit'  => $seen ? $seen['last_visit'] : null,   // null = never seen in this service
            'first_visit' => $seen ? $seen['first_visit'] : null,
            'visits'      => $seen ? $seen['visits'] : 0,
            'in_queue'   => $seen ? $seen['today'] : false,       // already on the open date's list
        ];
    }

    usort($out, function ($a, $b) use ($service) {
        $seen = ($b['last_visit'] !== null) - ($a['last_visit'] !== null);
        if ($seen) return $seen;
        /* the PCIME search floats under-5s up; an adult queue should not */
        if ((int) $service === 7) {
            $kid = (($b['age_days'] !== null && $b['age_days'] < 1825) ? 1 : 0)
                 - (($a['age_days'] !== null && $a['age_days'] < 1825) ? 1 : 0);
            if ($kid) return $kid;
        }
        if ($a['last_visit'] !== $b['last_visit']) return strcmp((string) $b['last_visit'], (string) $a['last_visit']);
        return $b['client_id'] - $a['client_id'];
    });

    echo json_encode(['status' => 'success', 'q' => $q, 'rows' => $out, 'truncated' => $truncated]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Search failed']);
}
