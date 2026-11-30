<?php
/* =============================================================================
   /api/complaints.php - the consultation's Chief Complaint, on Medisoft's own
   tables - exactly the rule the rest of Medisoft already uses for a complaint,
   not a new one invented for this module.
   -----------------------------------------------------------------------------
   OPD (opd/plaintes.php -> app/api/plaintes/plaintes_api.php -> PlainteModel)
   and the referral workflow (PlainteModel::recordReferralComplaint) both record
   a "plainte" the same way:

     catalogue   `plaintes` (id, plainte) - a free-text list that grows as
                 nurses type new complaints; an existing row is reused
                 case-insensitively rather than duplicated.

     record      one row in `vital_sign` per complaint, with the FIXED
                 vital_id 9 (PlainteModel: "$vital_id = 9;" - not a vital in
                 FP_VITAL_MAP on purpose, see api/vitals.php) and
                 value = plaintes.id:
                   INSERT INTO vital_sign
                     (patient_id, vital_id, value, date, service, user_id)
                   VALUES (?, 9, ?, ?, ?, ?)

     read        SELECT vs.vital_sign_id, vs.value, p.plainte
                 FROM vital_sign vs JOIN plaintes p ON p.id = vs.value
                 WHERE vs.patient_id = ? AND vs.vital_id = 9

     remove      DELETE FROM vital_sign WHERE vital_sign_id = ? ...
                 - a HARD delete. Unlike diag_client (soft `deleted` flag,
                 see api/diagnoses.php), vital_sign carries no soft-delete
                 column anywhere it is used in Medisoft, and
                 PlainteModel::deleteVitalSign() / deleteReferralComplaint()
                 both remove the row outright. Complaints follow that, not the
                 diagnosis convention.

   A visit can have more than one complaint (that is the whole reason the OPD
   widget is a multi-add list, not a single field), so this is modelled as a
   list - add / remove - the same shape as diagnoses.php, not a single-value
   replace like api/vitals.php's numeric readings.

   `service` is stamped FP_SERVICE_ID, exactly as api/vitals.php and
   api/diagnoses.php already stamp it on the rows they write, so a PF
   complaint is attributable to this module.

   Endpoints:
     GET  ?q=fam                          search the plaintes catalogue
     GET  ?patient_id=..[&date=..]        what is recorded for that client/day
     POST {patientId, date?, plainteId?, text?}   record one (existing id, or
                                                   free text - created in the
                                                   catalogue if new)
     DELETE ?id=..&patient_id=..          remove one (hard delete)
   ============================================================================= */
require __DIR__ . '/config.php';

/* Fixed by Medisoft's own PlainteModel - not a measurement, so it is
   deliberately absent from FP_VITAL_MAP in api/vitals.php. */
const FP_COMPLAINT_VITAL_ID = 9;

/* Nothing PHP prints ahead of the JSON - see api/diagnoses.php for why this
   matters (the front end can only report "Unexpected token '<'" otherwise). */
ob_start();

function cx_ok(mixed $data): never {
    if (ob_get_length() !== false) ob_clean();
    json_ok($data);
}

function cx_error(string $message, int $code = 400): never {
    if (ob_get_length() !== false) ob_clean();
    json_error($message, $code);
}

/** A catalogue row as the front end wants it. */
function cx_catalog_row(array $r): array {
    $label = trim((string)($r['plainte'] ?? ''));
    return [
        'plainteId' => (int)($r['id'] ?? 0),
        'label'     => $label !== '' ? $label : 'Complaint #' . (int)($r['id'] ?? 0),
    ];
}

try {
    $pdo    = db();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    /* ================================================================ GET === */
    if ($method === 'GET') {

        /* ---- catalogue search ---- */
        if (isset($_GET['q'])) {
            $q = trim((string)$_GET['q']);
            /* One letter matches half the catalogue and tells the nurse
               nothing; the front end waits for two as well, same as
               diagnoses.php. */
            if ((function_exists('mb_strlen') ? mb_strlen($q) : strlen($q)) < 2) {
                cx_ok(['query' => $q, 'results' => []]);
            }

            $like = '%' . $q . '%';
            /* Prefix matches first, same rationale as diagnoses.php. */
            $st = $pdo->prepare(
                "SELECT id, plainte FROM plaintes
                 WHERE plainte LIKE ?
                 ORDER BY CASE WHEN plainte LIKE ? THEN 0 ELSE 1 END, plainte
                 LIMIT 15");
            $st->execute([$like, $q . '%']);

            cx_ok(['query' => $q, 'results' => array_map('cx_catalog_row', $st->fetchAll())]);
        }

        /* ---- what is recorded for this client ---- */
        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($patientId <= 0) cx_error('patient_id or q required');
        $date = date_param('date', null);

        $sql = "SELECT vs.vital_sign_id, vs.value AS plainte_id, vs.date, p.plainte
                FROM vital_sign vs
                JOIN plaintes p ON p.id = vs.value
                WHERE vs.patient_id = ? AND vs.vital_id = ?";
        $args = [$patientId, FP_COMPLAINT_VITAL_ID];
        if ($date !== null) { $sql .= ' AND vs.date = ?'; $args[] = $date; }
        $sql .= ' ORDER BY vs.vital_sign_id ASC';

        $st = $pdo->prepare($sql);
        $st->execute($args);

        $rows = [];
        foreach ($st as $r) {
            $label = trim((string)($r['plainte'] ?? ''));
            $rows[] = [
                'id'        => (int)$r['vital_sign_id'],   /* what DELETE takes */
                'plainteId' => (int)$r['plainte_id'],
                'label'     => $label !== '' ? $label : 'Unknown complaint',
                'date'      => $r['date'],
            ];
        }
        cx_ok(['patientId' => $patientId, 'date' => $date, 'rows' => $rows]);
    }

    /* =============================================================== POST === */
    if ($method === 'POST') {
        $b         = request_body();
        $patientId = (int)($b['patientId'] ?? 0);
        if ($patientId <= 0) cx_error('patientId required');

        $date = trim((string)($b['date'] ?? ''));
        if ($date === '') $date = date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) cx_error('Bad date format, expected YYYY-MM-DD');

        $st = $pdo->prepare('SELECT patient_id FROM patients WHERE patient_id = ? LIMIT 1');
        $st->execute([$patientId]);
        if (!$st->fetchColumn()) cx_error('Unknown patient', 404);

        $plainteId = (int)($b['plainteId'] ?? 0);
        $text      = trim((string)($b['text'] ?? ''));

        $pdo->beginTransaction();
        try {
            if ($plainteId > 0) {
                /* Picked from the search results: must exist in the catalogue. */
                $st = $pdo->prepare('SELECT id, plainte FROM plaintes WHERE id = ? LIMIT 1');
                $st->execute([$plainteId]);
                $cat = $st->fetch();
                if (!$cat) { $pdo->rollBack(); cx_error('Unknown complaint', 404); }
            } else {
                /* Typed free text: reuse an existing catalogue entry
                   case-insensitively, or create one - PlainteModel's
                   createPlaintesIfNotExists() rule. */
                if ($text === '') { $pdo->rollBack(); cx_error('Select or type a complaint'); }
                if ((function_exists('mb_strlen') ? mb_strlen($text) : strlen($text)) > 500) {
                    $pdo->rollBack(); cx_error('Complaint text is too long (500 characters max)');
                }
                $st = $pdo->prepare('SELECT id, plainte FROM plaintes WHERE LOWER(plainte) = LOWER(?) LIMIT 1');
                $st->execute([$text]);
                $cat = $st->fetch();
                if (!$cat) {
                    $ins = $pdo->prepare('INSERT INTO plaintes (plainte) VALUES (?)');
                    $ins->execute([$text]);
                    $cat = ['id' => (int)$pdo->lastInsertId(), 'plainte' => $text];
                }
            }
            $plainteId = (int)$cat['id'];

            /* Same complaint recorded twice the same day is a double-click,
               not a second clinical statement - same rule diagnoses.php
               applies to diag_client. */
            $dup = $pdo->prepare(
                'SELECT vital_sign_id FROM vital_sign
                 WHERE patient_id = ? AND vital_id = ? AND date = ? AND value = ?
                 LIMIT 1');
            $dup->execute([$patientId, FP_COMPLAINT_VITAL_ID, $date, $plainteId]);
            $existingId = $dup->fetchColumn();
            if ($existingId) {
                $pdo->commit();
                cx_ok([
                    'id' => (int)$existingId, 'plainteId' => $plainteId,
                    'label' => $cat['plainte'], 'date' => $date, 'created' => false,
                ]);
            }

            $ins = $pdo->prepare(
                'INSERT INTO vital_sign (patient_id, vital_id, value, date, service, user_id)
                 VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([$patientId, FP_COMPLAINT_VITAL_ID, $plainteId, $date, FP_SERVICE_ID, current_provider_id()]);
            $newId = (int)$pdo->lastInsertId();

            $pdo->commit();

            cx_ok([
                'id' => $newId, 'plainteId' => $plainteId,
                'label' => $cat['plainte'], 'date' => $date, 'created' => true,
            ]);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    /* ============================================================= DELETE === */
    if ($method === 'DELETE') {
        $id        = (int)($_GET['id'] ?? 0);
        $patientId = (int)($_GET['patient_id'] ?? 0);
        if ($id <= 0 || $patientId <= 0) cx_error('id and patient_id required');

        /* Hard delete, scoped to the patient AND the complaint vital, so a
           wrong id can neither void another client's row nor a reading from a
           different vital. Medisoft's own PlainteModel never soft-deletes
           these - see the file header. */
        $del = $pdo->prepare(
            'DELETE FROM vital_sign
             WHERE vital_sign_id = ? AND patient_id = ? AND vital_id = ?');
        $del->execute([$id, $patientId, FP_COMPLAINT_VITAL_ID]);

        cx_ok(['id' => $id, 'patientId' => $patientId, 'removed' => $del->rowCount()]);
    }

    cx_error('Method not allowed', 405);

} catch (Throwable $e) {
    error_log('[fp/complaints] ' . $e->getMessage());
    cx_error('Complaint lookup failed: ' . $e->getMessage(), 500);
}
