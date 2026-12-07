<?php
/* =============================================================================
   /api/hiv-status.php?patient_id=N
   HIV care status of ONE shared patient - feeds the eligibility matrix row
   C13 "HIV+" on the consultation page.

   The FP forms capture no HIV field, so the answer is established by crossing
   the shared patient with the HIV Care module's register (hiv_patients), the
   same two linkage paths as the HIV positive FP clients report:

     A. hiv_patients.medisoft_patient_id = patients.patient_id
     B. hiv_patients.national_id = patients.nida   (collation-pinned both sides)

   WHAT THIS ENDPOINT CAN AND CANNOT SAY
   ---------------------------------------
   A match means the client is HIV positive and in (or once in) HIV care - the
   matrix row can be auto-answered "Y". NO match does NOT mean HIV negative:
   the client may never have been tested, may test positive tomorrow, or may
   be in care elsewhere. `found:false` therefore carries no clinical verdict
   and the matrix row must stay for the nurse to answer, never auto "N".
   ============================================================================= */
require __DIR__ . '/config.php';
require_method('GET');

$pid = (int) ($_GET['patient_id'] ?? 0);
if ($pid <= 0) json_error('patient_id is required', 422);

$pdo = db();

try {
    $st = $pdo->prepare("SELECT hp.patient_code AS hiv_code, hp.full_name AS hiv_name,
                                hp.regimen, hp.regimen_line, hp.art_start_date,
                                hp.enrollment_date, hp.status, hp.phone,
                                hp.medisoft_patient_id,
                                p.nida
                         FROM patients p
                         LEFT JOIN hiv_patients hp
                             ON hp.medisoft_patient_id = p.patient_id
                             OR (hp.national_id COLLATE utf8mb4_unicode_ci = p.nida COLLATE utf8mb4_unicode_ci
                                 AND p.nida IS NOT NULL AND p.nida <> '')
                         WHERE p.patient_id = ?
                         LIMIT 1");
    $st->execute([$pid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    json_error('Could not read the HIV care register: ' . $e->getMessage(), 500);
}

if (!$row || !$row['hiv_code']) {
    json_ok(['found' => false]);
}

/* which path matched - medisoft id is the stronger link */
$matchedVia = ((int) ($row['medisoft_patient_id'] ?? 0) === $pid) ? 'medisoft_id' : 'nida';

json_ok([
    'found'          => true,
    'hivCode'        => (string) $row['hiv_code'],
    'status'         => (string) ($row['status'] ?? ''),
    'regimen'        => (string) ($row['regimen'] ?? ''),
    'regimenLine'    => (string) ($row['regimen_line'] ?? ''),
    'artStartDate'   => (string) ($row['art_start_date'] ?? ''),
    'enrollmentDate' => (string) ($row['enrollment_date'] ?? ''),
    'matchedVia'     => $matchedVia
]);
