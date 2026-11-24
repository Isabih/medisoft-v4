<?php
require_once __DIR__ . '/../link.php';
/**
 * NCD -> Medisoft bridge.
 * Pushes a finalized HEARTS360 prescription into kinyinya.orders (+ posologies),
 * mirroring Medisoft's Orders.php (item=prod_id, type=med, service=10, done=0, no stock touch).
 * Fully defensive: never throws to the caller; returns a status array. Idempotent per prescription.
 */

function ncd_medisoft_conn()
{
    static $m = null;
    if ($m instanceof mysqli) return $m;
    $m = null;
    try {
        $m = @mysqli_connect(DB_HOST, DB_USER, DB_PASS);
        if ($m) {
            mysqli_select_db($m, DB_NAME);
        }
    } catch (Exception $e) {}
    
    if ($m) { mysqli_query($m, "SET NAMES utf8mb4"); mysqli_query($m, "SET SESSION sql_mode=''"); mysqli_query($m, "SET SESSION innodb_lock_wait_timeout=6"); }
    return $m;
}

/**
 * Resolves the Medisoft users.id for the active actor.
 * Prefers upstream Medisoft session mapping unless explicit actor candidates are
 * supplied for an encounter-scoped write, in which case those candidates are
 * matched first to avoid shared admin sessions masking the nurse identity.
 */
function resolve_medisoft_user_trace(PDO $pdo, ?string $preferredFullName = null, ?string $preferredUsername = null, bool $preferCandidates = false): array {
    if (session_status() === PHP_SESSION_NONE) {
        @session_start();
    }

    $candidates = [];

    $lookupMedisoftUserId = function (array $names) use ($pdo): int {
        if (!$names) {
            return 0;
        }

        $clauses = [];
        $params = [];
        foreach ($names as $i => $candidate) {
            $fnKey = 'fn' . $i;
            $unKey = 'un' . $i;
            $clauses[] = "fullname = :$fnKey";
            $clauses[] = "username = :$unKey";
            $params[$fnKey] = $candidate;
            $params[$unKey] = $candidate;
        }

        $m_stmt = $pdo->prepare("SELECT id FROM " . MEDISOFT_DB . ".users WHERE " . implode(' OR ', $clauses) . " ORDER BY id LIMIT 1");
        $m_stmt->execute($params);
        $msId = $m_stmt->fetchColumn();

        return $msId ? (int) $msId : 0;
    };

    $current = function_exists('current_user') ? current_user() : null;
    foreach ([
        trim((string) $preferredFullName),
        trim((string) $preferredUsername),
        isset($_SESSION['name']) ? trim((string) $_SESSION['name']) : '',
        isset($_SESSION['valid_user']) ? trim((string) $_SESSION['valid_user']) : '',
        trim((string) ($current['full_name'] ?? '')),
        trim((string) ($current['fullname'] ?? '')),
        trim((string) ($current['username'] ?? '')),
    ] as $value) {
        if ($value !== '' && !in_array($value, $candidates, true)) {
            $candidates[] = $value;
        }
    }

    if ($preferCandidates && $candidates) {
        $matchedUserId = $lookupMedisoftUserId($candidates);
        if ($matchedUserId > 0) {
            return [
                'user_id' => $matchedUserId,
                'source' => 'name_username_match',
                'session_user_id' => 0,
                'token_session_user_id' => 0,
                'candidates' => $candidates,
            ];
        }
    }

    $sessionUserId = (isset($_SESSION) && isset($_SESSION['user_id']) && is_numeric($_SESSION['user_id'])) ? (int) $_SESSION['user_id'] : 0;
    $hasMedisoftUserById = function (int $id) use ($pdo): bool {
        if ($id <= 0) { return false; }
        $q = $pdo->prepare("SELECT id FROM " . MEDISOFT_DB . ".users WHERE id = :id LIMIT 1");
        $q->execute([':id' => $id]);
        return (bool) $q->fetchColumn();
    };
    if ($hasMedisoftUserById($sessionUserId)) {
        return [
            'user_id' => $sessionUserId,
            'source' => 'session_user_id',
            'session_user_id' => $sessionUserId,
            'token_session_user_id' => 0,
            'candidates' => [],
        ];
    }

    // (The module's own token sessions were retired on 2026-09-22: the Medisoft
    // session above is the identity. Kept the variable for the trace shape.)
    $tokenSessionUserId = 0;

    if (!$candidates) {
        $uid = function_exists('current_user_id') ? (int) (current_user_id() ?: 0) : 0;
        if ($hasMedisoftUserById($uid)) {
            return [
                'user_id' => $uid,
                'source' => 'current_user_id',
                'session_user_id' => $sessionUserId,
                'token_session_user_id' => $tokenSessionUserId,
                'candidates' => $candidates,
            ];
        }

        foreach ([$current['full_name'] ?? null, $current['fullname'] ?? null, $current['username'] ?? null] as $value) {
            $value = trim((string) $value);
            if ($value !== '' && !in_array($value, $candidates, true)) {
                $candidates[] = $value;
            }
        }
    }

    if (!$candidates) {
        return [
            'user_id' => 0,
            'source' => 'unresolved',
            'session_user_id' => $sessionUserId,
            'token_session_user_id' => $tokenSessionUserId,
            'candidates' => [],
        ];
    }

    $msId = $lookupMedisoftUserId($candidates);

    return [
        'user_id' => $msId ? (int) $msId : 0,
        'source' => $msId ? 'name_username_match' : 'unresolved',
        'session_user_id' => $sessionUserId,
        'token_session_user_id' => $tokenSessionUserId,
        'candidates' => $candidates,
    ];
}

function resolve_medisoft_user_id(PDO $pdo, ?string $preferredFullName = null, ?string $preferredUsername = null, bool $preferCandidates = false): int {
    $trace = resolve_medisoft_user_trace($pdo, $preferredFullName, $preferredUsername, $preferCandidates);

    // Optional one-line trace for production verification (off by default).
    if ((string) getenv('MEDISOFT_USER_DEBUG') === '1') {
        error_log('[medisoft-user-resolve] source=' . $trace['source']
            . ' user_id=' . (int) $trace['user_id']
            . ' session_user_id=' . (int) $trace['session_user_id']
            . ' token_session_user_id=' . (int) $trace['token_session_user_id']
            . ' candidates=' . implode('|', array_map('strval', (array) ($trace['candidates'] ?? []))));
    }

    return (int) ($trace['user_id'] ?? 0);
}

/**
 * Resolve billable unit price + insured flag for a Medisoft act row using the
 * client's insurance id and the act tariff columns (ta..te).
 *
 * insurance_id mapping used in this codebase:
 *   1 -> ta (CBHI/MUSA)
 *   2 -> tb (RSSB/RAMA)
 *   4 -> tc (MMI)
 *   3 -> td (Private)
 *   else -> te (cash/other), fallback to ta when te is missing/zero.
 */
/**
 * Which acts.* tariff column each Medisoft insurance_id is priced from.
 *
 * This is the authoritative mapping for the site. The previous hard-coded
 * chain had 2 -> tb, 3 -> td and 4 -> tc, which billed RSSB at the MMI
 * tariff and vice versa, priced insurance 3 from the wrong column, and left
 * every id from 5 upward with no rule at all (silently falling back to the
 * cash rate). Keep this table as the single place the mapping lives.
 */
// defined()-guarded: this file is written to survive being loaded alongside an
// older copy of itself (see the function_exists guards further down), and a bare
// const would warn and silently keep the stale mapping.
defined('NCD_ACT_TARIFF_COLUMN') || define('NCD_ACT_TARIFF_COLUMN', [
    1  => 'ta',
    2  => 'tc',
    3  => 'te',
    4  => 'tb',
    5  => 'te',
    6  => 'td',
    7  => 'td',
    8  => 'td',
    9  => 'td',
    16 => 'td',
    17 => 'td',
    18 => 'td',
    19 => 'td',
]);

/**
 * Medisoft's own tariff rule, by INSURANCE NAME (2026-09-28).
 * Copied from laboratory/search/addLaboratory.php, the module that bills acts
 * in Medisoft itself: patients.insurance_id -> insurances.id -> insurances.insurance,
 * then the name picks the acts.* price column. The ids differ between centres
 * (here UR is 9 and PRISONER 18), so the name - not the id - decides.
 */
defined('NCD_TARIFF_BY_INSURANCE') || define('NCD_TARIFF_BY_INSURANCE', [
    'MUSA' => 'ta', 'CBHI' => 'ta', 'MUTUELLE' => 'ta', 'ALIGHT/UNHCR' => 'ta',
    'RSSB' => 'tc', 'RAMA' => 'tc',
    'MMI' => 'tb', 'UR' => 'tb',
    'MEDIPLAN' => 'td', 'SANLAM' => 'td', 'RADIANT' => 'td', 'PRIME' => 'td', 'UBF' => 'td', 'EDEN CARE' => 'td',
    'INDIGENT' => 'te', 'COMPASSION' => 'te', 'PRIVE' => 'te', 'PRIVATE' => 'te', 'PRISONER' => 'te',
]);

/** Human name of a tariff column, for the screen. */
function ncd_tariff_label(?string $col): string
{
    return ['ta' => 'CBHI tariff (A)', 'tb' => 'MMI tariff (B)', 'tc' => 'RSSB tariff (C)', 'td' => 'private insurance tariff (D)', 'te' => 'private / cash tariff (E)'][$col ?? ''] ?? 'cash tariff';
}

/**
 * patients.insurance_id -> the insurance, on this centre (cached per request).
 * patients.insurance_id points to insurance_patients.id (one row per insurance +
 * category / co-pay: id 3 = MUSA cat 3, id 6 = RSSB 15 %, id 62 = PRIVE), and
 * insurance_patients.insu_id to insurances.id (the name). Where a centre has no
 * insurance_patients table, patients.insurance_id is read as insurances.id.
 * @return array{name:string,categorie:int,percentage:?int}|null
 */
function ncd_patient_insurance_row(int $patientInsuranceId): ?array
{
    static $rows = null;
    if ($patientInsuranceId <= 0) { return null; }
    if ($rows === null) {
        $rows = [];
        try {
            foreach (db()->query('SELECT ip.id, i.insurance, ip.categorie, ip.percentage
                                    FROM ' . MEDISOFT_DB . '.insurance_patients ip
                                    JOIN ' . MEDISOFT_DB . '.insurances i ON i.id = ip.insu_id')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $rows[(int) $r['id']] = ['name' => trim((string) $r['insurance']), 'categorie' => (int) $r['categorie'], 'percentage' => (int) $r['percentage']];
            }
        } catch (\Throwable $e) {
            try {
                foreach (db()->query('SELECT id, insurance FROM ' . MEDISOFT_DB . '.insurances')->fetchAll(PDO::FETCH_ASSOC) as $r) {
                    $rows[(int) $r['id']] = ['name' => trim((string) $r['insurance']), 'categorie' => 0, 'percentage' => null];
                }
            } catch (\Throwable $e2) { error_log('[acts] insurance tables not readable: ' . $e2->getMessage()); }
        }
    }
    return $rows[$patientInsuranceId] ?? null;
}

/** Name of the insurance behind a patients.insurance_id (e.g. "MUSA"). */
function ncd_insurance_name_by_id(int $patientInsuranceId): ?string
{
    $r = ncd_patient_insurance_row($patientInsuranceId);
    return $r ? $r['name'] : null;
}

/** Which acts.* column an insurance is priced from; null = not recognised. */
function ncd_tariff_column(int $insuranceId): ?string
{
    $name = ncd_insurance_name_by_id($insuranceId);
    if ($name !== null) {
        $key = strtoupper(preg_replace('/\s+/', ' ', $name));
        if (isset(NCD_TARIFF_BY_INSURANCE[$key])) { return NCD_TARIFF_BY_INSURANCE[$key]; }
        foreach (NCD_TARIFF_BY_INSURANCE as $k => $c) { if (strpos($key, $k) === 0) { return $c; } }   // "MUSA CAT 2", "RSSB (RAMA)"
        return null;
    }
    // no insurances table / unknown id: the old per-id table
    return NCD_ACT_TARIFF_COLUMN[$insuranceId] ?? null;
}

/**
 * The patient's insurance as Medisoft has it (Medisoft patient id = patients.patient_id).
 * @return array{id:int,insurance:?string,categorie:?int,copay_percent:?int,name:?string,card:?string,column:?string,tariff:string,known:bool}
 */
function ncd_patient_insurance(int $medisoftPatientId): array
{
    $out = ['id' => 0, 'insurance' => null, 'categorie' => null, 'copay_percent' => null, 'name' => null, 'card' => null, 'column' => null, 'tariff' => ncd_tariff_label(null), 'known' => false];
    if ($medisoftPatientId <= 0) { return $out; }
    try {
        $cols = array_flip(array_map('strtolower', array_column(db()->query('SHOW COLUMNS FROM ' . MEDISOFT_DB . '.patients')->fetchAll(PDO::FETCH_ASSOC), 'Field')));
        $sel = 'insurance_id' . (isset($cols['insurance_code']) ? ', insurance_code' : '') . (isset($cols['num_affiliation']) ? ', num_affiliation' : '');
        $st = db()->prepare('SELECT ' . $sel . ' FROM ' . MEDISOFT_DB . '.patients WHERE patient_id = ? LIMIT 1');
        $st->execute([$medisoftPatientId]);
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    } catch (\Throwable $e) {
        error_log('[acts] patient insurance not readable: ' . $e->getMessage());
        return $out;
    }
    $id = (int) ($r['insurance_id'] ?? 0);
    $card = trim((string) ($r['insurance_code'] ?? '')) ?: trim((string) ($r['num_affiliation'] ?? ''));
    $row = ncd_patient_insurance_row($id);
    $col = ncd_tariff_column($id);
    $name = null;
    if ($row) {
        // as Medisoft shows it: "MUSA cat 3", "RSSB 15%", "PRIVE"
        $name = $row['name'] . ($row['categorie'] > 0 ? ' cat ' . $row['categorie'] : (!empty($row['percentage']) ? ' ' . $row['percentage'] . '%' : ''));
    }
    return [
        'id' => $id,
        'insurance' => $row['name'] ?? null,
        'categorie' => $row && $row['categorie'] > 0 ? $row['categorie'] : null,
        'copay_percent' => $row['percentage'] ?? null,
        'name' => $name ?? ($id > 0 ? 'Insurance #' . $id . ' (not in the insurance list)' : 'No insurance recorded'),
        'card' => $card !== '' && $card !== '0' ? $card : null,
        'column' => $col,
        'tariff' => ncd_tariff_label($col ?? 'te'),
        'known' => $col !== null,
    ];
}

function ncd_act_billing(array $actRow, int $insuranceId): array
{
    $t = [
        'ta' => (float)($actRow['ta'] ?? 0),
        'tb' => (float)($actRow['tb'] ?? 0),
        'tc' => (float)($actRow['tc'] ?? 0),
        'td' => (float)($actRow['td'] ?? 0),
        'te' => (float)($actRow['te'] ?? 0),
    ];
    $insured = (int)($actRow['insured'] ?? 0);

    // Cash rate: used when the act is not insurable, when the patient's
    // insurance is not recognised, or when the mapped column carries no price.
    $unit = $t['te'] > 0 ? $t['te'] : $t['ta'];
    $column = null;

    if ($insured === 1) {
        $col = ncd_tariff_column($insuranceId);
        if ($col !== null && $t[$col] > 0) {
            $unit = $t[$col];
            $column = $col;
        }
    }

    // tariff_column says which column the price actually came from (null = the
    // cash fallback), so a mis-billed order can be traced without re-deriving it.
    return ['unit' => $unit, 'insured' => $insured, 'tariff_column' => $column];
}

function ncd_insurance_label(int $insuranceId): ?string
{
    if ($insuranceId <= 0) { return null; }
    return ncd_insurance_name_by_id($insuranceId) ?? 'Other insurance';
}

/** Add link/trace columns on prescriptions once (MySQL has no ADD COLUMN IF NOT EXISTS). */
function ncd_ensure_rx_link_col(PDO $pdo): void
{
    static $done = false; if ($done) return; $done = true;
    try {
        $c = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ncd_prescriptions' AND column_name='medisoft_order_id'")->fetchColumn();
        if (!$c) $pdo->exec("ALTER TABLE ncd_prescriptions ADD COLUMN medisoft_order_id INT NULL, ADD COLUMN medisoft_note VARCHAR(160) NULL");
    } catch (\Throwable $e) { /* ignore */ }
}

function ncd_rx_note(PDO $pdo, int $rxId, string $note): void
{
    try { $pdo->prepare("UPDATE ncd_prescriptions SET medisoft_note=:n WHERE id=:i")->execute([':n' => $note, ':i' => $rxId]); } catch (\Throwable $e) {}
}

/**
 * @return array{status:string, ...}
 */
/** Normalise a drug/product name for matching: lowercase, punctuation out, "5 mg" -> "5mg". */
function ncd_norm_drug(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9%\.]+/', ' ', $s);
    $s = preg_replace('/(\d)\s+(mg|mcg|ug|g|ml|iu)\b/', '$1$2', $s);
    return trim(preg_replace('/\s+/', ' ', $s));
}

/**
 * Strength tokens ("100mcg", "5mg", "2.5ml") found in a drug name or dose.
 * Micro-gram is written half a dozen ways across the two systems - mcg, ug,
 * the micro sign, and (where the byte did not survive an old import) "?g" -
 * so they are all folded onto "mcg" before anything is compared. Without this
 * an inhaler prescribed as "100 mcg/puff" never matched the Medisoft product
 * "salbutamol 100mcg aerosol inhaler", and nothing reached the pharmacy.
 */
function ncd_strength_tokens(string $s): array
{
    $t = strtolower(trim($s));
    if ($t === '') return [];
    // Fold the microgram spellings FIRST, while the punctuation is still there:
    // "250 ?g" and "250 ug" have to become 250mcg before "?" is stripped, or the
    // unit degrades to grams and 250mcg reads as 25g.
    $t = str_replace(["\xc2\xb5", "\xce\xbc"], 'u', $t);       // micro sign / greek mu
    $t = preg_replace('/(\d(?:[.,]\d+)?)\s*(?:mcg|ug|\?g)\b/', '$1 mcg ', $t);
    $t = preg_replace('/(\d),(\d)/', '$1.$2', $t);              // 2,5mg -> 2.5mg
    $t = preg_replace('/[^a-z0-9\.]+/', ' ', $t);
    $t = preg_replace('/(\d(?:\.\d+)?)\s*(mg|mcg|g|ml|iu|%)\b/', '$1$2 ', $t);
    $out = [];
    if (preg_match_all('/(\d+(?:\.\d+)?)(mg|mcg|g|ml|iu|%)/', $t, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $hit) {
            $num = $hit[1];
            // Trim only decimal noise (2.50 -> 2.5). Never touch whole numbers,
            // or 100 becomes 1 and every strength matches every other one.
            if (strpos($num, '.') !== false) { $num = rtrim(rtrim($num, '0'), '.'); }
            if ($num === '') { $num = '0'; }
            $out[] = $num . $hit[2];
        }
    }
    return array_values(array_unique($out));
}

/** Words a Medisoft description may use for a prescribed dosage form. */
function ncd_form_synonyms(string $form): array
{
    $f = strtolower(trim($form));
    if ($f === '') return [];
    $map = [
        'inhaler'    => ['inhaler', 'aerosol', 'puff', 'mdi'],
        'aerosol'    => ['inhaler', 'aerosol'],
        'nebul'      => ['nebul', 'solution for inhalation'],
        'tablet'     => ['tablet', 'tab'],
        'capsule'    => ['capsule', 'caps'],
        'syrup'      => ['syrup', 'suspension', 'solution', 'oral liquid'],
        'suspension' => ['suspension', 'syrup'],
        'injection'  => ['injection', 'inj', 'ampoule', 'amp', 'vial'],
        'cream'      => ['cream', 'ointment'],
        'ointment'   => ['ointment', 'cream'],
        'drop'       => ['drop'],
        'patch'      => ['patch'],
        'suppositor' => ['suppositor'],
    ];
    foreach ($map as $key => $words) {
        if (strpos($f, $key) !== false) return $words;
    }
    return [$f];
}

/**
 * Alternate spellings of the same ingredient. Medisoft's catalogue uses the
 * French/British forms in places ("amoxycillin", "metformine"), so a protocol
 * written in the INN spelling found nothing at all.
 */
function ncd_ingredient_synonyms(string $ing): array
{
    $i = strtolower(trim($ing));
    if ($i === '') return [];
    $sets = [
        ['amoxicillin', 'amoxycillin'],
        ['metformin', 'metformine'],
        ['paracetamol', 'acetaminophen'],
        ['salbutamol', 'albuterol'],
        ['furosemide', 'frusemide'],
        ['aspirin', 'acetylsalicylic', 'acetylsalisylic'],
        ['beclomethasone', 'beclometasone'],
        ['hydrochlorothiazide', 'hydrochlorthiazide'],
    ];
    foreach ($sets as $set) {
        foreach ($set as $word) {
            if (strpos($i, $word) !== false || strpos($word, $i) === 0) {
                return array_values(array_diff($set, [$i]));
            }
        }
    }
    return [];
}

/**
 * Does a stored prod_id actually point at the medicine we think it does?
 *
 * medication_catalog.prod_id and ncd_product_map.prod_id are trusted absolutely
 * by the resolution chain - whatever they say is what the pharmacy dispenses.
 * Every one of the eleven rows in this deployment's formulary pointed at an
 * unrelated medicine (amlodipine -> metronidazole, aspirin -> phenobarbital),
 * so a stored id is now checked against the name before it is believed. A
 * mismatched id is ignored and matching continues by name and strength, which
 * is how the correct product was being found in practice anyway.
 */
function ncd_product_agrees($m, int $prodId, string $expectedName): bool
{
    if ($prodId <= 0) return false;
    $q = mysqli_query($m, "SELECT description FROM " . MEDISOFT_DB . ".products WHERE prod_id = " . $prodId);
    $row = $q ? mysqli_fetch_assoc($q) : null;
    if (!$row) return false;
    $desc = ncd_norm_drug((string) $row['description']);
    $ing  = trim(explode(' ', ncd_norm_drug($expectedName))[0] ?? '');
    if ($ing === '' || strlen($ing) < 4) return true;      // nothing to check against
    if (strpos($desc, $ing) !== false) return true;
    foreach (ncd_ingredient_synonyms($ing) as $alt) {
        if (strpos($desc, $alt) !== false) return true;
    }
    return false;
}

/**
 * A stored mapping is only usable if it is the right medicine AND the right
 * strength. ncd_product_agrees() checks the ingredient alone, which is not
 * enough for a name-keyed mapping: with "Losartan" mapped to the 50 mg product,
 * a prescription for losartan 100 mg resolved to the 50 mg tablet and the
 * patient would have been dispensed half the dose. When the strength disagrees
 * the mapping is refused and matching falls through, which correctly reports
 * the strength as not stocked.
 */
function ncd_product_matches_rx($m, int $prodId, string $expectedName, string $dose): bool
{
    if (!ncd_product_agrees($m, $prodId, $expectedName)) { return false; }
    $want = ncd_strength_tokens($dose);
    if (!$want) { $want = ncd_strength_tokens($expectedName); }
    if (!$want) { return true; }                       // nothing to check
    $q = mysqli_query($m, "SELECT description FROM " . MEDISOFT_DB . ".products WHERE prod_id = " . $prodId);
    $row = $q ? mysqli_fetch_assoc($q) : null;
    if (!$row) { return false; }
    $have = ncd_strength_tokens((string) $row['description']);
    if (!$have) { return true; }                       // product carries no strength
    return (bool) array_intersect($want, $have);
}

/**
 * Resolve the Medisoft product for a prescription-shaped array.
 *
 * Pure lookup: it reads, it never writes and never touches the prescription -
 * so the same code that decides what the pharmacy receives can also be run as
 * a dry audit over the whole formulary (see check_meds.php).
 *
 * $rx needs: drug_name, dose, medication_id, form (or form_id).
 * Returns ['ok'=>true, 'prod_id'=>int] or
 *         ['ok'=>false, 'status'=>'skip', 'reason'=>..., 'note'=>..., 'message'=>...]
 * where 'note' is the short text the caller should persist on the prescription.
 */
function ncd_resolve_rx_product(PDO $pdo, $m, array $rx): array
{
    $prod = null; $blocked = false;

    // Prefer the exact prescribed drug name so a clinician-selected Medisoft
    // product is not replaced by a generic catalog mapping for the ingredient.
    if (!empty($rx['drug_name'])) {
        $st = $pdo->prepare("SELECT DISTINCT prod_id FROM ncd_product_map
            WHERE prod_id IS NOT NULL
              AND (LOWER(TRIM(medisoft_name))=LOWER(TRIM(:d1)) OR LOWER(TRIM(medication_name))=LOWER(TRIM(:d2)))
            ORDER BY prod_id");
        $st->execute([':d1' => $rx['drug_name'], ':d2' => $rx['drug_name']]);
        $candidates = array_values(array_filter(array_map(static fn($r) => isset($r['prod_id']) ? (int) $r['prod_id'] : 0, $st->fetchAll(PDO::FETCH_ASSOC))));
        $candidates = array_values(array_unique($candidates));
        if (count($candidates) === 1 && ncd_product_matches_rx($m, (int) $candidates[0], (string) $rx['drug_name'], (string) ($rx['dose'] ?? ''))) {
            $prod = (int) $candidates[0];
        } elseif (count($candidates) > 1) {
            return ['ok' => false, 'status' => 'skip', 'reason' => 'ambiguous mapping',
                    'note' => 'ambiguous map match for drug name',
                    'message' => '"' . $rx['drug_name'] . '" maps to more than one Medisoft product in ncd_product_map. Fix the mapping.'];
        }

        $dn = mysqli_real_escape_string($m, trim((string) $rx['drug_name']));
        if ($dn !== '') {
            $q = mysqli_query($m, "SELECT prod_id FROM " . MEDISOFT_DB . ".products
                WHERE LOWER(TRIM(description)) = LOWER(TRIM('$dn'))
                ORDER BY prod_id");
            $exact = [];
            while ($q && ($row = mysqli_fetch_assoc($q))) { $exact[] = (int) ($row['prod_id'] ?? 0); }
            $exact = array_values(array_unique(array_filter($exact)));
            if (count($exact) === 1) {
                $prod = (int) $exact[0];
            } elseif (count($exact) > 1) {
                return ['ok' => false, 'status' => 'skip', 'reason' => 'ambiguous product match',
                        'note' => 'ambiguous exact product match in Medisoft',
                        'message' => 'Medisoft has more than one product called exactly "' . $rx['drug_name'] . '".'];
            }
        }
    }

    if (empty($prod) && !empty($rx['medication_id'])) {
        // Generic/local picks fall back to the curated catalog/crosswalk.
        $catRow = $pdo->query("SELECT prod_id, name FROM ncd_medication_catalog WHERE id=" . (int) $rx['medication_id'] . " LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $catProd = (int) ($catRow['prod_id'] ?? 0);
        if ($catProd > 0) {
            // Trust it only if it really is that medicine (see ncd_product_agrees).
            $against = (string) ($rx['drug_name'] ?: ($catRow['name'] ?? ''));
            if (ncd_product_matches_rx($m, $catProd, $against, (string) ($rx['dose'] ?? ''))) { $prod = $catProd; }
        }

        if (empty($prod)) {
            $stMap = $pdo->prepare("SELECT DISTINCT prod_id, match_type FROM ncd_product_map WHERE medication_id = :m ORDER BY prod_id");
            $stMap->execute([':m' => (int) $rx['medication_id']]);
            $nonnull = []; $hasNull = false;
            foreach ($stMap->fetchAll(PDO::FETCH_ASSOC) as $mr) {
                if (!array_key_exists('prod_id', $mr) || $mr['prod_id'] === null) {
                    // An empty prod_id only means "this facility does not stock it"
                    // when the row SAYS so. Treating every unmapped row as blocked
                    // stopped name/strength matching from ever running, so a
                    // medicine would stay unorderable even after Medisoft got it.
                    if (($mr['match_type'] ?? '') === 'blocked') { $hasNull = true; }
                    continue;
                }
                $nonnull[] = (int) $mr['prod_id'];
            }
            $nonnull = array_values(array_unique(array_filter($nonnull)));
            if (count($nonnull) === 1 && ncd_product_matches_rx($m, (int) $nonnull[0], (string) ($rx['drug_name'] ?: ($catRow['name'] ?? '')), (string) ($rx['dose'] ?? ''))) {
                $prod = (int) $nonnull[0];
            } elseif (count($nonnull) > 1) {
                return ['ok' => false, 'status' => 'skip', 'reason' => 'ambiguous mapping',
                        'note' => 'ambiguous medication_id map',
                        'message' => 'This formulary entry maps to more than one Medisoft product.'];
            } elseif ($hasNull) {
                $blocked = true;
            }
        }
    }

    // Strength-aware fallback. Protocol-draft rows carry no medication_id and a
    // bare ingredient name ("Amlodipine" + dose "5 mg"), while Medisoft stocks
    // "amlodipine 5mg tablet" - the exact-name lookups above all miss, so the
    // medicine never reached orders. Match on ingredient AND strength; never
    // guess a strength, because that is what the patient is dispensed.
    if (empty($prod) && !$blocked && !empty($rx['drug_name'])) {
        $ing = ncd_norm_drug((string) $rx['drug_name']);
        $first = trim(explode(' ', $ing)[0] ?? '');
        $want = ncd_strength_tokens((string) ($rx['dose'] ?? ''));
        if (!$want) { $want = ncd_strength_tokens((string) $rx['drug_name']); }
        if ($first !== '' && strlen($first) >= 4) {
            // Try the INN spelling and the catalogue's own variants of it.
            $spellings = array_merge([$first], ncd_ingredient_synonyms($first));
            $byIngredient = [];
            foreach ($spellings as $spelling) {
                if ($byIngredient) { break; }           // first spelling that hits wins
                $esc = mysqli_real_escape_string($m, $spelling);
                $q = mysqli_query($m, "SELECT prod_id, description FROM " . MEDISOFT_DB . ".products
                                        WHERE LOWER(description) LIKE '%$esc%'");
                while ($q && ($row = mysqli_fetch_assoc($q))) {
                    if (strpos(ncd_norm_drug((string) $row['description']), $spelling) === false) { continue; }
                    $byIngredient[(int) $row['prod_id']] = (string) $row['description'];
                }
            }

            $cands = $byIngredient;
            if ($want && $byIngredient) {
                $cands = [];
                foreach ($byIngredient as $pid => $desc) {
                    if (array_intersect($want, ncd_strength_tokens($desc))) { $cands[$pid] = $desc; }
                }
                if (!$cands) {
                    // Right medicine, strength this facility does not stock.
                    $list = implode(', ', array_slice(array_values($byIngredient), 0, 4));
                    return ['ok' => false, 'status' => 'skip', 'reason' => 'strength not stocked',
                            'note' => 'strength not stocked in Medisoft',
                            'message' => '"' . $rx['drug_name'] . ' ' . trim((string) ($rx['dose'] ?? ''))
                                . '" is not a strength stocked in Medisoft. Available: ' . $list
                                . '. Prescribe one of these, or add the product in Medisoft.'];
                }
            }

            // Still more than one? The dosage form usually separates them
            // (salbutamol inhaler vs tablet vs syrup at the same strength).
            if (count($cands) > 1) {
                $formWords = ncd_form_synonyms((string) ($rx['form'] ?? ''));
                if (!$formWords && !empty($rx['form_id'])) {
                    $fn = $pdo->query("SELECT name FROM ncd_dosage_form_catalog WHERE id=" . (int) $rx['form_id'])->fetchColumn();
                    $formWords = ncd_form_synonyms((string) ($fn ?: ''));
                }
                if ($formWords) {
                    $narrowed = [];
                    foreach ($cands as $pid => $desc) {
                        $d = strtolower($desc);
                        foreach ($formWords as $w) {
                            if ($w !== '' && strpos($d, $w) !== false) { $narrowed[$pid] = $desc; break; }
                        }
                    }
                    if (count($narrowed) === 1) { $cands = $narrowed; }
                }
            }

            if (count($cands) === 1) {
                $prod = (int) array_key_first($cands);
            } elseif (count($cands) > 1) {
                $names = implode(', ', array_slice(array_values($cands), 0, 4));
                return ['ok' => false, 'status' => 'skip', 'reason' => 'ambiguous product',
                        'note' => 'several Medisoft products match - choose the exact one',
                        'message' => 'Several Medisoft products match "' . $rx['drug_name'] . '"'
                            . (!$want ? ' (no strength given)' : '') . ': ' . $names
                            . '. Pick the exact medicine (with its strength) and send again.'];
            }
        }
    }

    if (empty($prod)) {
        return ['ok' => false, 'status' => 'skip',
                'reason' => $blocked ? 'blocked' : 'drug not found',
                'note' => $blocked ? 'blocked (not stocked)' : 'drug not found in Medisoft',
                'message' => $blocked
                    ? ('"' . $rx['drug_name'] . '" is mapped as not stocked in Medisoft, so no pharmacy order was created.')
                    : ('"' . $rx['drug_name'] . '"' . (!empty($rx['dose']) ? ' ' . $rx['dose'] : '')
                        . ' does not match any Medisoft product. Pick the medicine from the formulary list (which is mapped), or add the product in Medisoft.')];
    }

    return ['ok' => true, 'prod_id' => (int) $prod];
}

/* ===================== POSOLOGY LINE FOR MEDISOFT (24 Nov 2026) =====================
 * posologies.posologie used to receive only the bare posology code ("1x2"): the dose, form, route and frequency the
 * nurse chose never reached the pharmacy fiche or the printed forms. It now receives the code and its meaning, always
 * STARTING with the code so every reader that looks for "NxM" (rhie-local RhiePosologyParser, quantity maths) still
 * finds it:   "1x2 · 1 tablet, twice a day"
 * When that does not fit the column (30 characters on centres that did not run
 * db/migrations/2026_10_11_posologie_text.sql) only the code is saved, so the insert can never fail on length.
 */
function ncd_poso_amount(string $t): float
{
    $t = trim($t);
    $map = ['¼' => 0.25, '½' => 0.5, '¾' => 0.75];
    if (isset($map[$t])) return $map[$t];
    if (preg_match('~^(\d+)\s*/\s*(\d+)$~', $t, $m) && (int) $m[2]) return (int) $m[1] / (int) $m[2];
    return is_numeric($t) ? (float) $t : 1.0;
}

/** "1x2", "1/2x1", "5ml x3", "1x1 nocte", "1-0-1" -> plain words for the given form, or null when not readable. */
function ncd_posology_meaning(string $code, string $form = ''): ?array
{
    $v = strtolower(trim(str_replace(',', '.', $code)));
    if ($v === '') return null;
    $f = strtolower($form);
    [$one, $many] = str_contains($f, 'capsule') ? ['capsule', 'capsules']
        : (str_contains($f, 'inhal') ? ['puff', 'puffs']
        : ((str_contains($f, 'syrup') || str_contains($f, 'suspension') || str_contains($f, 'inject')) ? ['dose', 'doses'] : ['tablet', 'tablets']));
    $amount = function (float $n) use ($one, $many): string {
        if (abs($n - 0.25) < 1e-9) return 'a quarter of a ' . $one;
        if (abs($n - 0.5) < 1e-9)  return 'half a ' . $one;
        if (abs($n - 0.75) < 1e-9) return 'three quarters of a ' . $one;
        if ($n > 1 && abs(fmod($n, 1.0) - 0.5) < 1e-9) return floor($n) . '½ ' . $many;
        $k = rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
        return $k . ' ' . ($n > 1 ? $many : $one);
    };
    if (preg_match('~^(\d+(?:\.\d+)?|\d+\s*/\s*\d+|[¼½¾])\s*(ml)?\s*[x×*]\s*(\d+)\s*(nocte|night|at night|morning|mane)?$~u', $v, $m)) {
        $per = ncd_poso_amount(preg_replace('~\s+~', '', $m[1]));
        $times = (int) $m[3];
        $dose = !empty($m[2]) ? rtrim(rtrim(number_format($per, 2, '.', ''), '0'), '.') . ' ml' : $amount($per);
        $when = !empty($m[4]) ? (preg_match('~morning|mane~', $m[4]) ? 'in the morning' : 'at night')
            : ($times === 1 ? 'once a day' : ($times === 2 ? 'twice a day' : $times . ' times a day'));
        return ['text' => $dose . ', ' . $when, 'per_day' => $times];
    }
    if (preg_match('~^(\d+(?:/\d+)?|[¼½¾])\s*-\s*(\d+(?:/\d+)?|[¼½¾])\s*-\s*(\d+(?:/\d+)?|[¼½¾])(?:\s*-\s*(\d+(?:/\d+)?|[¼½¾]))?$~u', $v, $m)) {
        $at = ['in the morning', 'at midday', 'in the evening', 'at night'];
        $parts = [];
        foreach ([1, 2, 3, 4] as $i => $g) {
            if (!isset($m[$g]) || $m[$g] === '') continue;
            $n = ncd_poso_amount($m[$g]);
            if ($n > 0) $parts[] = $amount($n) . ' ' . $at[$i];
        }
        return $parts ? ['text' => implode(', ', $parts), 'per_day' => count($parts)] : null;
    }
    return null;
}

/** Times a day a frequency name means (Once daily -> 1 ...), or null. */
function ncd_freq_per_day(string $freq): ?int
{
    $f = strtolower($freq);
    if (preg_match('~twice|\bbd\b|\bbid\b|every\s*12~', $f)) return 2;
    if (preg_match('~three|thrice|\btds\b|\btid\b|every\s*8~', $f)) return 3;
    if (preg_match('~four|\bqds\b|\bqid\b|every\s*6~', $f)) return 4;
    if (preg_match('~once|\bod\b|daily|night|nocte|morning|evening~', $f)) return 1;
    return null;
}

/** Catalogue name of a prescription's form / route / frequency (ids on ncd_prescriptions). */
function ncd_rx_catalog_name(PDO $pdo, string $table, $id): string
{
    if (empty($id)) return '';
    try {
        $st = $pdo->prepare("SELECT name FROM `$table` WHERE id = ? LIMIT 1");
        $st->execute([(int) $id]);
        return trim((string) ($st->fetchColumn() ?: ''));
    } catch (\Throwable $e) { return ''; }
}

/** Real size of MEDISOFT_DB.posologies.posologie (30 on centres that did not run the 2026-10-11 widening). */
function ncd_posologie_max_len($m): int
{
    static $len = null;
    if ($len !== null) return $len;
    $len = 30;
    $q = @mysqli_query($m, "SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.columns WHERE table_schema = '" . mysqli_real_escape_string($m, MEDISOFT_DB) . "' AND table_name = 'posologies' AND column_name = 'posologie'");
    if ($q && ($r = mysqli_fetch_row($q)) && (int) $r[0] > 0) $len = (int) $r[0];
    return $len;
}

/** The full posology line of a prescription, fitted to $max characters. '' when nothing at all is known. */
function ncd_posology_line(PDO $pdo, array $rx, int $max): string
{
    $code  = trim((string) ($rx['instructions'] ?? ''));
    $dose  = trim((string) ($rx['dose'] ?? ''));
    $form  = ncd_rx_catalog_name($pdo, 'ncd_dosage_form_catalog', $rx['form_id'] ?? null);
    $route = ncd_rx_catalog_name($pdo, 'ncd_route_catalog', $rx['route_id'] ?? null);
    $freq  = ncd_rx_catalog_name($pdo, 'ncd_frequency_catalog', $rx['frequency_id'] ?? null);
    $mean  = $code !== '' ? ncd_posology_meaning($code, $form) : null;

    // 24 Nov 2026: only the code and its short meaning are saved, e.g. "1x2 · 1 tablet, twice a day".
    $head = $code !== '' ? $code : trim($dose . ' ' . $freq);
    if ($head === '') return '';
    $line = $mean ? $head . ' · ' . $mean['text'] : $head;
    if (mb_strlen($line) <= $max) return $line;
    return mb_substr($head, 0, $max);
}

/** Duration for posologies.duration: the days prescribed, or '0' (not recorded). Never the quantity. */
function ncd_posology_duration(array $rx): string
{
    $d = (int) ($rx['duration_days'] ?? 0);
    return $d > 0 ? (string) $d : '0';
}

function push_rx_to_medisoft(PDO $pdo, int $rxId): array
{
    try {
        ncd_ensure_rx_link_col($pdo);
        $rx = $pdo->query("SELECT * FROM ncd_prescriptions WHERE id=" . (int)$rxId)->fetch(PDO::FETCH_ASSOC);
        if (!$rx) return ['status' => 'error', 'message' => 'prescription not found'];
        if (in_array($rx['status'], ['draft', 'cancelled'], true)) return ['status' => 'skip', 'reason' => 'status ' . $rx['status']];
        if (!empty($rx['medisoft_order_id'])) {
            // 24 Nov 2026: sending again after changing the posology now updates the pharmacy's posologies line
            // (only this prescription's own order; nothing else is touched). It used to keep the old instruction.
            $out = ['status' => 'exists', 'order_id' => (int)$rx['medisoft_order_id']];
            try {
                $m0 = ncd_medisoft_conn();
                if ($m0) {
                    $line = ncd_posology_line($pdo, $rx, ncd_posologie_max_len($m0));
                    if ($line !== '') {
                        $st = mysqli_prepare($m0, "UPDATE " . MEDISOFT_DB . ".posologies SET posologie = ?, duration = ? WHERE order_id = ? AND (deleted IS NULL OR deleted = 0)");
                        $dur0 = ncd_posology_duration($rx); $oid0 = (int) $rx['medisoft_order_id'];
                        mysqli_stmt_bind_param($st, 'ssi', $line, $dur0, $oid0);
                        mysqli_stmt_execute($st);
                        if (mysqli_stmt_affected_rows($st) > 0) { $out['posology_updated'] = $line; }
                    }
                }
            } catch (\Throwable $e) { error_log('[medications] posology update failed: ' . $e->getMessage()); }
            return $out;
        }

        // patient must be linked to a Medisoft patient
        $mpid = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id=" . (int)$rx['patient_id'])->fetchColumn();
        if (!$mpid) { ncd_rx_note($pdo, $rxId, 'patient not linked to Medisoft'); return ['status' => 'skip', 'reason' => 'patient not linked']; }

        $m = ncd_medisoft_conn();
        // Every failure below is now recorded on the prescription. These paths used
        // to return silently, so a medicine that never reached MEDISOFT_DB.orders
        // left no trace of why — the row simply had no order id and no note.
        if (!$m) { ncd_rx_note($pdo, $rxId, 'medisoft connect failed'); return ['status' => 'error', 'message' => 'medisoft connect failed']; }

        // Product resolution lives in ncd_resolve_rx_product() so the audit
        // script can dry-run the exact same decision without writing anything.
        $res = ncd_resolve_rx_product($pdo, $m, $rx);
        if (empty($res['ok'])) {
            if (!empty($res['note'])) { ncd_rx_note($pdo, $rxId, (string) $res['note']); }
            unset($res['ok'], $res['note']);
            return $res;
        }
        $prod = (int) $res['prod_id'];

        $pr = mysqli_query($m, "SELECT description, unit_price, insured FROM " . MEDISOFT_DB . ".products WHERE prod_id=$prod");
        $prow = $pr ? mysqli_fetch_assoc($pr) : null;
        if (!$prow) { ncd_rx_note($pdo, $rxId, 'product missing in Medisoft'); return ['status' => 'error', 'message' => 'product not found']; }

        $client = (int)$mpid;
        $name   = mysqli_real_escape_string($m, $prow['description']);
        $unit   = (float)$prow['unit_price'];
        $ins    = (int)$prow['insured'];
        $freqName = '';
        if (!empty($rx['frequency_id'])) { $fn = $pdo->query("SELECT name FROM ncd_frequency_catalog WHERE id=" . (int)$rx['frequency_id'])->fetchColumn(); $freqName = $fn ?: ''; }
        // 24 Nov 2026: the whole instruction (code · meaning · dose form · route [· frequency]), fitted to the column.
        $posText = ncd_posology_line($pdo, $rx, ncd_posologie_max_len($m));

        // Required fields are NOT invented any more. Posology used to fall back to
        // "1x1" and quantity to 30 days, so an incomplete prescription reached the
        // pharmacy carrying instructions nobody wrote. Say what is missing instead.
        $missing = [];
        if ($posText === '') { $missing[] = 'posology (dose and frequency, or instructions)'; }
        $qty = (int) ($rx['quantity'] ?: 0);
        if ($qty <= 0) { $qty = (int) ($rx['duration_days'] ?: 0); }
        if ($qty <= 0) { $missing[] = 'quantity or duration'; }
        if ($missing) {
            $msg = 'Missing ' . implode(' and ', $missing);
            ncd_rx_note($pdo, $rxId, substr($msg, 0, 150));
            return ['status' => 'invalid', 'reason' => 'incomplete',
                    'missing' => $missing,
                    'message' => $msg . '. Complete it, then send to pharmacy again.'];
        }

        $pos    = mysqli_real_escape_string($m, $posText);
        // 24 Nov 2026: the prescribed days; '0' = not recorded. It used to fall back to the QUANTITY (60 tablets -> "60" days).
        $dur    = mysqli_real_escape_string($m, ncd_posology_duration($rx));
        // the prescription's own clinical day (ordered_at follows the worklist's
        // selected date), so a back-dated visit's medicines reach that day's fiche
        $rxDay = (!empty($rx['ordered_at']) && preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $rx['ordered_at'])) ? substr((string) $rx['ordered_at'], 0, 10)
               : (function_exists('clinical_date') ? clinical_date() : date('Y-m-d'));
        $rxTs = strtotime($rxDay . ' ' . date('H:i:s')) ?: time();
        $period = date('F-Y', $rxTs); $today = date('Y-m-d', $rxTs); $now = date('Y-m-d H:i:s', $rxTs);
        
        $user_id = resolve_medisoft_user_id($pdo);
        if ($user_id <= 0) {
            ncd_rx_note($pdo, $rxId, 'no medisoft session user resolved');
            return ['status' => 'error', 'message' => 'No Medisoft session user resolved'];
        }

        // ---------------------------------------------------------------
        // Never put the same medicine on the same fiche twice on the same day.
        // Three local prescription rows for one drug (the plan re-sent, or old
        // unpushed rows swept up by the retry) used to become three real
        // pharmacy orders - the patient would be dispensed triple. If an active
        // order for this client/product/day already exists, link this
        // prescription to it instead of inserting another.
        // ---------------------------------------------------------------
        $dupQ = mysqli_query($m, "SELECT order_id FROM " . MEDISOFT_DB . ".orders
            WHERE client_id = '$client' AND item = '$prod' AND type = 'med' AND service = 10
              AND DATE(date) = '$today' AND (deleted IS NULL OR deleted = 0)
            ORDER BY order_id LIMIT 1");
        if ($dupQ && ($dupRow = mysqli_fetch_assoc($dupQ))) {
            $existingOid = (int) ($dupRow['order_id'] ?? 0);
            if ($existingOid > 0) {
                $pdo->prepare('UPDATE ncd_prescriptions SET medisoft_order_id = :o, medisoft_note = :n WHERE id = :i')
                    ->execute([':o' => $existingOid, ':n' => 'linked to existing order today (duplicate avoided)', ':i' => $rxId]);
                return ['status' => 'exists', 'order_id' => $existingOid, 'deduped' => true,
                        'message' => '"' . $prow['description'] . '" is already ordered for this patient today (order ' . $existingOid . '); no second order was created.'];
            }
        }

        mysqli_begin_transaction($m);

        // 24 Nov 2026: never send a medicine the pharmacy cannot give. Out of stock, zero, or a quantity
        // that would take products.qtty below 0 is refused and nothing is written. The row is locked
        // (FOR UPDATE) so two nurses sending at the same moment cannot both take the last units.
        $stkQ = mysqli_query($m, "SELECT qtty FROM " . MEDISOFT_DB . ".products WHERE prod_id = $prod FOR UPDATE");
        $stkRow = $stkQ ? mysqli_fetch_assoc($stkQ) : null;
        $onHand = ($stkRow && $stkRow['qtty'] !== null && $stkRow['qtty'] !== '') ? (float) $stkRow['qtty'] : 0.0;
        if ($onHand <= 0 || $onHand - $qty < 0) {
            mysqli_rollback($m);
            $have = rtrim(rtrim(number_format($onHand, 2, '.', ''), '0'), '.');
            $msg = $onHand <= 0
                ? ('"' . $prow['description'] . '" is out of stock (' . $have . ' in stock). Not sent to pharmacy.')
                : ('Not enough "' . $prow['description'] . '" in stock: ' . $have . ' available, ' . $qty . ' prescribed. Not sent to pharmacy - lower the quantity or choose another medicine.');
            ncd_rx_note($pdo, $rxId, substr('stock: ' . $have . ' on hand, ' . $qty . ' needed', 0, 150));
            return ['status' => 'out_of_stock', 'reason' => $onHand <= 0 ? 'out of stock' : 'insufficient stock',
                    'on_hand' => $onHand, 'quantity' => $qty, 'item_name' => $prow['description'], 'message' => $msg];
        }

        if (!mysqli_query($m, "INSERT INTO " . MEDISOFT_DB . ".orders (client_id,item,type,quantity,unityp,service,period,time,date,status,insured,user)
            VALUES ('$client','$prod','med',$qty,$unit,10,'$period','$now','$today','finished',$ins,'$user_id')")) {
            $e = mysqli_error($m); mysqli_rollback($m);
            ncd_rx_note($pdo, $rxId, 'orders insert failed: ' . substr($e, 0, 110));
            return ['status' => 'error', 'message' => 'orders: ' . $e];
        }
        $oid = mysqli_insert_id($m);
        if (!mysqli_query($m, "INSERT INTO " . MEDISOFT_DB . ".posologies (order_id,client_id,prod_id,item,posologie,duration,date)
            VALUES ($oid,$client,$prod,'$name','$pos','$dur','$today')")) {
            $e = mysqli_error($m); mysqli_rollback($m);
            ncd_rx_note($pdo, $rxId, 'posologies insert failed: ' . substr($e, 0, 105));
            return ['status' => 'error', 'message' => 'posologies: ' . $e];
        }

        if (!mysqli_query($m, "UPDATE " . MEDISOFT_DB . ".products SET qtty = qtty - $qty WHERE prod_id = $prod AND qtty >= $qty")) {
            $e = mysqli_error($m); mysqli_rollback($m);
            ncd_rx_note($pdo, $rxId, 'stock update failed: ' . substr($e, 0, 110));
            return ['status' => 'error', 'message' => 'products stock: ' . $e];
        }
        if (mysqli_affected_rows($m) < 1) {   // stock changed under us: still never go below 0
            mysqli_rollback($m);
            ncd_rx_note($pdo, $rxId, 'stock: not enough at send time');
            return ['status' => 'out_of_stock', 'reason' => 'insufficient stock', 'quantity' => $qty, 'item_name' => $prow['description'],
                    'message' => 'Not enough "' . $prow['description'] . '" in stock for ' . $qty . '. Not sent to pharmacy.'];
        }

        mysqli_commit($m);

        $pdo->prepare("UPDATE ncd_prescriptions SET medisoft_order_id=:o, medisoft_note='pushed to orders' WHERE id=:i")->execute([':o' => $oid, ':i' => $rxId]);
        return ['status' => 'success', 'order_id' => $oid, 'prod_id' => $prod, 'client_id' => $client, 'item_name' => $prow['description'], 'quantity' => $qty, 'unit_price' => $unit];
    } catch (\Throwable $e) {
        try { ncd_rx_note($pdo, $rxId, 'push error: ' . substr($e->getMessage(), 0, 120)); } catch (\Throwable $ignore) {}
        error_log('[medications] push_rx_to_medisoft failed: ' . $e->getMessage());
        return ['status' => 'error', 'message' => $e->getMessage()];
    }
}

/* =========================== LAB REQUEST -> MEDISOFT ===========================
 * Pushes a HEARTS360 ordered lab test into kinyinya.orders as a real lab line
 * (type='laboratoire', service=10 [NCD], discharge=2 [routes to lab], status='1',
 * done=0, item=act_id, unityp=act.ta [CBHI tariff]). Mirrors how Medisoft's lab
 * orders look. Idempotent per lab_order_test via lab_order_tests.medisoft_order_id.
 * A test mapping to several acts (e.g. ALT/AST -> SGOT+SGPT) posts one order each.
 */

/** Add order-link columns on lab_order_tests once (no ADD COLUMN IF NOT EXISTS in MySQL). */
function ncd_ensure_lab_link_col(PDO $pdo): void
{
    static $done = false; if ($done) return; $done = true;
    try {
        $c = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='ncd_lab_order_tests' AND column_name='medisoft_order_id'")->fetchColumn();
        if (!$c) $pdo->exec("ALTER TABLE ncd_lab_order_tests ADD COLUMN medisoft_order_id INT NULL, ADD COLUMN medisoft_note VARCHAR(160) NULL");
    } catch (\Throwable $e) { /* ignore */ }
}

/* ---------------------------------------------------------------- eGFR ---- */
/* Shared by api/lab-results.php (manual result entry) and the Medisoft result
   sync below, so a serum-creatinine result derives an eGFR no matter which
   path it arrived through. function_exists guards keep this file safe to load
   alongside older copies of lab-results.php that still define their own. */

if (!function_exists('egfr_ckdepi_2021')) {
    /** CKD-EPI Creatinine 2021 (race-free). Scr in mg/dL, age in years, sex Male/Female. */
    function egfr_ckdepi_2021(float $scr, float $age, string $sex): ?float
    {
        if ($scr <= 0 || $age <= 0) { return null; }
        $sex = strtolower($sex);
        if ($sex === 'female')      { $k = 0.7; $a = -0.241; $f = 1.012; }
        elseif ($sex === 'male')    { $k = 0.9; $a = -0.302; $f = 1.0; }
        else { return null; } // equation needs a defined sex
        $r = $scr / $k;
        $egfr = 142.0 * pow(min($r, 1.0), $a) * pow(max($r, 1.0), -1.200) * pow(0.9938, $age) * $f;
        return round($egfr, 1);
    }
}

if (!function_exists('egfr_flag')) {
    /** Interpretation flag from an eGFR value (CKD G-stages). */
    function egfr_flag(float $v): string
    {
        if ($v >= 60) { return 'normal'; }   // G1/G2
        if ($v >= 15) { return 'low'; }      // G3a–G4 (reduced)
        return 'critical';                   // G5 (kidney failure)
    }
}

if (!function_exists('is_serum_creatinine')) {
    /** Is this catalog test a serum creatinine? (excludes Urine Albumin-Creatinine ratio.) */
    function is_serum_creatinine(?string $code, ?string $name): bool
    {
        $code = strtoupper((string) $code);
        // Normalise the name first: the Medisoft-synced catalog spells this
        // "Creatinine [creatinine ]", which never matched the exact list below.
        $name = strtolower(trim((string) $name));
        $name = preg_replace('/\[[^\]]*\]|\([^)]*\)/', ' ', $name);
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name !== '' && (strpos($name, 'albumin') !== false || strpos($name, 'urine') !== false
            || strpos($name, 'ratio') !== false || strpos($name, 'uacr') !== false)) { return false; }
        if (strpos($code, 'CREAT') === 0) { return true; }
        return in_array($name, ['creatinine', 'serum creatinine', 'creatinine serum'], true);
    }
}

/**
 * Derive an eGFR from a serum-creatinine result and upsert it as a derived
 * "Estimated GFR" result on the same lab order. Resolves the patient's sex and
 * age locally with a Medisoft fallback (locally, date_of_birth is usually NULL
 * and sex is Medisoft's 1/2 code). Returns the eGFR value, or null when it
 * could not be derived (no sex/age, no EGFR catalog row, non-positive value).
 *
 * Unit handling: values are treated as mg/dL; a unit containing "mol" is
 * converted from µmol/L (÷88.42). A UNITLESS value above 30 is also treated as
 * µmol/L — serum creatinine in mg/dL is never that high in a living patient,
 * while µmol/L values are rarely below 30, so the magnitude identifies the
 * unit when the lab didn't record one (common for Medisoft-synced results).
 */
function ncd_egfr_upsert(PDO $pdo, int $patientId, int $labOrderId, ?int $sourceResultId, float $creatNumeric, ?string $unit): ?float
{
    if ($creatNumeric <= 0) { return null; }

    $pq = $pdo->prepare('SELECT sex, date_of_birth, medisoft_patient_id FROM ncd_patients WHERE id = :p');
    $pq->execute(['p' => $patientId]);
    $p = $pq->fetch() ?: [];

    $sexLabel = null;
    $rawSex = trim((string) ($p['sex'] ?? ''));
    if (in_array($rawSex, ['Male', 'Female'], true)) { $sexLabel = $rawSex; }
    elseif ($rawSex === '1') { $sexLabel = 'Male'; }
    elseif ($rawSex === '2') { $sexLabel = 'Female'; }
    $age = !empty($p['date_of_birth'])
        ? (new DateTime($p['date_of_birth']))->diff(new DateTime('now'))->y : null;

    if (($sexLabel === null || $age === null) && !empty($p['medisoft_patient_id'])) {
        try {
            $mq = $pdo->prepare('SELECT * FROM ' . MEDISOFT_DB . '.view_ncd_clients WHERE patient_id = :id LIMIT 1');
            $mq->execute(['id' => $p['medisoft_patient_id']]);
            $mrow = $mq->fetch() ?: [];
            if ($sexLabel === null) {
                $g = trim((string) ($mrow['gender'] ?? $mrow['sex'] ?? ''));
                if ($g === '1' || strcasecmp($g, 'male') === 0 || strcasecmp($g, 'm') === 0) { $sexLabel = 'Male'; }
                elseif ($g === '2' || strcasecmp($g, 'female') === 0 || strcasecmp($g, 'f') === 0) { $sexLabel = 'Female'; }
            }
            if ($age === null) {
                $a = $mrow['age'] ?? null;
                if ($a !== null && preg_match('/^\d{4}-\d{1,2}-\d{1,2}$/', (string) $a)) {
                    $age = (new DateTime((string) $a))->diff(new DateTime('now'))->y;
                } elseif (is_numeric($a)) {
                    $age = (int) $a;
                } elseif (!empty($mrow['date_of_birth'])) {
                    $age = (new DateTime((string) $mrow['date_of_birth']))->diff(new DateTime('now'))->y;
                }
            }
        } catch (\Throwable $e) { /* Medisoft unreachable → eGFR simply not derived */ }
    }
    if ($sexLabel === null || $age === null || $age <= 0) { return null; }

    $scr = $creatNumeric;                                                    // creatinine in mg/dL …
    if (stripos((string) $unit, 'mol') !== false) { $scr = $scr / 88.42; }   // …or convert µmol/L
    elseif (trim((string) $unit) === '' && $scr > 30.0) { $scr = $scr / 88.42; } // unitless: magnitude ⇒ µmol/L

    $val = egfr_ckdepi_2021($scr, (float) $age, $sexLabel);
    if ($val === null) { return null; }
    $eg = $pdo->query("SELECT id, unit FROM ncd_lab_test_catalog WHERE code='EGFR' OR name='Estimated GFR' LIMIT 1")->fetch();
    if (!$eg) { return null; }
    $egId = (int) $eg['id'];

    // Ensure an eGFR (calculated) test exists on this same order.
    $pdo->prepare('INSERT IGNORE INTO ncd_lab_order_tests (lab_order_id, test_id, specimen_id, status, created_at)
        VALUES (:o, :t, NULL, "result_ready", NOW())')->execute(['o' => $labOrderId, 't' => $egId]);
    $egOt = $pdo->prepare('SELECT id FROM ncd_lab_order_tests WHERE lab_order_id=:o AND test_id=:t LIMIT 1');
    $egOt->execute(['o' => $labOrderId, 't' => $egId]);
    $egOtId = (int) $egOt->fetchColumn();
    if (!$egOtId) { return null; }
    $pdo->prepare('UPDATE ncd_lab_order_tests SET status="result_ready" WHERE id=:id')->execute(['id' => $egOtId]);

    // Upsert the derived eGFR result (linked back to the creatinine result).
    $pdo->prepare('INSERT INTO ncd_lab_results (lab_order_test_id, patient_id, test_id, result_value, result_numeric, result_unit, result_flag, derived_from_id, resulted_by, resulted_at, created_at)
        VALUES (:ot,:p,:t,:val,:num,:unit,:flag,:df,:by,NOW(),NOW())
        ON DUPLICATE KEY UPDATE result_value=VALUES(result_value), result_numeric=VALUES(result_numeric),
          result_unit=VALUES(result_unit), result_flag=VALUES(result_flag), derived_from_id=VALUES(derived_from_id), resulted_at=NOW()')
       ->execute(['ot' => $egOtId, 'p' => $patientId, 't' => $egId, 'val' => (string) $val, 'num' => $val,
         'unit' => ($eg['unit'] ?: 'mL/min/1.73m2'), 'flag' => egfr_flag($val), 'df' => ($sourceResultId ?: null),
         'by' => function_exists('current_user_id') ? current_user_id() : null]);
    return $val;
}

/** Pulls available results from Medisoft into hearts360_v2.lab_results for pending orders. */
function ncd_sync_lab_results(PDO $pdo, int $patientId): void
{
    $pQ = $pdo->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1");
    $pQ->execute(['p' => $patientId]);
    $mpid = $pQ->fetchColumn();
    if (!$mpid) return;
    
    $m = ncd_medisoft_conn();
    if (!$m) return;

    $deletedColumn = mysqli_query($m, "SHOW COLUMNS FROM " . MEDISOFT_DB . ".lab_results LIKE 'deleted'");
    if (!$deletedColumn) {
        error_log('[lab-sync] Could not inspect Medisoft lab_results columns: ' . mysqli_error($m));
        return;
    }
    $deletedFilter = mysqli_num_rows($deletedColumn) > 0 ? ' AND COALESCE(deleted, 0) = 0' : '';
    
    // Find pending lab tests that map to Medisoft
    $stmt = $pdo->prepare("
        SELECT lot.id AS lot_id, lot.lab_order_id, lot.test_id, lot.medisoft_order_id,
               lo.ordered_at, c.act_id, c.unit, c.code AS test_code, c.name AS test_name
        FROM ncd_lab_order_tests lot
        JOIN ncd_lab_orders lo ON lo.id = lot.lab_order_id
        JOIN ncd_lab_test_catalog c ON c.id = lot.test_id
        WHERE lot.status <> 'cancelled'
          AND NOT EXISTS (SELECT 1 FROM ncd_lab_results lr WHERE lr.lab_order_test_id = lot.id)
          AND lo.patient_id = :p AND lo.voided_at IS NULL
    ");
    $stmt->execute(['p' => $patientId]);
    $pending = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($pending as $row) {
        $act_id = (int)($row['act_id'] ?? 0);
        if (!empty($row['medisoft_order_id'])) {
            $poq = mysqli_query($m, "SELECT item, `date` FROM " . MEDISOFT_DB . ".orders WHERE order_id = " . (int)$row['medisoft_order_id'] . " LIMIT 1");
            $por = $poq ? mysqli_fetch_assoc($poq) : null;
            if ($por && (int) ($por['item'] ?? 0) > 0) { $act_id = (int) $por['item']; }
            $pushedDate = substr(trim((string) ($por['date'] ?? '')), 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $pushedDate)) {
                $pushedDate = substr((string) $row['ordered_at'], 0, 10);
            }
            $pushedDate = mysqli_real_escape_string($m, $pushedDate);
            // Medisoft's result form may leave time unset; the linked order's
            // date is the reliable lower bound.
            $resultScope = "DATE(`date`) >= DATE('" . $pushedDate . "')";
        } else {
            // Some existing/manual Medisoft orders have no saved order_id link.
            // Only accept an exact same-day result from the NCD service for the
            // same patient and mapped test, avoiding unrelated old results.
            $orderedDate = substr((string) $row['ordered_at'], 0, 10);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderedDate)) { continue; }
            $orderedDate = mysqli_real_escape_string($m, $orderedDate);
            $resultScope = "service = 10 AND DATE(`date`) = DATE('" . $orderedDate . "')";
        }
        if ($act_id <= 0) {
            $testName = mysqli_real_escape_string($m, trim((string) $row['test_name']));
            if ($testName === '') { continue; }
            $actQ = mysqli_query($m, "SELECT act_id FROM " . MEDISOFT_DB . ".acts
                WHERE type = 'laboratoire' AND (act = '$testName' OR act LIKE '$testName%') LIMIT 1");
            $actRow = $actQ ? mysqli_fetch_assoc($actQ) : null;
            $act_id = (int) ($actRow['act_id'] ?? 0);
            if ($act_id <= 0) { continue; }
        }

        $resQ = mysqli_query($m, "SELECT pos_neg_result, comment, `date` AS result_date, `time` AS result_time
            FROM " . MEDISOFT_DB . ".lab_results
            WHERE client_id = " . (int)$mpid . " AND exam_id = " . $act_id . "
              " . $deletedFilter . " AND " . $resultScope . "
            ORDER BY DATE(`date`) DESC, `time` DESC LIMIT 1");
        if (!$resQ) {
            error_log('[lab-sync] Medisoft result lookup failed for patient ' . (int)$mpid . ', act ' . $act_id . ': ' . mysqli_error($m));
            continue;
        }
        $resRow = $resQ ? mysqli_fetch_assoc($resQ) : null;
        if ($resRow) {
            $posNeg = trim($resRow['pos_neg_result'] ?? '');
            $comment = trim($resRow['comment'] ?? '');
            $val = '';
            if ($posNeg === '1') {
                $val = 'Positive';
            } elseif ($posNeg === '3') {
                $val = 'Negative';
            } elseif ($posNeg === '2') {
                $val = $comment;
            } else {
                $val = $posNeg ?: $comment;
            }
            if ($val === '') continue;
                $num = is_numeric($val) ? (float)$val : null;
                $resultDate = substr((string) ($resRow['result_date'] ?? ''), 0, 10);
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $resultDate)) { $resultDate = date('Y-m-d'); }
                $resultTime = trim((string) ($resRow['result_time'] ?? ''));
                if (preg_match('/^\d{1,2}:\d{2}:\d{2}(?:\.\d+)?$/', $resultTime)) {
                    $dt = $resultDate . ' ' . $resultTime;
                } elseif (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}/', $resultTime)) {
                    $dt = $resultTime;
                } else {
                    $dt = $resultDate . ' 00:00:00';
                }
                
                // Determine result flag from Medisoft data if available
                $flag = 'unknown';
                if (isset($resRow['pos_neg_result'])) {
                    $pn = (int)$resRow['pos_neg_result'];
                    if ($pn === 1) { $flag = 'critical'; }  // Positive
                    elseif ($pn === 3) { $flag = 'normal'; }  // Negative
                    elseif ($pn === 2) { $flag = 'abnormal'; } // Comment-based
                }
                
                $ins = $pdo->prepare("
                    INSERT INTO ncd_lab_results 
                        (lab_order_test_id, patient_id, test_id, result_value, result_numeric, result_unit, result_flag, resulted_by, resulted_at, created_at)
                    VALUES 
                        (:ot, :p, :t, :val, :num, :unit, :flag, NULL, :dt, NOW())
                    ON DUPLICATE KEY UPDATE 
                        result_value=VALUES(result_value), result_numeric=VALUES(result_numeric), result_flag=VALUES(result_flag), resulted_at=VALUES(resulted_at)
                ");
                $ins->execute([
                    'ot' => $row['lot_id'],
                    'p' => $patientId,
                    't' => $row['test_id'],
                    'val' => $val,
                    'num' => $num,
                    'unit' => $row['unit'] ?: '',
                    'flag' => $flag,
                    'dt' => $dt
                ]);

                $pdo->prepare("UPDATE ncd_lab_order_tests SET status = 'result_ready' WHERE id = :id")->execute(['id' => $row['lot_id']]);

                // A serum-creatinine result that arrived via Medisoft derives an
                // eGFR too — same rule as manual entry in api/lab-results.php.
                if ($num !== null && is_serum_creatinine($row['test_code'] ?? null, $row['test_name'] ?? null)) {
                    try {
                        $ridQ = $pdo->prepare('SELECT id FROM ncd_lab_results WHERE lab_order_test_id = :ot');
                        $ridQ->execute(['ot' => $row['lot_id']]);
                        $srcId = (int) $ridQ->fetchColumn();
                        ncd_egfr_upsert($pdo, $patientId, (int) $row['lab_order_id'], $srcId ?: null, (float) $num, $row['unit'] ?? null);
                    } catch (\Throwable $e) { /* derivation is best-effort; the creatinine result stands */ }
                }

                $cUnfinished = $pdo->prepare("SELECT COUNT(*) FROM ncd_lab_order_tests WHERE lab_order_id = :o AND status NOT IN ('result_ready', 'cancelled')");
                $cUnfinished->execute(['o' => $row['lab_order_id']]);
                if ($cUnfinished->fetchColumn() == 0) {
                    $pdo->prepare("UPDATE ncd_lab_orders SET status = 'result_ready', updated_at = NOW() WHERE id = :o")->execute(['o' => $row['lab_order_id']]);
                }
        }
    }
}

/** Pushes Hearts360 vitals into Medisoft vital_sign table. */
function ncd_push_vitals_to_medisoft(PDO $pdo, array $vitalsRow): void
{
    $pQ = $pdo->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1");
    $pQ->execute(['p' => $vitalsRow['patient_id']]);
    $mpid = $pQ->fetchColumn();
    if (!$mpid) return;
    
    $m = ncd_medisoft_conn();
    if (!$m) return;
    
    $date = date('Y-m-d', strtotime($vitalsRow['measured_at'] ?? 'now'));
    $h360_uid = function_exists('current_user_id') ? (int)current_user_id() : 0;
    $uid = 1;
    if ($h360_uid) {
        $uname_q = $pdo->query("SELECT username FROM users WHERE id = $h360_uid")->fetchColumn();
        if ($uname_q) {
            $un_esc = mysqli_real_escape_string($m, $uname_q);
            $q = mysqli_query($m, "SELECT id FROM " . MEDISOFT_DB . ".users WHERE username = '$un_esc' LIMIT 1");
            $r = $q ? mysqli_fetch_assoc($q) : null;
            if ($r) { $uid = (int)$r['id']; }
        }
    }
    
    $map = [
        'systolic_bp' => 11,
        'diastolic_bp' => 12,
        'pulse' => 30,          // 16 Nov 2026: pulse is vital_id 30 and breathing rate 5 everywhere in Medisoft (these two were swapped here)
        'temperature_c' => 29,
        'weight_kg' => 3,
        'height_cm' => 2,
        'bmi' => 1,
        'spo2' => 20,
        'fbs_mg_dl' => 13,
        'rbs_mg_dl' => 13,
        'respiratory_rate' => 5
    ];

    /* the vital_sign table of some centres has no rhie_status column: the old INSERT named it and failed silently there,
       so nothing was ever written. Name it only where it exists. */
    static $hasRhie = null;
    if ($hasRhie === null) {
        $cq = @mysqli_query($m, "SELECT 1 FROM information_schema.columns WHERE table_schema = '" . mysqli_real_escape_string($m, MEDISOFT_DB) . "' AND table_name = 'vital_sign' AND column_name = 'rhie_status' LIMIT 1");
        $hasRhie = ($cq && mysqli_fetch_row($cq)) ? true : false;
    }

    foreach ($map as $col => $vid) {
        if (isset($vitalsRow[$col]) && $vitalsRow[$col] !== null && $vitalsRow[$col] !== '') {
            $val = (float)$vitalsRow[$col];
            // Avoid inserting identical duplicates on the same day
            $q = mysqli_query($m, "SELECT vital_sign_id FROM " . MEDISOFT_DB . ".vital_sign WHERE patient_id = " . (int)$mpid . " AND date = '" . mysqli_real_escape_string($m, $date) . "' AND vital_id = " . (int)$vid . " AND ABS(value - " . $val . ") < 0.01 LIMIT 1");
            if ($q && !mysqli_fetch_assoc($q)) {
                mysqli_query($m, "INSERT INTO " . MEDISOFT_DB . ".vital_sign (patient_id, vital_id, value, created_at, date, service, user_id" . ($hasRhie ? ', rhie_status' : '') . ") VALUES (" . (int)$mpid . ", " . (int)$vid . ", " . $val . ", NOW(), '" . mysqli_real_escape_string($m, $date) . "', 10, " . $uid . ($hasRhie ? ', 0' : '') . ")");
            }
        }
    }
}

function ncd_sync_vitals(PDO $pdo, int $patientId): void
{
    $pQ = $pdo->prepare("SELECT medisoft_patient_id FROM ncd_patients WHERE id = :p LIMIT 1");
    $pQ->execute(['p' => $patientId]);
    $mpid = $pQ->fetchColumn();
    if (!$mpid) return;
    
    $m = ncd_medisoft_conn();
    if (!$m) return;
    
    // Sync from vital_sign table (BP, pulse, temp, weight, height, spo2, respiratory rate)
    $q = mysqli_query($m, "SELECT date, vital_id, value FROM " . MEDISOFT_DB . ".vital_sign WHERE patient_id = " . (int)$mpid . " ORDER BY date ASC, vital_sign_id ASC");
    if (!$q) return;
    
    $grouped = [];
    while ($r = mysqli_fetch_assoc($q)) {
        $date = $r['date'];
        if (!isset($grouped[$date])) $grouped[$date] = [];
        $grouped[$date][$r['vital_id']] = $r['value'];
    }
    

    
    $map = [
        11 => 'systolic_bp',
        12 => 'diastolic_bp',
        30 => 'pulse',          // 16 Nov 2026: pulse is 30, breathing rate 5 (were swapped)
        29 => 'temperature_c',
        3 => 'weight_kg',
        2 => 'height_cm',
        20 => 'spo2',
        13 => 'fbs_mg_dl',
        5 => 'respiratory_rate'
    ];
    
    foreach ($grouped as $date => $v) {
        $cols = [];
        $params = ['p' => $patientId, 'dt' => $date . ' 12:00:00'];
        
        foreach ($map as $vid => $col) {
            if (isset($v[$vid])) {
                $cols[$col] = $v[$vid];
                $params[$col] = $v[$vid];
            }
        }
        if (empty($cols)) continue;
        
        $set = [];
        foreach ($cols as $col => $val) {
            $set[] = "$col = :$col";
        }
        
        $chk = $pdo->prepare("SELECT id FROM ncd_vitals WHERE patient_id = :p AND DATE(measured_at) = :d LIMIT 1");
        $chk->execute(['p' => $patientId, 'd' => $date]);
        $id = $chk->fetchColumn();
        
        if ($id) {
            $updateParams = [];
            foreach ($cols as $col => $val) { $updateParams[$col] = $val; }
            $pdo->prepare("UPDATE ncd_vitals SET " . implode(', ', $set) . " WHERE id = " . (int)$id)->execute($updateParams);
        } else {
            $encQ = $pdo->prepare("SELECT id FROM ncd_encounters WHERE patient_id = :p AND DATE(encounter_date) = :d LIMIT 1");
            $encQ->execute(['p' => $patientId, 'd' => $date]);
            $encId = $encQ->fetchColumn() ?: null;
            
            if (!$encId) {
                // Create a stub encounter for this historical date
                $stmt = $pdo->prepare("INSERT INTO ncd_encounters (patient_id, encounter_type, status, encounter_date, created_at, updated_at) VALUES (:p, 'ncd_followup', 'closed', :dt, NOW(), NOW())");
                $stmt->execute(['p' => $patientId, 'dt' => $date . ' 12:00:00']);
                $encId = $pdo->lastInsertId();
            }
            
            $colNames = implode(', ', array_keys($cols));
            $colVars = implode(', ', array_map(function($c) { return ":$c"; }, array_keys($cols)));
            
            $pdo->prepare("INSERT INTO ncd_vitals (patient_id, encounter_id, measured_at, created_at, " . $colNames . ") VALUES (:p, :enc, :dt, NOW(), " . $colVars . ")")
                ->execute(array_merge($params, ['enc' => $encId]));
        }
    }
}

function ncd_lab_note(PDO $pdo, int $lotId, string $note): void
{
    try { $pdo->prepare("UPDATE ncd_lab_order_tests SET medisoft_note=:n WHERE id=:i")->execute([':n' => $note, ':i' => $lotId]); } catch (\Throwable $e) {}
}

/**
 * Soft-delete an order line in Medisoft orders table so it disappears from
 * patient file views without destroying accounting history.
 */
function ncd_mark_medisoft_order_deleted(int $orderId): bool
{
    if ($orderId <= 0) return false;
    $m = ncd_medisoft_conn();
    if (!$m) return false;
    $oid = (int) $orderId;
    return (bool) @mysqli_query($m, "UPDATE " . MEDISOFT_DB . ".orders SET deleted = 1, deleted_at = NOW() WHERE order_id = $oid");
}

/**
 * Reverse of ncd_mark_medisoft_order_deleted(): un-delete a previously-removed
 * order line and put it back to pending (discharge = 0) so it reappears in the
 * Medisoft laboratory waiting list instead of staying hidden as "discharged".
 * Called from api/lab-tests.php when a cancelled lab test is re-ordered; that
 * call site existed before this function did, so re-adding a removed test was
 * silently failing with a PHP fatal error ("call to undefined function") until
 * this was added.
 */
function ncd_mark_medisoft_order_active(int $orderId): bool
{
    if ($orderId <= 0) return false;
    $m = ncd_medisoft_conn();
    if (!$m) return false;
    $oid = (int) $orderId;
    return (bool) @mysqli_query($m, "UPDATE " . MEDISOFT_DB . ".orders SET deleted = 0, deleted_at = NULL, discharge = 0 WHERE order_id = $oid");
}

/**
 * @return array{status:string, ...}
 */
function push_lab_to_medisoft(PDO $pdo, int $lotId, ?string $orderDate = null): array
{
    // no date given: the selected visit date of this request (2026-09-28)
    if (!$orderDate && function_exists('clinical_date')) { $orderDate = clinical_date(); }
    try {
        ncd_ensure_lab_link_col($pdo);
        $row = $pdo->query("SELECT lot.id, lot.test_id, lot.medisoft_order_id, lo.patient_id
            FROM ncd_lab_order_tests lot JOIN ncd_lab_orders lo ON lo.id = lot.lab_order_id
            WHERE lot.id = " . (int)$lotId)->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['status' => 'error', 'message' => 'order-test not found'];
        if (!empty($row['medisoft_order_id'])) return ['status' => 'exists', 'order_id' => (int)$row['medisoft_order_id']];

        // patient must be linked to a Medisoft patient
        $mpid = $pdo->query("SELECT medisoft_patient_id FROM ncd_patients WHERE id=" . (int)$row['patient_id'])->fetchColumn();
        if (!$mpid) { ncd_lab_note($pdo, $lotId, 'patient not linked to Medisoft'); return ['status' => 'skip', 'reason' => 'patient not linked']; }

        // resolve the primary Medisoft act(s) for this test
        $acts = [];
        $tRow = $pdo->query("SELECT act_id, name, medisoft_mapping FROM ncd_lab_test_catalog WHERE id=" . (int)$row['test_id'])->fetch(PDO::FETCH_ASSOC);
        if ($tRow && !empty($tRow['act_id']) && $tRow['medisoft_mapping'] === 'Yes') {
            $acts = [['act_id' => $tRow['act_id']]];
        } else {
            $testName = $tRow['name'] ?? '';
            $m = ncd_medisoft_conn();
            if (!$m) return ['status' => 'error', 'message' => 'medisoft connect failed'];
            $dn = mysqli_real_escape_string($m, trim((string)$testName));
            $q = mysqli_query($m, "SELECT act_id FROM " . MEDISOFT_DB . ".acts WHERE type='laboratoire' AND (act = '$dn' OR act LIKE '$dn%') LIMIT 1");
            $ar = $q ? mysqli_fetch_assoc($q) : null;
            if ($ar) {
                $acts = [['act_id' => $ar['act_id']]];
            } else {
                ncd_lab_note($pdo, $lotId, 'test not in Medisoft lab catalogue'); return ['status' => 'skip', 'reason' => 'test not mapped'];
            }
        }

        $m = ncd_medisoft_conn();
        if (!$m) return ['status' => 'error', 'message' => 'medisoft connect failed'];

        $client = (int)$mpid;
        $orderTs = $orderDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)
            ? strtotime($orderDate . ' ' . date('H:i:s'))
            : time();
        if ($orderTs === false) { $orderTs = time(); }
        $today = date('Y-m-d', $orderTs);
        $period = date('F-Y', $orderTs);
        $now = date('Y-m-d H:i:s', $orderTs);
        $orderIds = []; $firstOid = null;
        
        $ins_q = mysqli_query($m, "SELECT insurance_id FROM " . MEDISOFT_DB . ".patients WHERE patient_id = $client LIMIT 1");
        $ins_r = $ins_q ? mysqli_fetch_assoc($ins_q) : null;
        $insuId = $ins_r ? (int)$ins_r['insurance_id'] : 0;
        
        $user_id = resolve_medisoft_user_id($pdo);
        if ($user_id <= 0) {
            ncd_lab_note($pdo, $lotId, 'no medisoft session user resolved');
            return ['status' => 'error', 'message' => 'No Medisoft session user resolved'];
        }

        mysqli_begin_transaction($m);
        try {
            // 1. Ensure clientts (visit) exists for today, just like hearts3601 does
            $stmt_ct = mysqli_query($m, "SELECT mouvement_id FROM " . MEDISOFT_DB . ".clientts WHERE client_id = $client AND date = '$today' ORDER BY time DESC LIMIT 1");
            $mouvementId = null;
            if ($stmt_ct && $ct_row = mysqli_fetch_row($stmt_ct)) {
                $mouvementId = $ct_row[0];
            }
            if (!$mouvementId) {
                mysqli_query($m, "INSERT INTO " . MEDISOFT_DB . ".clientts (client_id, service_id, token, date, user_id) VALUES ($client, 10, 1, '$today', $user_id)");
            }

            foreach ($acts as $a) {
                $act = (int)$a['act_id'];
                $ar = mysqli_fetch_assoc(mysqli_query($m, "SELECT ta, tb, tc, td, te, insured FROM " . MEDISOFT_DB . ".acts WHERE act_id=$act"));
                if (!$ar) throw new \Exception("act $act not found in Medisoft");

                $bill = ncd_act_billing($ar, $insuId);
                $unit = (float)$bill['unit'];
                $ins = (int)$bill['insured'];
                // type=laboratoire, service=10 (NCD), discharge=0 (pending — NOT yet processed by
                // the lab), status='1', done=0. The Medisoft laboratory waiting list
                // (lib/section/inservice-labo.php) explicitly filters "discharge NOT IN (2)": in
                // Medisoft's own laboratory module, discharge=2 is what the technician's
                // "Discharge" button sets AFTER results are done — it is a completed/exit flag,
                // not a "route to lab" flag. Pushing new orders with discharge=2 (as this used to)
                // marked them as already discharged, so they never appeared in the pending queue.
                if (!mysqli_query($m, "INSERT INTO " . MEDISOFT_DB . ".orders
                        (client_id,item,type,quantity,unityp,service,period,time,date,status,insured,discharge,done,user)
                     VALUES ('$client','$act','laboratoire',1,$unit,10,'$period','$now','$today','finished',$ins,0,0,'$user_id')")) {
                    throw new \Exception('orders: ' . mysqli_error($m));
                }
                $oid = mysqli_insert_id($m); $orderIds[] = $oid; if ($firstOid === null) $firstOid = $oid;
            }
            mysqli_commit($m);
        } catch (\Exception $e) {
            mysqli_rollback($m);
            $msg = substr($e->getMessage(), 0, 150);
            ncd_lab_note($pdo, $lotId, "error: $msg");
            return ['status' => 'error', 'message' => $e->getMessage()];
        }

        $pdo->prepare("UPDATE ncd_lab_order_tests SET medisoft_order_id=:o, medisoft_note='pushed to lab orders' WHERE id=:i")->execute([':o' => $firstOid, ':i' => $lotId]);
        return ['status' => 'success', 'order_ids' => $orderIds, 'client_id' => $client, 'acts' => array_map('intval', array_column($acts, 'act_id'))];
    } catch (\Throwable $e) {
        $msg = substr($e->getMessage(), 0, 150);
        ncd_lab_note($pdo, $lotId, "error: $msg");
        return ['status' => 'error', 'message' => $e->getMessage()];
    }
}





/**
 * Brings Medisoft lab results into Hearts360 for every patient still waiting on a
 * lab test ordered on $date. The worklist cards and row badges only read the local
 * ncd_lab_results table, which used to be filled only when someone opened the Lab
 * Tests tab or the lab list - so a result the lab had already entered stayed
 * invisible on the worklist until then. Shared by worklist.php and
 * worklist-summary.php; throttled so two requests (or two open tabs) do not both
 * hit Medisoft. Returns the number of tests that got a result (0 when throttled).
 */
function ncd_sync_pending_lab_results(string $date, int $minSeconds = 15): int
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { return 0; }
    $stamp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_labsync_' . $date . '.stamp';
    if (is_file($stamp) && (time() - (int) @filemtime($stamp)) < $minSeconds) { return 0; }
    @touch($stamp);

    $pdo = db();
    $q = $pdo->prepare("SELECT DISTINCT lo.patient_id
        FROM ncd_lab_orders lo
        JOIN ncd_lab_order_tests lot ON lot.lab_order_id = lo.id
       WHERE lo.voided_at IS NULL AND lo.status <> 'cancelled'
         AND DATE(lo.ordered_at) = :d
         AND lot.status <> 'cancelled'
         AND NOT EXISTS (SELECT 1 FROM ncd_lab_results lr WHERE lr.lab_order_test_id = lot.id)
         AND EXISTS (SELECT 1 FROM ncd_lab_test_catalog c WHERE c.id = lot.test_id)");
    $q->execute(['d' => $date]);
    $pids = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    if (!$pids) { return 0; }

    $count = static function () use ($pdo, $date): int {
        $stmt = $pdo->prepare("SELECT COUNT(*)
            FROM ncd_lab_results lr
            JOIN ncd_lab_order_tests lot ON lot.id = lr.lab_order_test_id
            JOIN ncd_lab_orders lo ON lo.id = lot.lab_order_id
            WHERE lo.voided_at IS NULL AND lo.status <> 'cancelled'
              AND DATE(lo.ordered_at) = :d");
        $stmt->execute(['d' => $date]);
        return (int) $stmt->fetchColumn();
    };
    $before = $count();
    foreach ($pids as $pid) {
        try { ncd_sync_lab_results($pdo, $pid); } catch (\Throwable $e) { error_log('[lab-sync] ' . $pid . ': ' . $e->getMessage()); }
    }
    $got = max(0, $count() - $before);
    if ($got > 0) {
        // the cached KPI counts are now stale
        foreach (glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'h360_wlsum_*.json') ?: [] as $f) { @unlink($f); }
    }
    return $got;
}
