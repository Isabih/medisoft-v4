<?php
/**
 * lab_suggest.php — the aide-mémoire beside a laboratory result. READ-ONLY,
 * in both senses: it writes nothing to the database, and nothing it returns
 * is an input to any form.
 *
 * It takes the rules in care/data/lab-suggestions.json, evaluates each one
 * against what is already on this visit, and returns the ones that fire as
 * text plus links. The consultation page prints them in a bordered section;
 * the clinician reads them and then types their own diagnosis and their own
 * prescription into Medisoft's own controls. There is no accept, no prefill
 * and no pre-selection anywhere in this feature, on purpose: a system that
 * fills the box has made the choice, and this one must not.
 *
 * diag_id and prod_id travel with a suggestion so the printed name can be
 * checked against this site's own catalogue and audited afterwards. They are
 * never written.
 *
 * Only rules with status "approved" are served. The file ships with every
 * rule "draft", so today this returns nothing at all unless preview=1 is
 * asked for, which returns the draft rules stamped as unapproved so a
 * reviewer can see what a rule would look like in place. That is a review
 * tool, not a clinical one, and every card says so.
 *
 *   GET client_id  the patient
 *   GET date       Y-m-d, the visit
 *   GET service    optional, the queue (carried through for the audit only)
 *   GET preview    1 = also return draft/review rules, marked not approved
 *   GET debug      1 = also return why each rule did not fire
 *
 * Nothing here is cached: the laboratory posts results during the visit.
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'code' => 'auth', 'message' => 'Not logged in']);
    exit;
}
require_once __DIR__ . '/../../link.php';   // supplies $dbh (PDO); never hardcode the database
require_once __DIR__ . '/hz_clinical.php';

function hz_out($a) { echo json_encode($a); exit; }
function hz_fail($msg, $code = 400)
{
    http_response_code($code);
    hz_out(['status' => 'error', 'message' => $msg]);
}

$clientId = isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0;
$date     = (string) ($_GET['date'] ?? '');
$service  = isset($_GET['service']) ? (int) $_GET['service'] : 0;
$preview  = !empty($_GET['preview']);
$debug    = !empty($_GET['debug']);
if ($clientId < 1) hz_fail('No patient');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) hz_fail('Date must be Y-m-d');

/* ---- the rules ---------------------------------------------------------- */
$RULEFILE = dirname(__DIR__) . '/data/lab-suggestions.json';
if (!is_file($RULEFILE)) hz_out(['status' => 'success', 'rules' => [], 'note' => 'No rule file installed.']);
$doc = json_decode((string) file_get_contents($RULEFILE), true);
if (!is_array($doc) || !isset($doc['rules'])) {
    hz_fail('The suggestion rule file could not be read. Nothing is shown rather than something half-read.', 500);
}
$PANELS = [];
$panelFile = dirname(__DIR__, 2) . '/laboratory/php/lab_panels.php';
if (is_file($panelFile)) { try { $PANELS = require $panelFile; } catch (Throwable $e) { $PANELS = []; } }

$sourceByKey = [];
foreach (($doc['sources'] ?? []) as $s) if (isset($s['key'])) $sourceByKey[$s['key']] = $s;

/* Review mode is decided by the FILE, not by the browser. A query string dies
   the moment the reviewer clicks a patient on the worklist, and localStorage
   did not survive a new tab on this installation -- between them they cost
   three review sessions that showed a blank page. One field, on the server,
   in the same file as the rules it governs. ?suggest=preview still works as an
   override for turning it on when the file has it off. */
$preview = $preview || !empty($doc['review_mode']);
$wanted = $preview ? ['approved', 'draft', 'review'] : ['approved'];
$rules = [];
foreach ($doc['rules'] as $r) {
    if (in_array(($r['status'] ?? ''), $wanted, true)) $rules[] = $r;
}
if (!$rules) {
    hz_out(['status' => 'success', 'rules' => [], 'preview' => $preview, 'considered' => 0,
            'exams' => 0, 'results' => 0, 'file_version' => $doc['version'] ?? null,
            'note' => 'No approved rules. Nothing is shown until a clinician has signed the content off.']);
}

/* ---- what is already on this visit -------------------------------------- */
$facts = ['age_years' => null, 'sex' => null, 'weight_kg' => null, 'pregnant' => null, 'vitals' => []];
$labs = []; $onVisitProd = []; $onVisitDiag = [];

try {
    $s = $dbh->prepare("SELECT age AS dob, sex FROM patients WHERE patient_id = ? LIMIT 1");
    $s->execute([$clientId]);
    $p = $s->fetch(PDO::FETCH_ASSOC) ?: [];
    $facts['age_years'] = hz_age_years($p['dob'] ?? '', $date);       // null when the DOB is unusable: never guessed
    /* patients.sex is an INTEGER here -- 1 male, 2 female -- as the host's own
       pages write it and as report_register.php reads it. A letter is accepted
       too, because another installation may store one; anything else stays
       unknown, and a rule that needs sex then does not fire. */
    $sxRaw = trim((string) ($p['sex'] ?? ''));
    $facts['sex'] = ($sxRaw === '1' || strcasecmp($sxRaw, 'M') === 0) ? 'M'
                  : (($sxRaw === '2' || strcasecmp($sxRaw, 'F') === 0) ? 'F' : null);

    /* triage vitals, ids as vitals/triage-consult.php writes them */
    $s = $dbh->prepare("SELECT vital_id, `value` FROM vital_sign
                        WHERE patient_id = ? AND DATE(`date`) = ? AND vital_id IN (3, 5, 11, 12, 20, 27, 28, 29, 30)
                        ORDER BY created_at ASC");
    $s->execute([$clientId, $date]);
    $vmap = [3 => 'weight', 29 => 'temp', 20 => 'spo2', 30 => 'hr', 5 => 'resp',
             11 => 'sbp', 12 => 'dbp', 27 => 'muac', 28 => 'pain'];
    while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
        $k = $vmap[(int) $r['vital_id']] ?? null;
        if ($k === null || !is_numeric($r['value'])) continue;
        $facts['vitals'][$k] = (float) $r['value'];                   // later reading that day wins, as on the worklist
    }
    if (isset($facts['vitals']['weight'])) $facts['weight_kg'] = $facts['vitals']['weight'];

    /* pregnancy: the visit's own radio (10 pregnant, 11 not, 12 N/A).
       12 and "never answered" both mean unknown, and unknown is not "no". */
    $s = $dbh->prepare("SELECT indicator_id FROM evaluations_old
                        WHERE client_id = ? AND DATE(`date`) = ? AND indicator_id IN (10, 11, 12)
                        ORDER BY id DESC LIMIT 1");
    $s->execute([$clientId, $date]);
    $ind = (int) ($s->fetchColumn() ?: 0);
    if ($ind === 10) $facts['pregnant'] = true;
    elseif ($ind === 11) $facts['pregnant'] = false;

    /* medicines and diagnoses already recorded today — the basis of every avoid rule */
    $s = $dbh->prepare("SELECT item FROM orders WHERE client_id = ? AND DATE(`date`) = ?
                        AND type = 'med' AND (deleted IS NULL OR deleted = 0)");
    $s->execute([$clientId, $date]);
    while ($r = $s->fetch(PDO::FETCH_NUM)) $onVisitProd[(int) $r[0]] = true;

    $s = $dbh->prepare("SELECT diag_id, diag_id_sec FROM diag_client WHERE client_id = ? AND DATE(`date`) = ?
                        AND (deleted IS NULL OR deleted = 0)");
    $s->execute([$clientId, $date]);
    while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
        if ((int) $r['diag_id'] > 0) $onVisitDiag[(int) $r['diag_id']] = true;
        if ((int) $r['diag_id_sec'] > 0) $onVisitDiag[(int) $r['diag_id_sec']] = true;
    }

    /* laboratory results posted for this visit. acts.rhic is the laboratory
       module's preferred panel key; some installations do not have the column,
       so it is asked for only when it exists. */
    $hasRhic = false;
    try { $hasRhic = (bool) $dbh->query("SHOW COLUMNS FROM acts LIKE 'rhic'")->fetch(); } catch (Throwable $e) { $hasRhic = false; }
    $sel = $hasRhic ? 'a.rhic' : "'' AS rhic";
    $s = $dbh->prepare("
        SELECT o.item AS act_id, a.act, $sel, lr.pos_neg_result, lr.`comment`
        FROM orders o
        LEFT JOIN acts a ON a.act_id = o.item
        LEFT JOIN lab_results lr ON lr.client_id = o.client_id AND lr.exam_id = o.item
                                AND DATE(lr.`date`) = DATE(o.`date`) AND (lr.deleted IS NULL OR lr.deleted = 0)
        WHERE o.client_id = ? AND DATE(o.`date`) = ?
          AND o.type = 'laboratoire' AND (o.deleted IS NULL OR o.deleted = 0)
        ORDER BY o.order_id ASC
    ");
    $s->execute([$clientId, $date]);
    while ($r = $s->fetch(PDO::FETCH_ASSOC)) {
        $labs[] = [
            'act_id'  => (int) $r['act_id'],
            'exam'    => trim((string) ($r['act'] ?? '')) ?: ('Exam #' . (int) $r['act_id']),
            'rhic'    => trim((string) ($r['rhic'] ?? '')),
            'pos_neg' => $r['pos_neg_result'] === null ? null : (string) $r['pos_neg_result'],
            'text'    => trim((string) ($r['comment'] ?? '')),
        ];
    }
} catch (Throwable $e) {
    hz_fail('The visit could not be read: ' . $e->getMessage(), 500);
}

/* ---- reading one posted result ------------------------------------------ */

/** Which panel this exam belongs to: the rhic code first, then the laboratory
 *  module's own regex on the exam name. Null when nothing matches. */
function hz_panel_of($lab, $PANELS)
{
    foreach ($PANELS as $key => $p) {
        foreach (($p['rhic'] ?? []) as $code) {
            if ($lab['rhic'] !== '' && strcasecmp($lab['rhic'], $code) === 0) return $key;
        }
    }
    foreach ($PANELS as $key => $p) {
        if (!empty($p['match']) && @preg_match($p['match'], $lab['exam'])) return $key;
    }
    return null;
}

/** "WBC 5; Hct 60 (H); MCHC 27 (L)" -> [key => ['value'=>..,'num'=>..,'flag'=>'H'|'L'|null]].
 *  The (H)/(L) are the LABORATORY's own flags, written by its entry form from
 *  the range configured in lab_panels.php. Nothing here re-decides normal. */
function hz_analytes($text)
{
    $out = [];
    foreach (preg_split('/\s*;\s*/', (string) $text) as $part) {
        $part = trim($part);
        if ($part === '') continue;
        $flag = null;
        if (preg_match('/^(.*?)\s*\((H|L|HH|LL)\)\s*$/i', $part, $m)) {
            $part = trim($m[1]);
            $flag = strtoupper(substr($m[2], 0, 1));
        }
        if (!preg_match('/^(\S+)\s+(.*)$/u', $part, $m)) continue;
        $key = $m[1]; $val = trim($m[2]);
        $out[$key] = ['value' => $val, 'num' => is_numeric($val) ? (float) $val : null, 'flag' => $flag];
    }
    return $out;
}

function hz_in_range($n, $range)
{
    if ($n === null) return false;
    if (isset($range['min']) && $n < $range['min']) return false;
    if (isset($range['max']) && $n >= $range['max']) return false;   // max exclusive: bands sit back to back
    return true;
}

/* ---- evaluation ---------------------------------------------------------- */

/** Does this rule fire on this posted result? Returns null on a match, or the
 *  reason it did not, so ?debug=1 can show why nothing appeared. An UNKNOWN
 *  fact never counts as a negative one: a rule that needs a weight and has
 *  none does not fire, and says so. */
function hz_why_not($rule, $lab, $panelKey, $facts, $onVisitProd, $onVisitDiag)
{
    $w = $rule['when'] ?? [];
    $res = $w['result'] ?? null;
    if (!is_array($res)) return 'the rule says nothing about what makes it fire';

    /* which test. act_id and panel are alternatives: the id is exact, the
       panel keeps the rule alive when the act is renamed. */
    $t = $res['test'] ?? [];
    $byAct = !empty($t['act_id_any']) && in_array($lab['act_id'], array_map('intval', $t['act_id_any']), true);
    $byPanel = !empty($t['panel']) && $panelKey !== null && $t['panel'] === $panelKey;
    if (!$byAct && !$byPanel) return 'a different examination';

    if (isset($res['overall'])) {
        if ($lab['pos_neg'] === null) return 'no result posted yet';
        $isPos = $lab['pos_neg'] === '1';
        $isNeg = $lab['pos_neg'] === '3';
        if ($res['overall'] === 'positive' && !$isPos) return 'the result is not positive';
        if ($res['overall'] === 'negative' && !$isNeg) return 'the result is not negative';
    }

    if (isset($res['analyte'])) {
        $a = $res['analyte'];
        $vals = hz_analytes($lab['text']);
        $k = (string) ($a['key'] ?? '');
        if (!isset($vals[$k])) return $k . ' was not reported';
        $v = $vals[$k];
        if (isset($a['flagged'])) {
            if ($v['flag'] === null) return $k . ' was not flagged by the laboratory';
            if ($a['flagged'] !== 'any' && $v['flag'] !== $a['flagged']) return $k . ' was flagged ' . $v['flag'] . ', not ' . $a['flagged'];
        }
        if (isset($a['in']) && !in_array($v['value'], (array) $a['in'], true)) return $k . ' is ' . $v['value'];
        if (isset($a['numeric']) && !hz_in_range($v['num'], $a['numeric'])) return $k . ' is outside the range this rule asks for';
    }

    if (!empty($res['text_contains_any'])) {
        $hit = false;
        foreach ((array) $res['text_contains_any'] as $needle) {
            $needle = trim((string) $needle);
            if ($needle === '') continue;
            if (preg_match('/(?<![\p{L}])' . preg_quote($needle, '/') . '/iu', $lab['text'])) { $hit = true; break; }
        }
        if (!$hit) return 'the result text does not name any of the things this rule looks for';
    }

    /* the patient */
    if (isset($w['sex'])) {
        if ($facts['sex'] === null) return 'sex is not recorded';
        if ($facts['sex'] !== $w['sex']) return 'a different sex';
    }
    if (isset($w['age'])) {
        if ($facts['age_years'] === null) return 'the date of birth is missing or unreadable, so age could not be used';
        $a = $w['age'];
        $yrs = $facts['age_years'];
        if (isset($a['min_years']) && $yrs < $a['min_years']) return 'younger than this rule applies to';
        if (isset($a['max_years']) && $yrs >= $a['max_years']) return 'older than this rule applies to';
        if (isset($a['min_months']) && $yrs * 12 < $a['min_months']) return 'younger than this rule applies to';
        if (isset($a['max_months']) && $yrs * 12 >= $a['max_months']) return 'older than this rule applies to';
    }
    if (isset($w['weight_kg'])) {
        if ($facts['weight_kg'] === null) return 'no weight was recorded at triage, so this rule was not applied';
        if (!hz_in_range($facts['weight_kg'], $w['weight_kg'])) return 'the weight is outside the band this rule applies to';
    }
    if (isset($w['pregnant'])) {
        if ($facts['pregnant'] === null) return 'pregnancy is not answered on this visit, and unknown is not a no';
        if ($facts['pregnant'] !== (bool) $w['pregnant']) return 'the pregnancy answer does not match';
    }
    foreach (($w['vitals'] ?? []) as $key => $range) {
        if (!isset($facts['vitals'][$key])) return $key . ' was not measured';
        if (!hz_in_range($facts['vitals'][$key], $range)) return $key . ' is outside the range this rule asks for';
    }
    if (isset($w['already_on_visit'])) {
        $any = false;
        foreach (($w['already_on_visit']['prod_id_any'] ?? []) as $pid) if (isset($onVisitProd[(int) $pid])) { $any = true; break; }
        if (!$any) foreach (($w['already_on_visit']['diag_id_any'] ?? []) as $did) if (isset($onVisitDiag[(int) $did])) { $any = true; break; }
        if (!$any) return 'none of the medicines or diagnoses this rule watches for is on the visit yet';
    }
    return null;
}

$SEV_ORDER = ['urgent' => 0, 'warn' => 1, 'info' => 2];
$KIND_ORDER = ['avoid' => 0, 'check' => 1, 'refer' => 2, 'consider' => 3, 'note' => 4];

$hits = []; $misses = [];
foreach ($labs as $lab) {
    $panelKey = hz_panel_of($lab, $PANELS);
    foreach ($rules as $r) {
        $why = hz_why_not($r, $lab, $panelKey, $facts, $onVisitProd, $onVisitDiag);
        if ($why !== null) {
            if ($debug) $misses[] = ['rule' => $r['id'] ?? '?', 'exam' => $lab['exam'], 'why' => $why];
            continue;
        }
        $key = ($r['id'] ?? '?') . '|' . $lab['act_id'];
        if (isset($hits[$key])) continue;

        $refs = [];
        foreach (($r['references'] ?? []) as $ref) {
            $item = [
                'title' => (string) ($ref['title'] ?? ''),
                'page'  => isset($ref['page']) ? (string) $ref['page'] : null,
                'opens' => ($ref['opens'] ?? 'modal') === 'tab' ? 'tab' : 'modal',
                'url'   => null, 'doc' => null, 'installed' => null,
            ];
            if (!empty($ref['doc'])) {
                $d = (string) $ref['doc'];
                $item['doc'] = $d;
                $item['installed'] = is_file(dirname(__DIR__) . '/data/refs/' . $d);
            } elseif (!empty($ref['url'])) {
                $item['url'] = (string) $ref['url'];
                $item['installed'] = true;                 // the link exists; whether the site answers is the modal's problem
            }
            if (!empty($ref['source_key']) && isset($sourceByKey[$ref['source_key']])) {
                $sc = $sourceByKey[$ref['source_key']];
                $item['source'] = trim(($sc['title'] ?? '') . (isset($sc['year']) ? ', ' . $sc['year'] : ''));
            }
            $refs[] = $item;
        }

        $src = $sourceByKey[$r['source'] ?? ''] ?? null;
        $hits[$key] = [
            'id'       => $r['id'] ?? '',
            'status'   => $r['status'] ?? '',
            'approved' => ($r['status'] ?? '') === 'approved',
            'kind'     => $r['kind'] ?? 'note',
            'severity' => $r['severity'] ?? 'info',
            'title'    => $r['title'] ?? '',
            'detail'   => $r['detail'] ?? null,
            'exam'     => $lab['exam'],
            'result'   => $lab['text'] !== '' ? $lab['text']
                          : ($lab['pos_neg'] === '1' ? 'Positive' : ($lab['pos_neg'] === '3' ? 'Negative' : '')),
            'suggests' => array_values(array_map(function ($s) {
                return ['diag_id' => (int) ($s['diag_id'] ?? 0), 'label' => (string) ($s['label'] ?? ''),
                        'confidence' => $s['confidence'] ?? 'possible'];
            }, $r['suggests'] ?? [])),
            'treatment' => array_values(array_map(function ($t) {
                return ['prod_id' => (int) ($t['prod_id'] ?? 0), 'label' => (string) ($t['label'] ?? ''),
                        'dose_text' => (string) ($t['dose_text'] ?? ''), 'not_if' => array_values($t['not_if'] ?? [])];
            }, $r['treatment'] ?? [])),
            'references' => $refs,
            'source'     => $src ? trim(($src['title'] ?? '') . (isset($src['year']) ? ', ' . $src['year'] : '')) : ($r['source'] ?? ''),
            'source_key' => $r['source'] ?? '',
        ];
    }
}

$out = array_values($hits);
usort($out, function ($a, $b) use ($SEV_ORDER, $KIND_ORDER) {
    $s = ($SEV_ORDER[$a['severity']] ?? 9) <=> ($SEV_ORDER[$b['severity']] ?? 9);
    if ($s !== 0) return $s;
    $k = ($KIND_ORDER[$a['kind']] ?? 9) <=> ($KIND_ORDER[$b['kind']] ?? 9);
    return $k !== 0 ? $k : strcmp($a['title'], $b['title']);
});

$resp = [
    'status'       => 'success',
    'read_only'    => true,     // nothing here fills a field; the page must not treat it as an input
    'preview'      => $preview,
    'file_version' => $doc['version'] ?? null,
    'considered'   => count($rules),      // how many rules were weighed, so an empty answer can say so
    'exams'        => count($labs),
    'results'      => count(array_filter($labs, function ($l) { return $l['pos_neg'] !== null || $l['text'] !== ''; })),
    'rules'        => $out,
    'unknown'      => array_values(array_filter([
        $facts['age_years'] === null ? 'age' : null,
        $facts['sex'] === null ? 'sex' : null,
        $facts['weight_kg'] === null ? 'weight' : null,
        $facts['pregnant'] === null ? 'pregnancy' : null,
    ])),
];
if ($debug) { $resp['facts'] = $facts; $resp['misses'] = $misses; $resp['service'] = $service; }
hz_out($resp);
