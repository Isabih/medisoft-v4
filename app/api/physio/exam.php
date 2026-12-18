<?php
/**
 * app/api/physio/exam.php - the Physiotherapy examination of one visit (18 Dec 2026, service 15).
 *   GET  ?patient_id&date&service          -> {ok, exam: row|null, can_write}
 *   POST {patient_id, date, service, field, value}  (Content-Type: application/json) -> saves ONE field, returns the row
 * Table phy_exam (db/migrations/2026_12_18_phy_exam.sql, run by the auto migration). Login required; writing needs a
 * clinical role. Every value is checked here against the same lists the form shows.
 */
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../../../api_auth_guard.php';
require_once __DIR__ . '/../../../link2.php';
require_once __DIR__ . '/_settings.php';   // treatment options (modalities) and session defaults come from Settings

const PHY_WRITE_ROLES = ['doctor', 'nurse', 'midwife', 'dentist', 'physiotherapist', 'paramedical', 'admin', 'titulaire'];

/* field => [type, rule]: int [min,max] | enum [codes] | text maxlen | date | set [codes] */
const PHY_FIELDS = [
    'pain_score'        => ['int', [0, 10]],
    'pain_site'         => ['text', 255],
    'pain_type'         => ['enum', [1, 2, 3, 4, 5, 6]],
    'pain_onset'        => ['enum', [1, 2, 3]],
    'observation'       => ['text', 4000],
    'rom_status'        => ['enum', [1, 2]],
    'rom_note'          => ['text', 4000],
    'strength_grade'    => ['int', [0, 5]],
    'strength_note'     => ['text', 4000],
    'function_level'    => ['enum', [1, 2, 3]],
    'function_note'     => ['text', 4000],
    'special_tests'     => ['text', 4000],
    'physio_diagnosis'  => ['text', 4000],
    'plan_modalities'   => ['set', null],      // codes from Settings > Treatment options (phy_settings.modalities)
    'treatment_plan'    => ['text', 4000],
    'goals'             => ['text', 4000],
    'sessions_planned'  => ['int', [1, 200]],
    'session_frequency' => ['enum', [1, 2, 3, 4]],
    'next_rdv'          => ['date', null],
];

function phy_out(array $r, int $http = 200): void
{
    http_response_code($http);
    echo json_encode($r, JSON_UNESCAPED_UNICODE);
    exit;
}

function phy_key(array $in): array
{
    $pid = (int) ($in['patient_id'] ?? 0);
    $date = (string) ($in['date'] ?? '');
    $svc = (int) ($in['service'] ?? 15);
    if ($pid <= 0) phy_out(['ok' => false, 'error' => 'patient_id is required'], 400);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) phy_out(['ok' => false, 'error' => 'a valid date is required'], 400);
    if ($svc <= 0) $svc = 15;
    return [$pid, $date, $svc];
}

/** The value as it is stored (null = cleared), or throws InvalidArgumentException. */
function phy_clean(string $field, $value)
{
    [$type, $rule] = PHY_FIELDS[$field];
    if ($value === null || (is_string($value) && trim($value) === '') || (is_array($value) && !$value)) return null;
    switch ($type) {
        case 'int':
            if (!is_numeric($value) || (int) $value != $value) throw new InvalidArgumentException('a whole number is expected');
            $v = (int) $value;
            if ($v < $rule[0] || $v > $rule[1]) throw new InvalidArgumentException("between {$rule[0]} and {$rule[1]}");
            return $v;
        case 'enum':
            $v = (int) $value;
            if (!in_array($v, $rule, true)) throw new InvalidArgumentException('not one of the choices');
            return $v;
        case 'set':
            $rule = $GLOBALS['PHY_MOD_CODES'] ?? [];
            $list = is_array($value) ? $value : explode(',', (string) $value);
            $codes = [];
            foreach ($list as $c) {
                $c = (int) $c;
                if (!in_array($c, $rule, true)) throw new InvalidArgumentException('not one of the choices');
                $codes[$c] = $c;
            }
            ksort($codes);
            return $codes ? implode(',', $codes) : null;
        case 'date':
            $s = (string) $value;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) || !strtotime($s)) throw new InvalidArgumentException('a valid date is expected');
            return $s;
        default:
            $s = trim((string) $value);
            if (mb_strlen($s) > $rule) throw new InvalidArgumentException("at most $rule characters");
            return $s;
    }
}

function phy_row(PDO $db, int $pid, string $date, int $svc): ?array
{
    $st = $db->prepare('SELECT * FROM phy_exam WHERE patient_id = ? AND visit_date = ? AND service = ? LIMIT 1');
    $st->execute([$pid, $date, $svc]);
    $r = $st->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

$role = strtolower(trim((string) ($_SESSION['post'] ?? '')));
$canWrite = in_array($role, PHY_WRITE_ROLES, true);

try {
    $db = (new Database())->connect();
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $settings = phy_settings($db);
    /* every code ever listed stays valid (an option switched off in Settings may still be on an older exam) */
    $GLOBALS['PHY_MOD_CODES'] = array_map(fn($x) => (int) $x['code'], $settings['modalities']);
    $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($m === 'GET') {
        [$pid, $date, $svc] = phy_key($_GET);
        phy_out(['ok' => true, 'exam' => phy_row($db, $pid, $date, $svc), 'can_write' => $canWrite,
                 'settings' => ['modalities' => $settings['modalities'], 'default_sessions' => $settings['default_sessions'], 'default_frequency' => $settings['default_frequency']]]);
    }
    if ($m !== 'POST') phy_out(['ok' => false, 'error' => 'Method not allowed'], 405);
    if (stripos((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') !== 0) phy_out(['ok' => false, 'error' => 'Content-Type must be application/json'], 415);   // CSRF guard
    if (!$canWrite) phy_out(['ok' => false, 'error' => 'Your role (' . ($role ?: 'none') . ') may not record the physiotherapy examination'], 403);
    $in = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($in)) phy_out(['ok' => false, 'error' => 'Invalid JSON'], 400);
    [$pid, $date, $svc] = phy_key($in);
    $field = (string) ($in['field'] ?? '');
    if (!isset(PHY_FIELDS[$field])) phy_out(['ok' => false, 'error' => 'Unknown field'], 400);
    try {
        $value = phy_clean($field, $in['value'] ?? null);
    } catch (InvalidArgumentException $e) {
        phy_out(['ok' => false, 'error' => 'Not saved: ' . $e->getMessage()], 400);
    }
    $chk = $db->prepare('SELECT 1 FROM patients WHERE patient_id = ? LIMIT 1');
    $chk->execute([$pid]);
    if (!$chk->fetchColumn()) phy_out(['ok' => false, 'error' => 'Unknown patient'], 404);
    $uid = (int) ($_SESSION['user_id'] ?? 0);
    /* $field is from the PHY_FIELDS whitelist above, never from the request as such */
    $sql = "INSERT INTO phy_exam (patient_id, visit_date, service, `$field`, created_by, updated_by) VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE `$field` = VALUES(`$field`), updated_by = VALUES(updated_by)";
    $db->prepare($sql)->execute([$pid, $date, $svc, $value, $uid, $uid]);
    phy_out(['ok' => true, 'exam' => phy_row($db, $pid, $date, $svc)]);
} catch (Throwable $e) {
    error_log('[physio exam] ' . $e->getMessage());
    $missing = stripos($e->getMessage(), "doesn't exist") !== false;
    phy_out(['ok' => false, 'error' => $missing
        ? 'The physiotherapy table is not installed yet (db/migrations/2026_12_18_phy_exam.sql runs by itself on the next page load; see db/migrations/migrate.log)'
        : 'Server error: nothing was saved'], 500);
}
