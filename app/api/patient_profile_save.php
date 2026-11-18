<?php
// app/api/patient_profile_save.php  (POST JSON: {client_id, ...fields})
// Saves the editable part of a patient's profile (care/patient-profile.php). Whitelisted columns only; the address
// codes, insurance and ids stay read-only here. Requires a logged-in user.
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
ini_set('display_errors', '0');

function pp_out(array $r, int $code = 200): void { http_response_code($code); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['valid_user'])) pp_out(['status' => 'error', 'message' => 'Your session expired. Sign in again.'], 401);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') pp_out(['status' => 'error', 'message' => 'POST only.'], 405);

$in = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($in)) pp_out(['status' => 'error', 'message' => 'Invalid request.'], 400);
$id = (int) ($in['client_id'] ?? 0);
if ($id <= 0) pp_out(['status' => 'error', 'message' => 'client_id is required.'], 400);

$text = ['beneficiary', 'given_name', 'family_name', 'chef', 'father_name', 'mother_name', 'spouse_name', 'tel', 'nida', 'num_affiliation'];
$set = []; $val = [];
foreach ($text as $f) {
    if (array_key_exists($f, $in)) { $set[] = "`$f` = ?"; $val[] = trim((string) $in[$f]); }
}
if (isset($in['beneficiary']) && trim((string) $in['beneficiary']) === '') pp_out(['status' => 'error', 'message' => 'The name cannot be empty.'], 422);
if (array_key_exists('age', $in)) {
    $d = trim((string) $in['age']);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !checkdate((int) substr($d, 5, 2), (int) substr($d, 8, 2), (int) substr($d, 0, 4)) || $d > date('Y-m-d')) {
        pp_out(['status' => 'error', 'message' => 'Date of birth is not a valid past date.'], 422);
    }
    $set[] = '`age` = ?'; $val[] = $d;
}
if (array_key_exists('sex', $in)) {
    if (!in_array((string) $in['sex'], ['1', '2'], true)) pp_out(['status' => 'error', 'message' => 'Choose a sex.'], 422);
    $set[] = '`sex` = ?'; $val[] = (int) $in['sex'];
}
foreach (['disability', 'prisoner'] as $f) {
    if (array_key_exists($f, $in)) { $set[] = "`$f` = ?"; $val[] = !empty($in[$f]) ? 1 : 0; }
}
// insurance (id from `insurances`) and its number
if (array_key_exists('insurance_id', $in)) {
    $iid = (int) $in['insurance_id'];
    $set[] = '`insurance_id` = ?'; $val[] = $iid;
}
if (array_key_exists('insurance_code', $in)) { $set[] = '`insurance_code` = ?'; $val[] = trim((string) $in['insurance_code']); }

// address: the four codes must form one chain (village in cell in sector in district)
if (isset($in['village'])) {
    $d = (int) ($in['district'] ?? 0); $s = (int) ($in['sector'] ?? 0); $c = (int) ($in['cellule'] ?? 0); $v = (int) $in['village'];
    try {
        require_once __DIR__ . '/../../link2.php';
        $chk = (new Database())->connect()->prepare('SELECT 1 FROM villages v JOIN cells_client c ON c.cell_id = v.cell_id JOIN sectors_client s ON s.sector_id = c.sector_id WHERE v.village_id = ? AND c.cell_id = ? AND s.sector_id = ? AND s.district_id = ?');
        $chk->execute([$v, $c, $s, $d]);
        if (!$chk->fetchColumn()) pp_out(['status' => 'error', 'message' => 'The address is not a valid district, sector, cell and village.'], 422);
    } catch (Throwable $e) { pp_out(['status' => 'error', 'message' => 'The address could not be checked.'], 500); }
    foreach (['district' => $d, 'sector' => $s, 'cellule' => $c, 'village' => $v] as $col => $x) { $set[] = "`$col` = ?"; $val[] = $x; }
}
if (!$set) pp_out(['status' => 'error', 'message' => 'Nothing to save.'], 400);

try {
    require_once __DIR__ . '/../../link2.php';
    $pdo = (new Database())->connect();
    $set[] = '`updated_at` = NOW()';
    $val[] = $id;
    $st = $pdo->prepare('UPDATE patients SET ' . implode(', ', $set) . ' WHERE patient_id = ?');
    $st->execute($val);
    pp_out(['status' => 'ok']);
} catch (Throwable $e) {
    error_log('patient_profile_save: ' . $e->getMessage());
    pp_out(['status' => 'error', 'message' => 'The profile could not be saved.'], 500);
}
