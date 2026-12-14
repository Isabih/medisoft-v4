<?php
/**
 * care/api/lib/anc_register.php — the ANC register builder, shared by anc_dashboard.php (ANC pages) and
 * maternity_register.php (Maternity pages). READ ONLY. Include AFTER lib/bootstrap.php.
 *
 *   anc_build_register(PDO $dbh, string $today, string &$stage, array $opt = []): array
 *     $opt['queueSvc']   int|null  clientts.service_id whose queue of $today adds a synthetic "today" visit
 *                                  (ANC: HZ_SVC_CPN). null = no queue (the Maternity pages).
 *     $opt['extraIds']   int[]     women to include even without an ANC record (maternity-only women)
 *     $opt['fallback']   array     pid => ['lmp','edd','reg','gravida','para'] used when she has no
 *                                  anc_patient_details row
 *   returns ['patients' => [...], 'nActive' => n, 'nQueue' => n]
 * The patients[] shape is documented in anc_dashboard.php.
 */
declare(strict_types=1);

const ANC_SVC_ID          = HZ_SVC_CPN;   // clientts.service_id of the ANC queue
const ANC_ACTIVE_GRACE    = 42;           // days after the EDD a pregnancy stays on the active register
const ANC_UNDATED_ACTIVE  = 280;          // undated: active while her last ANC contact is this recent
const ANC_CLOSED_STATUS   = ['Discharged', 'PatientDied', 'PatientTransferredOut', 'PatientLostFollowUp', 'PatientCured', 'PatientDefaulted'];
const ANC_FACILITY        = 'Medisoft';
const ANC_LABEL_NO        = ['First Visit' => 1, 'Second Visit' => 2, 'Third Visit' => 3, 'Fourth Visit' => 4,
                             'Fifth Visit' => 5, 'Sixth Visit' => 6, 'Seventh Visit' => 7, 'Eighth Visit' => 8];

/* ---------------------------------------------------------------- helpers */

/** Rows of a query with a "{IN}" marker, run in chunks so a big register never hits the placeholder limit. */
function ad_fetch_in(PDO $dbh, string $sql, array $ids, array $pre = [], array $post = []): array
{
    $out = [];
    foreach (array_chunk(array_values($ids), 800) as $chunk) {
        $q = $dbh->prepare(str_replace('{IN}', rd_in($chunk), $sql));
        $q->execute(array_merge($pre, $chunk, $post));
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $out[] = $r;
    }
    return $out;
}

/** A query that may fail because an optional table is not installed: [] instead of an error. */
function ad_optional(PDO $dbh, string $sql, array $params = []): array
{
    try {
        $q = $dbh->prepare($sql);
        $q->execute($params);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}

/** ad_fetch_in() for an optional table: [] instead of an error when it is not installed. */
function ad_optional_in(PDO $dbh, string $sql, array $ids, array $pre = [], array $post = []): array
{
    try {
        return ad_fetch_in($dbh, $sql, $ids, $pre, $post);
    } catch (Throwable $e) {
        return [];
    }
}

/** A text clinical value that counts as "not negative / present" (albuminuria, etc.). */
function ad_present($x): bool
{
    return !in_array(strtolower(trim((string) $x)), ['', 'negative', 'negatif', 'négatif', 'neg', '-', 'nil', 'no', 'non', 'absent', 'normal', 'not done', '0'], true);
}

function ad_add_days(string $iso, int $n): string
{
    return date('Y-m-d', strtotime($iso . ' ' . ($n >= 0 ? '+' : '') . $n . ' days'));
}

function anc_build_register(PDO $dbh, string $today, string &$stage, array $opt = []): array
{
    $queueSvc = array_key_exists('queueSvc', $opt) ? $opt['queueSvc'] : null;
    $extraIds = $opt['extraIds'] ?? [];
    $fallback = $opt['fallback'] ?? [];
    /* ---- 1. the women: current pregnancy row per woman, plus anyone with ANC consultations or in today's queue */
    $stage = 'registrations (anc_patient_details)';
    $women = [];   // pid => working record
    $q = $dbh->query("
        SELECT d.*
        FROM anc_patient_details d
        JOIN (SELECT patient_id, MAX(anc_patient_details_id) AS mid FROM anc_patient_details GROUP BY patient_id) m
          ON m.mid = d.anc_patient_details_id
    ");
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $pid = (int) $r['patient_id'];
        if ($pid <= 0) continue;
        $women[$pid] = ['det' => $r, 'queue' => null];
    }

    $stage = 'consultations (anc_consultation)';
    $consults = [];   // pid => [rows]
    $q = $dbh->query("SELECT anc_consultation_id, patient_id, practitioner_name, visit_date, is_risky, created_at
                      FROM anc_consultation ORDER BY visit_date ASC, anc_consultation_id ASC");
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $pid = (int) $r['patient_id'];
        if ($pid <= 0) continue;
        $consults[$pid][] = $r;
        if (!isset($women[$pid])) $women[$pid] = ['det' => null, 'queue' => null];
    }

    if ($queueSvc !== null) {
        $stage = "today's queue (clientts)";
        $q = $dbh->prepare("SELECT client_id, MIN(token) AS token, MAX(token_end) AS token_end, MIN(`time`) AS arrived
                            FROM clientts
                            WHERE service_id = ? AND DATE(`date`) = ? AND (deleted IS NULL OR deleted = 0)
                            GROUP BY client_id
                            ORDER BY MIN(token) IS NULL, MIN(token) ASC, MIN(`time`) ASC, client_id ASC");
        $q->execute([(int) $queueSvc, $today]);
        $queuePosition = 0;
        foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $pid = (int) $r['client_id'];
            if ($pid <= 0) continue;
            if (!isset($women[$pid])) $women[$pid] = ['det' => null, 'queue' => null];
            $women[$pid]['queue'] = [
                'closed' => ($r['token_end'] !== null && $r['token_end'] !== HZ_NEVER && rd_datetime($r['token_end']) !== null),
                'arrived' => $r['arrived'],
                'position' => ++$queuePosition,
            ];
        }
    }
    foreach ($extraIds as $pid) {   /* women known only from another register (e.g. the maternity ward) */
        $pid = (int) $pid;
        if ($pid > 0 && !isset($women[$pid])) $women[$pid] = ['det' => null, 'queue' => null];
    }

    if (!$women) return ['patients' => [], 'nActive' => 0, 'nQueue' => 0];
    $ids = array_keys($women);

    /* ---- 2. ANC child tables, keyed by consultation */
    $stage = 'vitals (anc_vitals)';
    $vit = [];
    foreach ($dbh->query("SELECT v.* FROM anc_vitals v
                          JOIN (SELECT consultation_id, MAX(anc_vitals_id) AS mid FROM anc_vitals GROUP BY consultation_id) m ON m.mid = v.anc_vitals_id")
             ->fetchAll(PDO::FETCH_ASSOC) as $r) $vit[(int) $r['consultation_id']] = $r;

    $stage = 'lab panel (anc_lab_panel)';
    $lab = [];
    foreach ($dbh->query("SELECT l.* FROM anc_lab_panel l
                          JOIN (SELECT consultation_id, MAX(anc_lab_panel_id) AS mid FROM anc_lab_panel GROUP BY consultation_id) m ON m.mid = l.anc_lab_panel_id")
             ->fetchAll(PDO::FETCH_ASSOC) as $r) $lab[(int) $r['consultation_id']] = $r;

    $stage = 'current pregnancy (anc_current_pregnancy)';
    $cur = [];
    foreach ($dbh->query("SELECT c.consultation_id, c.vaginal_bleeding FROM anc_current_pregnancy c
                          JOIN (SELECT consultation_id, MAX(anc_current_pregnancy_id) AS mid FROM anc_current_pregnancy GROUP BY consultation_id) m ON m.mid = c.anc_current_pregnancy_id")
             ->fetchAll(PDO::FETCH_ASSOC) as $r) $cur[(int) $r['consultation_id']] = $r;

    $stage = 'general info (anc_general_info)';
    $gi = [];
    foreach ($dbh->query("SELECT g.consultation_id, g.hiv_test, g.is_risky FROM anc_general_info g
                          JOIN (SELECT consultation_id, MAX(anc_general_info_id) AS mid FROM anc_general_info GROUP BY consultation_id) m ON m.mid = g.anc_general_info_id")
             ->fetchAll(PDO::FETCH_ASSOC) as $r) $gi[(int) $r['consultation_id']] = $r;

    $stage = 'follow-up / next appointment (anc_followup)';
    $fups = [];   // pid => rows, oldest first
    foreach ($dbh->query("SELECT anc_followup_id, patient_id, consultation_id, visit_label, followup_date, rendezvous, practitioner_name, is_risky
                          FROM anc_followup ORDER BY anc_followup_id ASC")->fetchAll(PDO::FETCH_ASSOC) as $r) $fups[(int) $r['patient_id']][] = $r;

    $stage = 'discharges (anc_discharge)';
    $disch = [];
    foreach ($dbh->query("SELECT patient_id, status, discharge_date FROM anc_discharge ORDER BY anc_discharge_id ASC")->fetchAll(PDO::FETCH_ASSOC) as $r)
        $disch[(int) $r['patient_id']][] = $r;

    /* optional extras: a missing table only means those fields stay empty */
    $deliv = [];   // pid => latest delivery date
    foreach (ad_optional($dbh, "SELECT patient_id, DATE(date_time_delivery) AS d FROM maternity
                                WHERE date_time_delivery IS NOT NULL AND date_time_delivery > '1971-01-01'
                                ORDER BY date_time_delivery ASC") as $r) {
        if (!ctype_digit((string) $r['patient_id'])) continue;
        $deliv[(int) $r['patient_id']][] = rd_date($r['d']);
    }
    $tt = [];      // pid => [ [no, date] ] and full-course date
    $ttFull = [];
    $vatDosage = []; // pid => latest VAT dosage
    foreach (ad_optional($dbh, "SELECT patient_id, taken_on, vaccine, dosage FROM anc_vaccinations ORDER BY taken_on ASC, anc_vaccination_id ASC") as $r) {
        $pid = (int) $r['patient_id'];
        if (preg_match('/\\b(VAT|TT|TD|tetanus|t[eé]tanos)/i', (string) $r['vaccine']) && trim((string) $r['dosage']) !== '') $vatDosage[$pid] = trim((string) $r['dosage']);
        if (!preg_match('/\b(TT|TD|Td|tetanus|t[eé]tanos|VAT)/i', (string) $r['vaccine'] . ' ' . (string) $r['dosage'])) continue;
        $d = rd_date($r['taken_on']);
        if (!$d) continue;
        if (preg_match('/(\d)/', (string) $r['dosage'], $m)) $tt[$pid][] = ['no' => (int) $m[1], 'date' => $d];
        if (stripos((string) $r['dosage'], 'full') !== false) $ttFull[$pid] = $d;
    }
    $scar = [];    // pid => true when an earlier delivery was a caesarean (anc_obstetrical_history)
    foreach (ad_optional($dbh, "SELECT DISTINCT patient_id FROM anc_obstetrical_history WHERE delivery_mode = 'C/S'") as $r) $scar[(int) $r['patient_id']] = true;
    $usc = [];     // consultation_id => ultrasound answer
    $ultrasoundByPatient = [];
    foreach (ad_optional($dbh, "SELECT patient_id, consultation_id, ultrasound FROM anc_ultrasound ORDER BY anc_ultrasound_id ASC") as $r) {
        $answer = trim((string) ($r['ultrasound'] ?? ''));
        if (strcasecmp($answer, 'yes') === 0) $answer = 'Yes';
        elseif (strcasecmp($answer, 'no') === 0) $answer = 'No';
        $cid = (int) ($r['consultation_id'] ?? 0);
        if ($cid > 0) $usc[$cid] = $answer;
        $pid = (int) ($r['patient_id'] ?? 0);
        if ($pid > 0 && $answer !== '') $ultrasoundByPatient[$pid] = $answer;
    }
    $rapid = [];   // consultation_id => ['hiv'=>bool,'syph'=>bool]
    foreach (ad_optional($dbh, "SELECT consultation_id, rapid_test_code, rapid_test_name, item, result_value, result_select FROM anc_rapid_tests WHERE who = 'Woman'") as $r) {
        if (!rd_filled($r['result_value']) && !rd_filled($r['result_select'])) continue;
        $txt = strtolower($r['rapid_test_code'] . ' ' . $r['rapid_test_name'] . ' ' . $r['item']);
        $cid = (int) $r['consultation_id'];
        if (strpos($txt, 'hiv') !== false || strpos($txt, 'vih') !== false) {
            $rapid[$cid]['hiv'] = true;
            if (rd_positive($r['result_select']) || rd_positive($r['result_value'])) $rapid[$cid]['hivPos'] = true;
        }
        if (strpos($txt, 'rpr') !== false || strpos($txt, 'syph') !== false || strpos($txt, 'vdrl') !== false) $rapid[$cid]['syph'] = true;
    }

    /* Preventive measures / health-education treatment rows. consultation_id is
       unreliable in legacy copies of this table (many women share the id of the
       last consultation), so the register aggregates by patient + row date instead. */
    $prevRows = [];   // pid => rows oldest first
    foreach (ad_optional($dbh, "SELECT patient_id, iron_folic, mebendazole, uti_treatment, mms, calcium, mosquito_net, created_at
                                FROM anc_prevention_education ORDER BY anc_prevention_education_id ASC") as $r) {
        $pid = (int) ($r['patient_id'] ?? 0);
        if ($pid > 0) $prevRows[$pid][] = $r;
    }
    $prevMeasureMap = [
        'iron_folic' => 'ironFolic',
        'mebendazole' => 'mebendazole',
        'uti_treatment' => 'utiTreatment',
        'mms' => 'mms',
        'calcium' => 'calcium',
        'mosquito_net' => 'mosquitoNet',
    ];

    /* ---- 3. host tables: identity, insurance, location, UPID, provider cadre */
    $stage = 'patients';
    $pat = [];
    foreach (ad_fetch_in($dbh, "SELECT patient_id, given_name, family_name, beneficiary, age, tel, nida, insurance_id, disability, spouse_name,
                                       district, sector, cellule, village
                                FROM patients WHERE patient_id IN ({IN})", $ids) as $r) $pat[(int) $r['patient_id']] = $r;

    $stage = 'UPID (upid_patients)';
    $upid = [];
    foreach (ad_fetch_in($dbh, "SELECT patient_id, upid FROM upid_patients WHERE patient_id IN ({IN}) ORDER BY upid_id ASC", $ids) as $r)
        if (trim((string) $r['upid']) !== '') $upid[(int) $r['patient_id']] = trim((string) $r['upid']);

    $stage = 'insurance';
    $insu = [];
    foreach (ad_optional($dbh, "SELECT ip.id, COALESCE(i.insurance, i2.insurance) AS scheme
                                FROM insurance_patients ip
                                LEFT JOIN insurances i  ON i.id = ip.insu_id
                                LEFT JOIN insurances i2 ON i2.id = ip.id") as $r) $insu[(int) $r['id']] = trim((string) $r['scheme']);

    $stage = 'location tables';
    $loc = ['village' => [], 'cell' => [], 'sector' => [], 'district' => [], 'province' => []];
    $want = ['village' => [], 'cell' => [], 'sector' => [], 'district' => []];
    foreach ($pat as $r) {
        foreach (['village' => 'village', 'cell' => 'cellule', 'sector' => 'sector', 'district' => 'district'] as $k => $col)
            if ((int) $r[$col] > 0) $want[$k][(int) $r[$col]] = 1;
    }
    $lookups = [
        'village'  => "SELECT village_id AS id, village AS name FROM villages WHERE village_id IN ({IN})",
        'cell'     => "SELECT cell_id AS id, cell AS name FROM cells_client WHERE cell_id IN ({IN})",
        'sector'   => "SELECT sector_id AS id, sector AS name FROM sectors_client WHERE sector_id IN ({IN})",
        'district' => "SELECT district_id AS id, district AS name, province_id FROM districts_client WHERE district_id IN ({IN})",
    ];
    $distProv = [];
    foreach ($lookups as $k => $sql) {
        if (!$want[$k]) continue;
        try {
            foreach (ad_fetch_in($dbh, $sql, array_keys($want[$k])) as $r) {
                $loc[$k][(int) $r['id']] = trim((string) $r['name']);
                if ($k === 'district') $distProv[(int) $r['id']] = (int) $r['province_id'];
            }
        } catch (Throwable $e) { /* location names are cosmetic */ }
    }
    foreach (ad_optional($dbh, "SELECT province_id, province FROM provinces") as $r) $loc['province'][(int) $r['province_id']] = trim((string) $r['province']);

    $stage = 'providers (users)';
    $cadre = [];
    foreach (ad_optional($dbh, "SELECT fullname, post FROM users") as $r) $cadre[strtolower(trim((string) $r['fullname']))] = trim((string) $r['post']);

    /* ---- 4. today's queue: triage vitals and lab flow, for the women in the queue only */
    $stage = "today's triage and lab flow";
    $queueIds = [];
    foreach ($women as $pid => $w) if ($w['queue']) $queueIds[] = $pid;
    $triage = []; $labflow = [];
    if ($queueIds) {
        $map = [11 => 'sbp', 12 => 'dbp', 27 => 'muac', 3 => 'weight'];
        foreach (ad_fetch_in($dbh, "SELECT patient_id, vital_id, `value` FROM vital_sign
                                    WHERE patient_id IN ({IN}) AND `date` = ? AND vital_id IN (3, 11, 12, 27)
                                    ORDER BY created_at ASC", $queueIds, [], [$today]) as $r) {
            $k = $map[(int) $r['vital_id']] ?? null;
            if ($k !== null && is_numeric($r['value'])) $triage[(int) $r['patient_id']][$k] = (float) $r['value'];   // later row wins
        }
        foreach (ad_fetch_in($dbh, "SELECT o.client_id, COUNT(DISTINCT o.item) AS n
                                    FROM orders o WHERE o.client_id IN ({IN}) AND o.`date` = ? AND o.type = 'laboratoire' AND o.deleted = 0
                                    GROUP BY o.client_id", $queueIds, [], [$today]) as $r)
            $labflow[(int) $r['client_id']] = ['n' => (int) $r['n'], 'back' => 0];
        if ($labflow) {
            foreach (ad_fetch_in($dbh, "SELECT o.client_id, COUNT(DISTINCT o.item) AS back
                                        FROM orders o
                                        JOIN lab_results lr ON lr.client_id = o.client_id AND lr.exam_id = o.item AND DATE(lr.`date`) = DATE(o.`date`)
                                        WHERE o.client_id IN ({IN}) AND o.`date` = ? AND o.type = 'laboratoire' AND o.deleted = 0
                                        GROUP BY o.client_id", array_keys($labflow), [], [$today]) as $r)
                if (isset($labflow[(int) $r['client_id']])) $labflow[(int) $r['client_id']]['back'] = (int) $r['back'];
        }
    }

    /* ---- 5. assemble every woman */
    $stage = 'assembling the register';
    $out = []; $nActive = 0; $nQueue = 0;
    foreach ($women as $pid => $w) {
        $det = $w['det'];
        $fb = $fallback[$pid] ?? null;

        /* registration date: her registration visit, else the row's creation, else her first consultation */
        $reg = null;
        if ($det) $reg = rd_date($det['visit_date']) ?: rd_date($det['created_at']);
        if (!$reg && !empty($consults[$pid])) $reg = rd_date($consults[$pid][0]['visit_date']);
        if (!$reg && $fb) $reg = $fb['reg'] ?? null;

        $prevention = [];
        foreach ($prevMeasureMap as $jsKey) { $prevention[$jsKey] = ['done' => false, 'date' => null, 'count' => 0]; }
        foreach ($prevRows[$pid] ?? [] as $pr) {
            $pd = rd_date($pr['created_at'] ?? null);
            if ($reg && $pd && $pd < $reg) continue;   /* earlier pregnancy */
            foreach ($prevMeasureMap as $dbKey => $jsKey) {
                if (!rd_yes($pr[$dbKey] ?? null)) continue;
                $prevention[$jsKey]['done'] = true;
                $prevention[$jsKey]['count']++;
                if (!$pd || !$prevention[$jsKey]['date'] || $pd > $prevention[$jsKey]['date']) $prevention[$jsKey]['date'] = $pd;
            }
        }

        $lmp = $det ? rd_date($det['lmp_date']) : ($fb['lmp'] ?? null);
        $edd = $det ? rd_date($det['edd_date']) : ($fb['edd'] ?? null);
        if (!$lmp && !$edd && $det && (int) $det['pregnancy_weeks'] > 0 && (int) $det['pregnancy_weeks'] < 45 && $reg) {
            /* neither date recorded but the gestational age at registration was: derive the EDD (shown as EDD-derived) */
            $edd = ad_add_days($reg, 280 - 7 * (int) $det['pregnancy_weeks']);
        }
        $effEdd = $edd ?: ($lmp ? ad_add_days($lmp, 280) : null);

        /* visits: this pregnancy only (on/after registration) */
        $fu = $fups[$pid] ?? [];
        $fuLatest = $fu ? $fu[count($fu) - 1] : null;
        $visits = []; $seq = 0; $screen = []; $syph = null; $hbv = null; $hivT = null; $ultra = null; $lastContactDate = null; $keptCids = [];
        foreach ($consults[$pid] ?? [] as $c) {
            $d = rd_date($c['visit_date']);
            if (!$d || ($reg && $d < $reg)) continue;
            $cid = (int) $c['anc_consultation_id'];
            $keptCids[] = $cid;
            $seq++;

            /* her follow-up row for this consultation: linked by id, else written the same day */
            $f = null;
            foreach ($fu as $row) {
                if ((int) $row['consultation_id'] === $cid) $f = $row;
            }
            if (!$f) foreach ($fu as $row) {
                if ($row['consultation_id'] === null && rd_date($row['followup_date']) === $d) $f = $row;
            }
            $no = ($f && isset(ANC_LABEL_NO[(string) $f['visit_label']])) ? ANC_LABEL_NO[(string) $f['visit_label']] : $seq;

            $v = $vit[$cid] ?? null; $l = $lab[$cid] ?? null;
            $sbp = $dbp = null;
            if ($v && rd_bp($v['bp'], $sb, $db)) { $sbp = $sb; $dbp = $db; }
            $muac = $v ? rd_num($v['muac_cm']) : null;   if ($muac !== null && $muac <= 0) $muac = null;
            $wt   = $v ? rd_num($v['weight_kg']) : null; if ($wt !== null && $wt <= 0) $wt = null;
            $hbN  = ($l && rd_filled($l['hemoglobin'])) ? rd_num($l['hemoglobin']) : null; if ($hbN !== null && $hbN <= 0) $hbN = null;
            $gluN = ($l && rd_filled($l['glycemia'])) ? rd_num($l['glycemia']) : null;     if ($gluN !== null && $gluN <= 0) $gluN = null;
            $prot = $l ? ad_present($l['albuminuria']) : false;

            $danger = [];
            if (isset($cur[$cid]) && rd_yes($cur[$cid]['vaginal_bleeding'])) $danger[] = 'vaginal bleeding';
            if ($v && strtolower(trim((string) $v['fetal_movement'])) === 'no') $danger[] = 'no fetal movement';

            $pname = trim((string) ($c['practitioner_name'] ?: ($f['practitioner_name'] ?? '')));
            $provider = $pname !== '' ? ['name' => $pname, 'cadre' => ($cadre[strtolower($pname)] ?? '') ?: 'Provider'] : null;

            $visits[] = [
                'date' => $d, 'contactNo' => $no, 'status' => 'completed',
                'weightKg' => $wt, 'muacCm' => $muac, 'sbp' => $sbp, 'dbp' => $dbp,
                'hb' => $hbN !== null ? ['value' => $hbN, 'unit' => 'g/dL'] : null,
                'glucose' => $gluN !== null ? ['value' => $gluN, 'unit' => '', 'type' => 'fasting'] : null,
                'proteinuria' => $prot, 'dangerSigns' => $danger, 'provider' => $provider, 'facility' => ANC_FACILITY,
                'nextVisit' => $f ? rd_date($f['rendezvous']) : null,
                'visitLabel' => $f['visit_label'] ?? null,
                'partnerPresent' => ($seq === 1 && $det) ? ((int) $det['accompanied_by_partner'] === 1) : false,
            ];
            if ($d <= $today) $lastContactDate = $d;

            /* what has been screened / done during this pregnancy */
            if ($l && rd_filled($l['hiv_mother'])) $screen['hiv'] = true;
            if (isset($gi[$cid]) && in_array((string) $gi[$cid]['hiv_test'], ['Negative', 'Positive'], true)) $screen['hiv'] = true;
            if (!empty($rapid[$cid]['hiv'])) $screen['hiv'] = true;
            if ($l && rd_filled($l['rpr_mother'])) { $screen['syphilis'] = true; if (!$syph) $syph = ['date' => $d, 'positive' => rd_positive($l['rpr_mother'])]; }
            if (!empty($rapid[$cid]['syph'])) { $screen['syphilis'] = true; if (!$syph) $syph = ['date' => $d, 'positive' => false]; }
            if ($l && rd_filled($l['hepatitis_b']) && !$hbv) $hbv = ['screenDate' => $d, 'positive' => rd_positive($l['hepatitis_b'])];
            if (strtolower((string) ($usc[$cid] ?? '')) === 'yes' && !$ultra) $ultra = $d;
            /* HIV result: any positive wins, otherwise the latest negative */
            $hivNow = null;
            if ($l && rd_filled($l['hiv_mother'])) $hivNow = rd_positive($l['hiv_mother']);
            if (isset($gi[$cid]) && in_array((string) $gi[$cid]['hiv_test'], ['Negative', 'Positive'], true)) $hivNow = ($hivNow === true) || $gi[$cid]['hiv_test'] === 'Positive';
            if (!empty($rapid[$cid]['hiv'])) $hivNow = ($hivNow === true) || !empty($rapid[$cid]['hivPos']);
            if ($hivNow !== null && !($hivT && $hivT['positive'])) $hivT = ['positive' => $hivNow, 'date' => $d];
        }
        if (!$hivT && $fb && !empty($fb['hiv'])) $hivT = $fb['hiv'];
        /* her latest appointment is the newest follow-up row of all (rescheduling edits that row) */
        if ($visits && $fuLatest) $visits[count($visits) - 1]['nextVisit'] = rd_date($fuLatest['rendezvous']) ?: $visits[count($visits) - 1]['nextVisit'];

        /* today: she is in the queue — she needs a visit dated today so the worklist can show her */
        $q = $w['queue'];
        if ($q) {
            $nQueue++;
            $todayIdx = null;
            foreach ($visits as $i => $v) if ($v['date'] === $today) $todayIdx = $i;
            $flow = $labflow[$pid] ?? null;
            $status = $q['closed'] ? 'completed'
                : (($flow && $flow['back'] > 0 && $flow['back'] >= $flow['n']) ? 'results'
                : (($flow && $flow['n'] > $flow['back']) ? 'in_lab' : 'arrived'));
            if ($todayIdx !== null) {
                $visits[$todayIdx]['status'] = $q['closed'] ? 'completed' : ($status === 'arrived' ? 'completed' : $status);
                /* a consultation saved today means the contact happened, whatever the queue ticket says */
            } else {
                $t = $triage[$pid] ?? [];
                $maxNo = 0; foreach ($visits as $v) $maxNo = max($maxNo, (int) $v['contactNo']);
                $visits[] = [
                    'date' => $today, 'contactNo' => $maxNo + 1, 'status' => $status,
                    'weightKg' => $t['weight'] ?? null, 'muacCm' => $t['muac'] ?? null,
                    'sbp' => isset($t['sbp']) ? (int) $t['sbp'] : null, 'dbp' => isset($t['dbp']) ? (int) $t['dbp'] : null,
                    'hb' => null, 'glucose' => null, 'proteinuria' => false, 'dangerSigns' => [], 'provider' => null,
                    'facility' => ANC_FACILITY, 'nextVisit' => null, 'partnerPresent' => false, 'queueOnly' => true,
                ];
                $lastContactDate = $lastContactDate ?: $today;
            }
        }

        /* outcome: delivered / discharged → off the active register */
        $deliveryDate = null;
        foreach ($deliv[$pid] ?? [] as $dd) if ($dd && (!$reg || $dd >= $reg)) $deliveryDate = $dd;
        $deliveredAsOf = $deliveryDate && $deliveryDate <= $today;
        $closed = false;
        foreach ($disch[$pid] ?? [] as $r) {
            $dd = rd_date($r['discharge_date']);
            if (in_array((string) $r['status'], ANC_CLOSED_STATUS, true) && (!$reg || !$dd || $dd >= $reg) && (!$dd || $dd <= $today)) $closed = true;
        }
        if ($effEdd) {
            $active = rd_days_between($effEdd, $today) <= ANC_ACTIVE_GRACE;
        } else {
            $ref = $lastContactDate ?: $reg;
            $active = $ref ? rd_days_between($ref, $today) <= ANC_UNDATED_ACTIVE : true;
        }
        if (($reg && $reg > $today) || $deliveredAsOf || $closed) $active = false;
        if ($q && !$deliveredAsOf && !$closed) $active = true;   // she is in the selected day's queue
        if ($active) $nActive++;

        /* identity */
        $p = $pat[$pid] ?? null;
        $name = $p ? trim(trim((string) $p['given_name']) . ' ' . trim((string) $p['family_name'])) : '';
        if ($name === '' && $p) $name = trim((string) $p['beneficiary']);
        if ($name === '') $name = 'Patient #' . $pid;
        $phone = $p ? trim((string) $p['tel']) : '';
        if ($phone === '' && $det) $phone = trim((string) $det['phone_number']);
        $partnerName = $det ? trim((string) $det['partner_name']) : '';
        if ($partnerName === '' && $p) $partnerName = trim((string) $p['spouse_name']);

        $vn = $p ? ($loc['village'][(int) $p['village']] ?? '') : '';
        $cn = $p ? ($loc['cell'][(int) $p['cellule']] ?? '') : '';
        $sn = $p ? ($loc['sector'][(int) $p['sector']] ?? '') : '';
        $dn = $p ? ($loc['district'][(int) $p['district']] ?? '') : '';
        $pn = $p ? ($loc['province'][$distProv[(int) $p['district']] ?? 0] ?? '') : '';

        $out[] = [
            'id' => (string) $pid,
            'queuePosition' => $q ? (int) $q['position'] : null,
            'upid' => $upid[$pid] ?? ($det && trim((string) $det['upid']) !== '' ? trim((string) $det['upid']) : null),
            'name' => $name,
            'dob' => $p ? rd_dob($p['age']) : null,
            'phone' => $phone !== '' ? $phone : null,
            'nid' => ($p && trim((string) $p['nida']) !== '') ? trim((string) $p['nida']) : null,
            'insurance' => $p ? (($insu[(int) $p['insurance_id']] ?? '') ?: null) : null,
            'disability' => $p ? ((int) $p['disability'] > 0) : false,
            'facility' => ANC_FACILITY,
            'partner' => $partnerName !== '' ? ['name' => $partnerName, 'id' => null, 'upid' => null, 'phone' => null] : null,
            'location' => [
                'province' => $pn ?: '-', 'district' => $dn ?: '-', 'sector' => $sn ?: '-', 'cell' => $cn, 'village' => $vn,
                'raw' => implode(' / ', array_filter([$dn, $sn, $cn, $vn])),
                'cleaned' => ($vn !== '' && $cn !== ''),
            ],
            'pregnancy' => [
                'active' => $active,
                'lmp' => $lmp, 'edd' => $edd, 'registrationDate' => $reg,
                'gravida' => $det ? ($det['gravida'] !== null ? (int) $det['gravida'] : null) : ($fb['gravida'] ?? null),
                'para' => $det ? ($det['parity_with_alive_births'] !== null ? (int) $det['parity_with_alive_births'] : null) : ($fb['para'] ?? null),
                'screen' => array_keys($screen),
                'delivery' => $deliveredAsOf ? ['date' => $deliveryDate, 'infant' => new stdClass()] : null,
                'syphilisTest' => $syph, 'hbv' => $hbv,
                'hivTest' => $hivT, 'hbvPositive' => !!($hbv && $hbv['positive']),
                'previousScar' => !empty($scar[$pid]) || !empty($fb['scar']),
                'ttDoses' => $tt[$pid] ?? [], 'ttComplete' => $ttFull[$pid] ?? null,
                'vatDosage' => $vatDosage[$pid] ?? null,
                'ultrasoundAnswer' => $ultrasoundByPatient[$pid] ?? 'No',
                'ultrasound' => $ultra,
                'prevention' => $prevention,
            ],
            'visits' => $visits,
        ];
    }
    usort($out, function ($a, $b) { return (int) $a['id'] <=> (int) $b['id']; });

    return ['patients' => $out, 'nActive' => $nActive, 'nQueue' => $nQueue];
}
