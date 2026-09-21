<?php
/* =============================================================================
   /api/clients.php (integrated mode)
   GET                    - FP register: patients JOIN fp_enrollments
   GET ?any=1             - search ALL Medisoft patients (for the enroll flow)
   GET ?patient_id=..     - one patient (host row + enrollment if any)
   GET ?upid=..           - one patient by UPID
   POST {patientId, ...}  - enroll an existing patient into FP (fp_enrollments)
   Patient CREATION stays at reception (homex.php) - never here.
   ============================================================================= */
require __DIR__ . '/config.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

/* "District, Sector, Cell" - the granularity a nurse reads in a list. Empty
   levels are dropped rather than leaving stray commas; null when the host has
   no residence for the patient at all. */
function residence_line(array $r): ?string {
    $parts = array_filter(array_map(
        fn($k) => trim((string)($r[$k] ?? '')),
        ['res_district', 'res_sector', 'res_cell']
    ), fn($v) => $v !== '');
    return $parts ? implode(', ', $parts) : null;
}

/* Status is derived, never read raw - see fp_enrollment_status() in config.php. */
function client_row(array $r): array {
    return [
        'patientId'   => (int)$r['patient_id'],
        'id'          => $r['upid'] ?: ('PID-' . $r['patient_id']),
        'upid'        => $r['upid'] ?: null,
        'name'        => patient_name($r),
        'age'         => age_int($r['raw_age']),
        'sex'         => map_sex($r['raw_sex']),
        'phone'       => $r['tel'],
        /* Residence, resolved the way the host itself resolves it: patients
           stores numeric ids into districts_client / sectors_client /
           cells_client / villages. patients.department_aff is NOT an address
           (it holds short codes like "HZ"); it used to be shown here and made
           the Address column and the list's address search meaningless. */
        'address'     => residence_line($r),
        'residence'   => [
            'province' => trim((string)($r['res_province'] ?? '')) ?: null,
            'district' => trim((string)($r['res_district'] ?? '')) ?: null,
            'sector'   => trim((string)($r['res_sector']   ?? '')) ?: null,
            'cell'     => trim((string)($r['res_cell']     ?? '')) ?: null,
            'village'  => trim((string)($r['res_village']  ?? '')) ?: null,
        ],
        'departmentAff' => trim((string)($r['department_aff'] ?? '')) ?: null,
        'method'      => $r['current_method'] ?? null,
        'methodLabel' => $r['current_method_label'] ?? null,
        'status'      => isset($r['enr_status'])
                            ? fp_enrollment_status($r['enr_status'], $r['next_visit'] ?? null)
                            : null,
        'storedStatus' => $r['enr_status'] ?? null,
        'enrolled'    => $r['enrolled_date'] ?? null,
        'lastVisit'   => $r['last_visit'] ?? null,
        'nextVisit'   => $r['next_visit'] ?? null,
        'educationLevel' => $r['education_level'] ?? null,
        'profession'  => $r['profession'] ?? null,
        'maritalStatus' => $r['marital_status'] ?? null,
        'catchment'   => $r['catchment_area'] ?? null,
    ];
}

const CLIENT_SELECT =
    "SELECT p.patient_id, p.given_name, p.family_name, p.beneficiary,
            p.age AS raw_age, p.sex AS raw_sex, p.tel, p.department_aff,
            up.upid,
            e.current_method, e.current_method_label, e.status AS enr_status,
            e.enrolled_date, e.last_visit, e.next_visit,
            e.education_level, e.profession, e.marital_status, e.catchment_area,
            dc.district AS res_district, pr.province AS res_province,
            sc.sector   AS res_sector,   cc.cell     AS res_cell,
            vg.village  AS res_village
     FROM patients p
     LEFT JOIN upid_patients up ON up.patient_id = p.patient_id
     LEFT JOIN districts_client dc ON dc.district_id = p.district
     LEFT JOIN provinces pr        ON pr.province_id = dc.province_id
     LEFT JOIN sectors_client sc   ON sc.sector_id   = p.sector
     LEFT JOIN cells_client cc     ON cc.cell_id     = p.cellule
     LEFT JOIN villages vg         ON vg.village_id  = p.village
     %s JOIN fp_enrollments e ON e.patient_id = p.patient_id";

if ($method === 'GET') {

    if (!empty($_GET['patient_id'])) {
        $st = db()->prepare(sprintf(CLIENT_SELECT, 'LEFT') . " WHERE p.patient_id = ? LIMIT 1");
        $st->execute([(int)$_GET['patient_id']]);
        $row = $st->fetch();
        $row ? json_ok(client_row($row)) : json_error('Patient not found', 404);
    }

    if (!empty($_GET['upid'])) {
        $st = db()->prepare(sprintf(CLIENT_SELECT, 'LEFT') . " WHERE up.upid = ? LIMIT 1");
        $st->execute([$_GET['upid']]);
        $row = $st->fetch();
        $row ? json_ok(client_row($row)) : json_error('Patient not found', 404);
    }

    $any = ($_GET['any'] ?? '') === '1';
    $where = []; $args = [];
    if (!empty($_GET['q'])) {
        $where[] = "(p.given_name LIKE ? OR p.family_name LIKE ? OR p.beneficiary LIKE ?
                     OR p.tel LIKE ? OR up.upid LIKE ?)";
        $like = '%' . $_GET['q'] . '%';
        array_push($args, $like, $like, $like, $like, $like);
    }
    if (!empty($_GET['method']) && !$any) { $where[] = "e.current_method = ?"; $args[] = $_GET['method']; }
    /* Status filter. 'Overdue' is derived (see enrollment_status), so it has no
       column to match - translate it into the same date predicate here, or the
       API would answer "none" for a status the list happily displays. */
    if (!empty($_GET['status']) && !$any) {
        if ($_GET['status'] === 'Overdue') {
            $where[] = "e.status <> 'Discharged' AND e.next_visit IS NOT NULL
                        AND e.next_visit > '1970-01-01' AND e.next_visit < CURDATE()";
        } elseif ($_GET['status'] === 'Active') {
            $where[] = "e.status <> 'Discharged'
                        AND (e.next_visit IS NULL OR e.next_visit <= '1970-01-01' OR e.next_visit >= CURDATE())";
        } else {
            $where[] = "e.status = ?";
            $args[] = $_GET['status'];
        }
    }

    $limit  = min(200, max(1, (int)($_GET['limit'] ?? 50)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

    $sql = sprintf(CLIENT_SELECT, $any ? 'LEFT' : 'INNER')
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " ORDER BY p.family_name, p.given_name LIMIT $limit OFFSET $offset";
    $st = db()->prepare($sql);
    $st->execute($args);
    json_ok(array_map('client_row', $st->fetchAll()));
}

if ($method === 'POST') {
    $b = request_body();
    $patientId = (int)($b['patientId'] ?? 0);
    if ($patientId <= 0) json_error('patientId required');

    /* the patient must exist in the host register */
    $st = db()->prepare("SELECT patient_id FROM patients WHERE patient_id = ?");
    $st->execute([$patientId]);
    if (!$st->fetchColumn()) json_error('Unknown patient_id - register the patient at reception first', 404);

    $st = db()->prepare("SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    $upid = $st->fetchColumn() ?: null;

    db()->prepare(
        "INSERT INTO fp_enrollments
            (patient_id, upid, education_level, profession, marital_status, catchment_area,
             status, enrolled_date)
         VALUES (?,?,?,?,?,?, 'Active', CURDATE())
         ON DUPLICATE KEY UPDATE
            education_level = COALESCE(VALUES(education_level), education_level),
            profession      = COALESCE(VALUES(profession), profession),
            marital_status  = COALESCE(VALUES(marital_status), marital_status),
            catchment_area  = COALESCE(VALUES(catchment_area), catchment_area)")
        ->execute([
            $patientId, $upid,
            $b['educationLevel'] ?? null, $b['profession'] ?? null,
            $b['maritalStatus'] ?? null, $b['catchment'] ?? null,
        ]);

    json_ok(['patientId' => $patientId, 'upid' => $upid, 'enrolled' => true]);
}

json_error('Method not allowed', 405);
