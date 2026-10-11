<?php
/**
 * care/api/anc_dashboard.php — the ANC register for the ANC Worklist / Dashboard / Appointments /
 * Reports & Register pages (11 Oct 2026 — rebuilt: the 6–7 Oct original never reached this machine).
 * READ ONLY. Never writes.
 *
 * Answers the reference app's patients[] contract that js/anc-dash.js + js/anc-logic.js consume
 * (see js/anc-api.js: bootstrap() -> this file):
 *
 *   { status: "success", facility, asOf, window: {…}, counts: {…},
 *     patients: [ {
 *        id (string), upid, name, dob 'YYYY-MM-DD'|null, phone, nid, insurance, disability (bool),
 *        facility, partner: {name,id,upid,phone}|null,
 *        location: {province,district,sector,cell,village,raw,cleaned},
 *        pregnancy: { active, lmp, edd, registrationDate, gravida, para, screen: ['hiv','syphilis'],
 *                     delivery: {date, infant:{}}|null, syphilisTest, hbv, ttDoses[], ttComplete, ultrasound },
 *        visits: [ { date, contactNo, status booked|arrived|in_lab|results|completed, weightKg, muacCm,
 *                    sbp, dbp, hb {value,unit}|null, glucose {value,unit,type}|null, proteinuria,
 *                    dangerSigns[], provider {name,cadre}|null, facility, nextVisit, partnerPresent } ]
 *     } ] }
 *
 * Where each fact comes from (the host's ANC tables, written by cpn/cpn.php and anc/*.php):
 *   woman + pregnancy .... anc_patient_details (latest row per woman = the current pregnancy)
 *   a visit .............. anc_consultation (one row per consultation) + its anc_vitals, anc_lab_panel,
 *                          anc_current_pregnancy, anc_followup (contact label + next appointment)
 *   today's queue ........ clientts (service 2) + triage vital_sign + lab orders/results of the day
 *   delivered ............ maternity.date_time_delivery after her registration
 *   closed ............... anc_discharge (Discharged, died, transferred, lost, cured, defaulted)
 *   identity ............. patients, upid_patients, insurance_patients/insurances, location tables
 *
 * "Active" pregnancy (pregnancy.active) = not delivered, not discharged, and EDD not more than 42 days
 * past (undated: an ANC contact within the last 280 days). Old pregnancies with no recorded outcome stay
 * in the Register tab and the HMIS counts but not on the worklist / dashboard.
 *
 * The builder itself lives in lib/anc_register.php (shared with maternity_register.php).
 * Optional: ?date=YYYY-MM-DD answers "as of" another day (audits). On failure the message names the stage.
 * Called by: care/js/anc-api.js (bootstrap). Writes: nothing.
 */
declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';       // guard, $dbh, hz_clinical, host, read, respond
require_once __DIR__ . '/lib/anc_register.php';    // anc_build_register()

$stage = 'start';
try {
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $today = isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date']) ? (string) $_GET['date'] : date('Y-m-d');

    $reg = anc_build_register($dbh, $today, $stage, ['queueSvc' => ANC_SVC_ID]);
    $out = $reg['patients'];

    hz_ok([
        'facility' => ANC_FACILITY,
        'asOf' => $today,
        'window' => ['activeGraceDays' => ANC_ACTIVE_GRACE, 'undatedActiveDays' => ANC_UNDATED_ACTIVE],
        'counts' => ['women' => count($out), 'active' => $reg['nActive'], 'queueToday' => $reg['nQueue']],
        'patients' => $out,
    ]);
} catch (Throwable $e) {
    hz_fail('ANC register failed at ' . $stage . ': ' . $e->getMessage(), 500);
}
