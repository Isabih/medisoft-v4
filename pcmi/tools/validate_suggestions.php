<?php
/**
 * validate_suggestions.php — check pcmi/data/lab-suggestions.json before anything
 * in it is shown to a clinician.
 *
 * Run it from the browser (logged in) or on the command line:
 *   php pcmi/tools/validate_suggestions.php
 *
 * The rules are READ-ONLY text shown beside a laboratory result. Nothing in the
 * file is written anywhere and nothing in it fills in a form: the clinician
 * reads it and then enters their own decision. So what this checks is whether
 * what would be PRINTED is true, traceable and openable.
 *
 * It answers four questions:
 *
 *   1. Does every rule point at something that exists here? A diagnosis id, a
 *      product id, an examination id, a panel and an analyte key that this
 *      installation actually has. A printed line naming a diagnosis this site
 *      does not have sends the clinician looking for something that isn't there.
 *   2. Is every rule traceable? A source key that exists in the file's own
 *      sources list, and not the placeholder.
 *   3. Can the clinician open the document for themselves? Every reference has
 *      a title and exactly one of a local file or an https link; a local file
 *      that is not installed cannot be approved, because a dead link in front
 *      of a clinician is worse than no link.
 *   4. Is every rule that would be SHOWN signed off? status "approved" needs a
 *      named reviewer, a real source, a dose on every treatment entry, and at
 *      least one working reference.
 *
 * Exit code 0 = publishable, 1 = errors, 2 = the file could not be read.
 * Warnings never block: they are for the reviewer, not the machine.
 *
 * Read-only. It writes nothing, anywhere.
 */

$CLI = (PHP_SAPI === 'cli');
if (!$CLI) {
    header('Content-Type: text/plain; charset=utf-8');
    session_start();
    if (empty($_SESSION['valid_user'])) { http_response_code(401); exit("Not logged in\n"); }
}

$ROOT = dirname(__DIR__, 2);                       // …/medisoft
$FILE = dirname(__DIR__) . '/data/lab-suggestions.json';
$REFS = dirname(__DIR__) . '/data/refs';          // where the guideline files live
$PANELS = $ROOT . '/laboratory/php/lab_panels.php';

$errors = [];
$warns  = [];
function err($id, $m) { global $errors; $errors[] = ($id ? "[$id] " : '') . $m; }
function warn($id, $m) { global $warns; $warns[] = ($id ? "[$id] " : '') . $m; }

/* ---- the file itself ---- */
if (!is_file($FILE)) { fwrite(STDERR, "No rule file at $FILE\n"); exit(2); }
$raw = file_get_contents($FILE);
$doc = json_decode($raw, true);
if (!is_array($doc)) { echo "The rule file is not valid JSON: " . json_last_error_msg() . "\n"; exit(2); }

/* ---- what this installation actually has ---- */
$diagIds = $prodIds = $actIds = [];
$panels = [];
try {
    require_once $ROOT . '/link.php';              // supplies $dbh; never hardcode the database
    foreach ($dbh->query("SELECT id FROM diags") as $r)            $diagIds[(int) $r['id']] = true;
    foreach ($dbh->query("SELECT prod_id FROM products") as $r)    $prodIds[(int) $r['prod_id']] = true;
    foreach ($dbh->query("SELECT act_id FROM acts") as $r)         $actIds[(int) $r['act_id']] = true;
} catch (Throwable $e) {
    echo "Could not read the catalogues from the database: " . $e->getMessage() . "\n";
    exit(2);
}
if (is_file($PANELS)) {
    $panels = require $PANELS;                     // the laboratory module's own definitions
} else {
    warn('', "laboratory/php/lab_panels.php not found — panel and analyte names could not be checked.");
}

/* ---- header ---- */
foreach (['version', 'generated_at', 'facility', 'sources', 'rules'] as $k) {
    if (!isset($doc[$k])) err('', "The file has no \"$k\".");
}
if (isset($doc['version']) && !preg_match('/^\d+\.\d+\.\d+$/', (string) $doc['version'])) {
    err('', "version must look like 1.2.3 — the audit row stores it, so it has to move when the rules move.");
}
$sourceKeys = [];
foreach (($doc['sources'] ?? []) as $s) { if (isset($s['key'])) $sourceKeys[$s['key']] = $s; }
if (!$sourceKeys) err('', "The file lists no sources. A rule with nowhere to check it cannot be approved.");

/* ---- rules ---- */
$KINDS = ['consider', 'check', 'avoid', 'refer', 'note'];
$STATUS = ['draft', 'review', 'approved', 'retired'];
$SEV = ['info', 'warn', 'urgent'];
$seen = [];
$byStatus = array_fill_keys($STATUS, 0);
$byKind = array_fill_keys($KINDS, 0);

foreach (($doc['rules'] ?? []) as $i => $r) {
    $id = $r['id'] ?? "rule #$i";
    if (!isset($r['id']) || !preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', (string) $r['id'])) err($id, "id missing or not a slug.");
    if (isset($seen[$id])) err($id, "duplicate id."); $seen[$id] = true;

    $status = $r['status'] ?? '';
    if (!in_array($status, $STATUS, true)) err($id, "status must be one of " . implode(', ', $STATUS) . ".");
    else $byStatus[$status]++;

    $kind = $r['kind'] ?? '';
    if (!in_array($kind, $KINDS, true)) err($id, "kind must be one of " . implode(', ', $KINDS) . ".");
    else $byKind[$kind]++;

    if (isset($r['severity']) && !in_array($r['severity'], $SEV, true)) err($id, "severity must be one of " . implode(', ', $SEV) . ".");
    if (empty($r['title'])) err($id, "no title — the clinician reads it first.");
    if (isset($r['title']) && mb_strlen($r['title']) > 120) warn($id, "title is long; it is a prompt, not a paragraph.");

    /* traceability */
    $src = $r['source'] ?? '';
    if ($src === '') err($id, "no source.");
    elseif (!isset($sourceKeys[$src])) err($id, "source \"$src\" is not in the sources list.");

    /* what it fires on */
    $w = $r['when'] ?? null;
    if (!is_array($w) || !isset($w['result'])) { err($id, "no when.result — a rule has to say what makes it fire."); }
    else {
        $res = $w['result'];
        $t = $res['test'] ?? [];
        if (empty($t['act_id_any']) && empty($t['panel'])) err($id, "when.result.test names neither an act_id nor a panel.");
        foreach (($t['act_id_any'] ?? []) as $a) {
            if (!isset($actIds[(int) $a])) err($id, "act_id $a does not exist in this installation's acts table.");
        }
        $panelKey = $t['panel'] ?? null;
        if ($panelKey !== null && $panels && !isset($panels[$panelKey])) {
            err($id, "panel \"$panelKey\" is not defined in laboratory/php/lab_panels.php.");
        }
        if (isset($res['analyte'])) {
            $k = $res['analyte']['key'] ?? '';
            if ($k === '') err($id, "when.result.analyte has no key.");
            elseif ($panelKey !== null && $panels && isset($panels[$panelKey])) {
                $keys = array_column($panels[$panelKey]['fields'] ?? [], 'key');
                if (!in_array($k, $keys, true)) {
                    err($id, "analyte \"$k\" is not a field of the \"$panelKey\" panel (it has: " . implode(', ', $keys) . ").");
                }
            }
            $a = $res['analyte'];
            $ways = (isset($a['numeric']) ? 1 : 0) + (isset($a['in']) ? 1 : 0) + (isset($a['flagged']) ? 1 : 0);
            if ($ways === 0) err($id, "analyte \"$k\" says nothing about the value.");
            if ($ways > 1) err($id, "analyte \"$k\" mixes numeric, in and flagged — pick one.");
            if (isset($a['numeric'])) warn($id, "analyte \"$k\" repeats a threshold. Prefer \"flagged\", so normal stays defined once, in the laboratory module.");
        }
        foreach (($w['already_on_visit']['prod_id_any'] ?? []) as $p) {
            if (!isset($prodIds[(int) $p])) err($id, "already_on_visit product $p is not in this installation's products table.");
        }
        foreach (($w['already_on_visit']['diag_id_any'] ?? []) as $d) {
            if (!isset($diagIds[(int) $d])) err($id, "already_on_visit diagnosis $d is not in this installation's diags table.");
        }
        if (isset($w['pregnant']) && $w['pregnant'] === false) {
            warn($id, "pregnant:false fires only when the visit says NOT pregnant. An unrecorded pregnancy is not a negative one.");
        }
    }

    /* what it prints — none of this is an input; it is text the clinician reads */
    foreach (($r['suggests'] ?? []) as $s) {
        $d = (int) ($s['diag_id'] ?? 0);
        if (!isset($diagIds[$d])) err($id, "suggests diagnosis $d, which is not in this installation's diags table.");
    }
    foreach (($r['treatment'] ?? []) as $t) {
        $p = (int) ($t['prod_id'] ?? 0);
        if (!isset($prodIds[$p])) err($id, "treatment product $p is not in this installation's products table.");
        if (trim((string) ($t['dose_text'] ?? '')) === '') err($id, "treatment product $p has no dose_text.");
        $ts = $t['source'] ?? '';
        if ($ts === '' || !isset($sourceKeys[$ts])) err($id, "treatment product $p has no usable source.");
    }

    /* what the clinician can open — the aide-mémoire half of the panel */
    $refsBroken = false;
    foreach (($r['references'] ?? []) as $j => $ref) {
        $rt = trim((string) ($ref['title'] ?? ''));
        if ($rt === '') { err($id, "reference #$j has no title — the clinician has to know what they are about to open."); $refsBroken = true; }
        $hasDoc = isset($ref['doc']) && $ref['doc'] !== '';
        $hasUrl = isset($ref['url']) && $ref['url'] !== '';
        if ($hasDoc === $hasUrl) {
            err($id, "reference \"$rt\" must name exactly one of doc (a file in pcmi/data/refs) or url.");
            $refsBroken = true;
        }
        if ($hasDoc) {
            $d = (string) $ref['doc'];
            if ($d[0] === '/' || strpos($d, '..') !== false || strpos($d, "\0") !== false) {
                err($id, "reference \"$rt\": doc \"$d\" must be a plain relative path inside pcmi/data/refs.");
                $refsBroken = true;
            } elseif (!is_file($REFS . '/' . $d)) {
                warn($id, "reference \"$rt\": pcmi/data/refs/$d is not installed yet. The rule cannot be approved until the file is there.");
                $refsBroken = true;
            }
        }
        if ($hasUrl && !preg_match('~^https://~', (string) $ref['url'])) {
            err($id, "reference \"$rt\": url must be https.");
            $refsBroken = true;
        }
        if (isset($ref['opens']) && !in_array($ref['opens'], ['modal', 'tab'], true)) {
            err($id, "reference \"$rt\": opens must be modal or tab.");
        }
        if (isset($ref['source_key']) && !isset($sourceKeys[$ref['source_key']])) {
            err($id, "reference \"$rt\" cites source \"{$ref['source_key']}\", which is not in the sources list.");
        }
    }

    /* the gate: what may actually be shown */
    if ($status === 'approved') {
        if (empty($r['references'])) {
            err($id, "approved with nothing the clinician can open. A suggestion the reader cannot check for themselves is an instruction, which is not what this panel is.");
        }
        if ($refsBroken) {
            err($id, "approved with a reference that does not resolve. A dead link in front of a clinician is worse than no link.");
        }
        if (empty($r['review']['by']) || empty($r['review']['role']) || empty($r['review']['date'])) {
            err($id, "approved without a review block (who checked it, in what role, when).");
        }
        if ($src === 'to-be-sourced') {
            err($id, "approved while still citing the placeholder source. The clinical content has to come from the guideline first.");
        }
        foreach (($r['treatment'] ?? []) as $t) {
            if (stripos((string) ($t['dose_text'] ?? ''), 'TO BE COMPLETED') !== false) {
                err($id, "approved with an unfinished dose.");
            }
        }
    }
}

/* ---- report ---- */
$n = count($doc['rules'] ?? []);
echo "Medisoft laboratory suggestions — " . ($doc['version'] ?? '?') . ", " . ($doc['facility'] ?? '?') . "\n";
echo str_repeat('-', 72) . "\n";
echo "$n rule" . ($n === 1 ? '' : 's') . ": ";
echo implode(', ', array_map(function ($k, $v) { return "$v $k"; }, array_keys($byStatus), $byStatus)) . "\n";
echo "kinds: " . implode(', ', array_map(function ($k, $v) { return "$v $k"; }, array_keys($byKind), $byKind)) . "\n";
echo "catalogues checked against: " . count($diagIds) . " diagnoses, " . count($prodIds) . " products, "
   . count($actIds) . " acts, " . count($panels) . " panels\n";

$refN = $refLocal = $refHere = 0;
foreach (($doc['rules'] ?? []) as $r) {
    foreach (($r['references'] ?? []) as $ref) {
        $refN++;
        if (!empty($ref['doc'])) { $refLocal++; if (is_file($REFS . '/' . $ref['doc'])) $refHere++; }
    }
}
echo "references: $refN, of which $refLocal are local documents and $refHere of those are installed in pcmi/data/refs\n";
if (!empty($doc['review_mode'])) {
    $drafts = ($byStatus['draft'] ?? 0) + ($byStatus['review'] ?? 0);
    echo "\n*** REVIEW MODE IS ON. All $drafts unapproved rule" . ($drafts === 1 ? ' is' : 's are') . " shown to everyone on\n"
       . "    this server, stamped as draft. Correct while the rules are being checked in place; set\n"
       . "    \"review_mode\": false in the rule file before real clinics use the page.\n";
}
echo "\n";

if ($warns) { echo count($warns) . " warning" . (count($warns) === 1 ? '' : 's') . ":\n"; foreach ($warns as $w) echo "  ! $w\n"; echo "\n"; }
if ($errors) {
    echo count($errors) . " error" . (count($errors) === 1 ? '' : 's') . ":\n";
    foreach ($errors as $e) echo "  x $e\n";
    echo "\nNOT publishable.\n";
    exit(1);
}
echo "No errors. Rules marked \"approved\" are publishable; everything else stays hidden.\n";
exit(0);
