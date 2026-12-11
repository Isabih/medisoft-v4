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
/* The partner columns arrive with migration 005, so they cannot be part of
   CLIENT_SELECT - a centre that has not run it yet would get "Unknown column"
   and lose the whole client lookup over a field most clients do not use. They
   are read separately, only when they exist, and merged in.

   `partnerColumns:false` in the reply is how the UI knows to say "run
   migration 005" instead of silently showing an empty partner panel. */
const FP_PARTNER_COLUMNS = ['partner_name' => 'partnerName',
                            'partner_dob'   => 'partnerDob',
                            'partner_phone' => 'partnerPhone'];

/* migration 006, checked SEPARATELY from the three above. A centre that has run
   005 but not 006 must keep saving partner details - gating them on the same
   flag would turn a partially-applied upgrade into a silent regression. */
const FP_ACCOMPANIED_COLUMN = 'accompanied_by';

/* migration 007 - the two answers that open the consultation. Checked as their
   own group, for the same reason 006 is separate from 005: a half-applied
   upgrade must never stop the parts that already work. */
const FP_PATHWAY_COLUMNS = ['consult_type' => 'consultType',
                            'pathway'      => 'pathway'];

function fp_partner_columns_exist(): bool {
    foreach (array_keys(FP_PARTNER_COLUMNS) as $c) {
        if (!fp_table_has_column('fp_enrollments', $c)) return false;
    }
    return true;
}

function fp_accompanied_column_exists(): bool {
    return fp_table_has_column('fp_enrollments', FP_ACCOMPANIED_COLUMN);
}

/* Migration 015 - the rest of the method decision. Keyed by payload name so
   the read-back map and the write map are the same structure. */
const FP_PLAN_COLUMNS = ['method_offered'       => 'methodOffered',
                         'method_offered_label' => 'methodOfferedLabel',
                         'method_init_date'     => 'methodInitDate',
                         'method_period'        => 'methodPeriod',
                         'caution_note'         => 'cautionNote',
                         'eligible_methods'     => 'eligibleMethods'];

function fp_plan_columns_exist(): bool {
    foreach (array_keys(FP_PLAN_COLUMNS) as $c) {
        if (!fp_table_has_column('fp_enrollments', $c)) return false;
    }
    return true;
}

function fp_pathway_columns_exist(): bool {
    foreach (array_keys(FP_PATHWAY_COLUMNS) as $c) {
        if (!fp_table_has_column('fp_enrollments', $c)) return false;
    }
    return true;
}

/** Merge the partner details into a client row, when the columns are there. */
function with_partner(array $out, int $patientId): array {
    $out['partnerColumns']    = fp_partner_columns_exist();
    $out['accompaniedColumn'] = fp_accompanied_column_exists();
    $out['pathwayColumns']    = fp_pathway_columns_exist();

    $map = $out['partnerColumns'] ? FP_PARTNER_COLUMNS : [];
    if ($out['accompaniedColumn']) $map[FP_ACCOMPANIED_COLUMN] = 'accompaniedBy';
    if ($out['pathwayColumns'])    $map += FP_PATHWAY_COLUMNS;
    $out['planColumns'] = fp_plan_columns_exist();
    if ($out['planColumns'])       $map += FP_PLAN_COLUMNS;
    /* 7 Dec 2026: Client category (New User / New Accepter / Active User), filed with the plan. */
    $out['userCategoryColumn'] = fp_table_has_column('fp_enrollments', 'user_category');
    if ($out['userCategoryColumn']) $map['user_category'] = 'userCategory';
    if (!$map) return $out;

    $st = db()->prepare('SELECT ' . implode(', ', array_keys($map)) .
                        ' FROM fp_enrollments WHERE patient_id = ? LIMIT 1');
    $st->execute([$patientId]);
    $r = $st->fetch() ?: [];
    foreach ($map as $col => $key) {
        $v = trim((string)($r[$col] ?? ''));
        $out[$key] = $v !== '' ? $v : null;
    }
    /* 7 Dec 2026: the form's method selects use the matrix keys (pp, inj, imp ...), but the record keeps the
       canonical family (pill, inject ...), which cannot tell Combined from Progestin-only pills. The stored LABEL
       can ("Progestin-only Pills", "Implants - Jadelle"), so the exact keys are read back from it and the form can
       show the saved choice again. */
    [$out['methodKey'], $out['methodProduct']] = fp_matrix_from_label($out['methodLabel'] ?? null);
    [$out['methodOfferedKey']] = fp_matrix_from_label($out['methodOfferedLabel'] ?? null);
    return $out;
}

/** "Implants - Jadelle" -> ['imp', 'jadelle']; unknown -> [null, null]. */
function fp_matrix_from_label(?string $label): array {
    $label = trim((string)$label);
    if ($label === '') return [null, null];
    foreach (FP_MATRIX_LABELS as $key => $name) {
        if (strcasecmp($label, $name) === 0) return [$key, null];
        if (stripos($label, $name . ' - ') === 0) {
            $prod = trim(substr($label, strlen($name) + 3));
            foreach ((FP_METHOD_PRODUCTS[$key] ?? []) as $pk => $pn) {
                if (strcasecmp($prod, $pn) === 0) return [$key, $pk];
            }
            return [$key, null];
        }
    }
    return [null, null];
}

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
        $row ? json_ok(with_partner(client_row($row), (int)$row['patient_id']))
             : json_error('Patient not found', 404);
    }

    if (!empty($_GET['upid'])) {
        $st = db()->prepare(sprintf(CLIENT_SELECT, 'LEFT') . " WHERE up.upid = ? LIMIT 1");
        $st->execute([$_GET['upid']]);
        $row = $st->fetch();
        $row ? json_ok(with_partner(client_row($row), (int)$row['patient_id']))
             : json_error('Patient not found', 404);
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

    /* 11 Dec 2026: was capped at 200 - the All Clients chip would have stopped at 200 */
    $limit  = min(5000, max(1, (int)($_GET['limit'] ?? 50)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));

/* An fp_enrollments row with enrolled_date IS NULL is NOT an enrolment: it is a
   details-only row created by the consultation's PATCH so a client's education
   level, profession, marital status and catchment are kept the moment they are
   chosen, before she has been enrolled into the FP register. She becomes a real
   register entry when a completed consultation stamps enrolled_date.
   Every count and list OF THE REGISTER must therefore exclude these rows, or
   touching a dropdown would inflate the active-client figure. (HMIS is already
   safe: its queries require current_method IS NOT NULL AND enrolled_date <= ?.) */
    if (!$any) { $where[] = 'e.enrolled_date IS NOT NULL'; }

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

/* -----------------------------------------------------------------------------
   PATCH {patientId, educationLevel?, profession?, maritalStatus?, catchment?}
   -----------------------------------------------------------------------------
   The consultation files these four the moment the nurse picks them, instead of
   holding them until "Complete Consultation" - they are standing facts about the
   client, not about the visit, and a consultation abandoned halfway used to keep
   none of them.

   UPDATE ONLY, never INSERT: choosing an education level must not enrol a woman
   into the FP register as a side effect. A client with no enrollment row answers
   enrolled:false, and the values still ride along with the completed
   consultation save (api/consultations.php), which remains the authority.

   A blank is "not answered", never an erase: only non-empty values are written,
   so clearing a select does not wipe what the register already knows.
   ---------------------------------------------------------------------------- */
if ($method === 'PATCH') {
    $b = request_body();
    $patientId = (int)($b['patientId'] ?? 0);
    if ($patientId <= 0) json_error('patientId required');

    /* payload key => fp_enrollments column */
    $EDITABLE = [
        'educationLevel' => 'education_level',
        'profession'     => 'profession',
        'maritalStatus'  => 'marital_status',
        'catchment'      => 'catchment_area',
    ];

    /* column => value, so the UPDATE and the INSERT below are built from one
       structure. (This used to be two parallel arrays whose indexes had to line
       up; adding a column that writes NULL - clearing the method - broke that
       assumption silently, which is exactly the kind of bug parallel arrays
       exist to cause.) */
    $fields = [];
    foreach ($EDITABLE as $key => $col) {
        if (!array_key_exists($key, $b)) continue;
        $value = trim((string)$b[$key]);
        if ($value === '') continue;
        $fields[$col] = $value;
    }

    /* ---- the method, filed the moment it is chosen -------------------------
       The method decision used to reach the database only when "Complete
       Consultation" was pressed, so a client could sit with Injectables /
       Depo-Provera on screen while her record said "None recorded" - and a
       consultation interrupted before the end kept none of it.

       `methodKey` is the eligibility-matrix key the select holds (inj, cu, ...),
       translated here through the same maps consultations.php uses, so the two
       write paths can never disagree. An unknown key writes nothing rather than
       risking the fp_methods foreign key.

       An EMPTY methodKey is meaningful - the nurse cleared the select - and
       blanks the stored method, which is why it is not filtered out like the
       details above. */
    /* ---- the permanent method planned --------------------------------------
       "Method offered" on the permanent branch names WHICH permanent method -
       tubal ligation or vasectomy. Both map to the canonical family 'perm', so
       the family alone loses the distinction; the label column is exactly where
       that distinction belongs, and it is what the register, the FP list and
       the appointment book display.

       Only the two answers the select offers are accepted: anything else would
       be a value this form cannot have produced. */
    if (array_key_exists('permMethod', $b)) {
        $pm = trim((string)$b['permMethod']);
        if ($pm === '') {
            /* Cleared - drop back to the family with no refinement rather than
               leaving a label that contradicts an empty select. */
            $fields['current_method_label'] = null;
        } elseif ($pm === 'Tubal ligation' || $pm === 'Vasectomy') {
            $fields['current_method']       = 'perm';
            $fields['current_method_label'] = $pm;
        }
    }

    if (array_key_exists('methodKey', $b)) {
        $raw   = trim((string)$b['methodKey']);
        $canon = fp_canonical_method($raw);
        if ($raw === '') {
            $fields['current_method'] = null;
            $fields['current_method_label'] = null;
        } elseif ($canon !== null) {
            $fields['current_method'] = $canon;
            $fields['current_method_label'] = fp_method_label($raw, $b['product'] ?? null);
        }
    }

    /* ---- partner details ---------------------------------------------------
       Standing facts about the household - the same man at the next visit - so
       they belong on the enrollment beside marital_status, not re-typed into
       every consultation. Filed as soon as they are entered, like the four
       standing details and the method.

       Skipped entirely when migration 005 has not run: a centre without the
       columns is still a working installation, and writing them blindly would
       throw "Unknown column" and take education level and profession down with
       it. `partnerColumns` in the reply tells the UI which of the two it is. */
    $partnerReady     = fp_partner_columns_exist();
    $accompaniedReady = fp_accompanied_column_exists();
    $PARTNER_IN = [];
    if ($partnerReady) {
        $PARTNER_IN += ['partnerName'  => 'partner_name',
                        'partnerDob'   => 'partner_dob',
                        'partnerPhone' => 'partner_phone'];
    }
    if ($accompaniedReady) $PARTNER_IN['accompaniedBy'] = 'accompanied_by';
    $pathwayReady = fp_pathway_columns_exist();
    if ($pathwayReady) {
        $PARTNER_IN += ['consultType' => 'consult_type', 'pathway' => 'pathway'];
    }
    /* The rest of the method plan (migration 015), plus the first appointment -
       which needs no migration, because fp_enrollments.next_visit already IS
       the client's next appointment and drives the worklist, the Overdue
       status and the appointment book. This form simply never wrote it. */
    $planReady = fp_plan_columns_exist();
    if ($planReady) $PARTNER_IN += array_flip(FP_PLAN_COLUMNS);
    $PARTNER_IN['nextVisit'] = 'next_visit';
    /* 7 Dec 2026: Client category, saved as soon as it is picked (db/migrations/2026_12_07_fp_user_category.sql). */
    if (fp_table_has_column('fp_enrollments', 'user_category')) $PARTNER_IN['userCategory'] = 'user_category';
    {
        foreach ($PARTNER_IN as $key => $col) {
            if (!array_key_exists($key, $b)) continue;
            $v = trim((string)$b[$key]);
            if ($v === '') {
                /* An empty field means "no partner recorded" / "not answered",
                   not "leave what was there" - the client may have come alone
                   this time. NULL is a real third state here. */
                $fields[$col] = null;
                /* The label is derived from the key, so it has to go with it -
                   otherwise an empty select would sit beside a stored label. */
                if ($col === 'method_offered') $fields['method_offered_label'] = null;
            } elseif ($col === 'partner_dob') {
                /* A DATE column: anything that is not Y-m-d is ignored rather
                   than stored as 0000-00-00 by a lenient MySQL. */
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $fields[$col] = $v;
            } elseif ($col === 'accompanied_by') {
                /* ENUM('Yes','No') - anything else would be silently coerced to
                   '' by MySQL, which is neither answer. */
                if ($v === 'Yes' || $v === 'No') $fields[$col] = $v;
            } elseif ($col === 'pathway') {
                /* ENUM('reversible','permanent'), the same two values
                   consultations.php writes on completion. */
                if ($v === 'reversible' || $v === 'permanent') $fields[$col] = $v;
            } elseif ($col === 'method_init_date' || $col === 'next_visit') {
                /* DATE columns - anything not Y-m-d is ignored rather than
                   stored as 0000-00-00 by a lenient MySQL. */
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $fields[$col] = $v;
            } elseif ($col === 'method_offered') {
                /* The matrix key, put through the same map consultations.php
                   uses, so the two write paths can never disagree. The label is
                   derived here rather than trusted from the browser. */
                $canon = fp_canonical_method($v);
                if ($canon !== null) {
                    $fields['method_offered']       = $canon;
                    $fields['method_offered_label'] = fp_method_label($v, null);
                }
            } elseif ($col === 'user_category') {
                /* the same three values consultations.php accepts on completion */
                if (in_array($v, ['new_user', 'new_accepter', 'active_user'], true)) $fields[$col] = $v;
            } elseif ($col === 'method_offered_label') {
                /* Derived from method_offered above - never taken from the
                   request, or the label could contradict the key. */
                continue;
            } else {
                $fields[$col] = $v;
            }
        }
    }

    /* Nothing to write. Distinguish the two reasons, because they need
       different things from the reader: a request that carried ONLY partner
       fields on a database without the columns is not "no details supplied" -
       it is a pending migration, and saying so is the difference between the
       nurse re-typing hopelessly and someone running migrate.php. */
    if (!$fields) {
        $sentOnlyPartner =
            (!$partnerReady && (array_key_exists('partnerName', $b) ||
                                array_key_exists('partnerDob', $b) ||
                                array_key_exists('partnerPhone', $b)))
            || (!$accompaniedReady && array_key_exists('accompaniedBy', $b))
            || (!$pathwayReady && (array_key_exists('consultType', $b) ||
                                   array_key_exists('pathway', $b)))
            || (!$planReady && (array_key_exists('methodOffered', $b) ||
                                array_key_exists('methodInitDate', $b) ||
                                array_key_exists('methodPeriod', $b) ||
                                array_key_exists('cautionNote', $b) ||
                                array_key_exists('eligibleMethods', $b)));
        if ($sentOnlyPartner) {
            /* Name the migration that is actually missing. "Run 005/006" sent
               to someone whose gap is 015 is worse than no message. */
            $need = [];
            if (!$partnerReady || !$accompaniedReady) $need[] = '005/006';
            if (!$pathwayReady) $need[] = '007';
            if (!$planReady)    $need[] = '015';
            json_error('Those details cannot be stored yet: this database has not run migration '
                     . implode(' and ', $need) . ' (db/migrate.php?action=up). '
                     . 'Nothing else was sent to save.', 422);
        }
        json_error('No client details supplied', 422);
    }

    /* The client must exist in the host register - this endpoint stores details
       ABOUT a patient, it does not invent one. */
    $st = db()->prepare("SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    if (!$st->fetchColumn()) json_error('Unknown patient_id', 404);

    $st = db()->prepare("SELECT id FROM fp_enrollments WHERE patient_id = ? LIMIT 1");
    $st->execute([$patientId]);
    $existing = $st->fetchColumn();

    if ($existing) {
        $sets = array_map(fn ($c) => "$c = ?", array_keys($fields));
        $args = array_values($fields);
        $args[] = $patientId;
        db()->prepare('UPDATE fp_enrollments SET ' . implode(', ', $sets) . ' WHERE patient_id = ?')
            ->execute($args);
        $created = false;
    } else {
        /* Create the row so the details are kept now, but WITHOUT enrolled_date:
           see the note above - a details-only row is not a register entry, and
           the completed consultation is what stamps enrolled_date. Every count
           and list of the register filters on enrolled_date IS NOT NULL, so a
           method filed here cannot inflate the dashboard or HMIS. */
        $st = db()->prepare("SELECT upid FROM upid_patients WHERE patient_id = ? LIMIT 1");
        $st->execute([$patientId]);
        $upid = $st->fetchColumn() ?: null;

        $cols = array_merge(['patient_id', 'upid'], array_keys($fields));
        $vals = array_merge([$patientId, $upid], array_values($fields));
        $place = implode(',', array_fill(0, count($cols), '?'));
        db()->prepare('INSERT INTO fp_enrollments (' . implode(',', $cols) . ') VALUES (' . $place . ')')
            ->execute($vals);
        $created = true;
    }

    json_ok([
        'patientId'   => $patientId,
        'created'     => $created,
        'enrolled'    => false !== $existing,
        'updated'     => count($fields),
        'fields'      => array_keys($fields),
        'methodLabel' => $fields['current_method_label'] ?? null,
        'partnerColumns'    => $partnerReady,
        'accompaniedColumn' => $accompaniedReady,
        'pathwayColumns'    => $pathwayReady,
    ]);
}

json_error('Method not allowed', 405);
