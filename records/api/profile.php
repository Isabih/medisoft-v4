<?php
/* =============================================================================
   records/api/profile.php - Patient profile (read + save)
   -----------------------------------------------------------------------------
   GET  ?id=N                        -> {ok, data:{profile, version, options}}
   GET  ?geo=sectors|cells|villages&parent=ID -> {ok, data:[{id,name}]}
   POST ?id=N  JSON {version, changes:{field:value,...}}   header X-CSRF-Token
                                     -> {ok, data:{profile, version, saved:[fields]}}
        409 code:'conflict'  someone saved this client after it was opened
        422 code:'invalid'   {errors:{field:message}}

   Replaces the save in nu1.php, which wrote to columns that do not exist in
   `patients` (categorie, insurance, police, user) and so never saved.
   Rules:
     - only fields listed in PROFILE_FIELDS can be written, only if the column exists
     - only the fields the user changed are sent and written
     - sex 1/2, disability & prisoner 0/1, address ids must form one chain
       district > sector > cell > village, insurance_id must exist in insurance_patients
     - optimistic lock on updated_at; the row is locked while it is checked
   ============================================================================= */
error_reporting(E_ERROR);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function pf_out($code, $body) { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['name'])) pf_out(401, ['ok' => false, 'code' => 'auth', 'error' => 'Your session has ended. Sign in again.']);
$csrf = (string) ($_SESSION['rec_csrf'] ?? '');
session_write_close();

require __DIR__ . '/../../link.php';   /* $dbh (PDO) */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

/* field => [column, kind, max length | null] */
const PROFILE_FIELDS = [
  'given_name'      => ['given_name', 'text', 150],
  'family_name'     => ['family_name', 'text', 150],
  'beneficiary'     => ['beneficiary', 'text', 200],
  'sex'             => ['sex', 'sex', null],
  'age'             => ['age', 'dob', 50],
  'tel'             => ['tel', 'phone', 30],
  'nida'            => ['nida', 'text', 50],
  'insurance_id'    => ['insurance_id', 'insurance', null],
  'insurance_code'  => ['insurance_code', 'text', 80],
  'num_affiliation' => ['num_affiliation', 'text', 50],
  'serie'           => ['serie', 'text', 30],
  'adherent'        => ['adherent', 'text', 200],
  'chef'            => ['chef', 'text', 200],
  'famille'         => ['famille', 'text', 50],
  'department_aff'  => ['department_aff', 'text', 80],
  'district'        => ['district', 'geo', null],
  'sector'          => ['sector', 'geo', null],
  'cell'            => ['cellule', 'geo', null],
  'village'         => ['village', 'geo', null],
  'father_name'     => ['father_name', 'text', 200],
  'mother_name'     => ['mother_name', 'text', 200],
  'spouse_name'     => ['spouse_name', 'text', 200],
  'disability'      => ['disability', 'flag', null],
  'prisoner'        => ['prisoner', 'flag', null],
];

try {
  $cols = [];
  foreach ($dbh->query("SELECT COLUMN_NAME c, IS_NULLABLE n FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'patients'") as $r) {
    $cols[$r['c']] = $r['n'] === 'YES';
  }
  $fields = array_filter(PROFILE_FIELDS, function ($f) use ($cols) { return array_key_exists($f[0], $cols); });

  /* ---- geography lists for the cascade ---- */
  if (isset($_GET['geo'])) {
    $parent = (int) ($_GET['parent'] ?? 0);
    $map = [
      'sectors'  => "SELECT sector_id id, sector name FROM sectors_client WHERE district_id = ? ORDER BY sector",
      'cells'    => "SELECT cell_id id, cell name FROM cells_client WHERE sector_id = ? ORDER BY cell",
      'villages' => "SELECT village_id id, village name FROM villages WHERE cell_id = ? ORDER BY village",
    ];
    if (!isset($map[$_GET['geo']])) pf_out(400, ['ok' => false, 'error' => 'Unknown list.']);
    $st = $dbh->prepare($map[$_GET['geo']]);
    $st->execute([$parent]);
    pf_out(200, ['ok' => true, 'data' => $st->fetchAll(PDO::FETCH_ASSOC)]);
  }

  $id = (int) ($_GET['id'] ?? 0);
  if ($id <= 0) pf_out(400, ['ok' => false, 'error' => 'Missing client id.']);

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    /* ---- save ---- */
    $tok = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($csrf === '' || !hash_equals($csrf, $tok)) pf_out(403, ['ok' => false, 'code' => 'csrf', 'error' => 'This page is out of date. Reload it and try again.']);
    $in = json_decode(file_get_contents('php://input'), true);
    if (!is_array($in) || !is_array($in['changes'] ?? null)) pf_out(400, ['ok' => false, 'error' => 'Nothing to save.']);
    $changes = $in['changes'];
    $unknown = array_diff(array_keys($changes), array_keys($fields));
    if ($unknown) pf_out(400, ['ok' => false, 'error' => 'These fields cannot be changed here: ' . implode(', ', $unknown)]);
    if (!$changes) pf_out(400, ['ok' => false, 'error' => 'Nothing changed.']);

    list($set, $errors) = pf_validate($dbh, $changes, $fields, $cols);
    if ($errors) pf_out(422, ['ok' => false, 'code' => 'invalid', 'error' => 'Some fields need attention.', 'errors' => $errors]);

    $dbh->beginTransaction();
    $st = $dbh->prepare("SELECT CAST(updated_at AS CHAR) v FROM patients WHERE patient_id = ? FOR UPDATE");
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) { $dbh->rollBack(); pf_out(404, ['ok' => false, 'error' => 'Client not found.']); }
    if ((string) $row['v'] !== (string) ($in['version'] ?? '')) {
      $dbh->rollBack();
      pf_out(409, ['ok' => false, 'code' => 'conflict', 'error' => 'Someone else saved this profile after you opened it. Reload to see their changes, then redo yours.']);
    }
    $sql = []; $args = [];
    foreach ($set as $col => $val) { $sql[] = "`$col` = ?"; $args[] = $val; }
    if (array_key_exists('updated_at', $cols)) $sql[] = '`updated_at` = NOW()';
    $args[] = $id;
    try {
      $dbh->prepare('UPDATE patients SET ' . implode(', ', $sql) . ' WHERE patient_id = ?')->execute($args);
    } catch (PDOException $e) {
      $dbh->rollBack();
      if ($e->getCode() === '23000' && isset($set['nida'])) {
        $st = $dbh->prepare("SELECT patient_id FROM patients WHERE nida = ? AND patient_id <> ? LIMIT 1");
        $st->execute([$set['nida'], $id]);
        $other = $st->fetchColumn();
        pf_out(422, ['ok' => false, 'code' => 'invalid', 'error' => 'Some fields need attention.',
                     'errors' => ['nida' => 'This NID is already used' . ($other ? ' by client #' . (int) $other : '') . '.']]);
      }
      throw $e;
    }
    $dbh->commit();
    error_log(sprintf('records/profile: %s updated patient %d fields=%s', $_SESSION['name'] ?? '?', $id, implode(',', array_keys($changes))));
    $p = pf_load($dbh, $id, $fields, $cols);
    pf_out(200, ['ok' => true, 'data' => $p + ['saved' => array_keys($changes)]]);
  }

  /* ---- read ---- */
  $p = pf_load($dbh, $id, $fields, $cols);
  if (!$p) pf_out(404, ['ok' => false, 'error' => 'Client not found.']);
  $p['options'] = pf_options($dbh, $p['profile']);
  $p['editable'] = array_keys($fields);
  pf_out(200, ['ok' => true, 'data' => $p]);

} catch (Throwable $e) {
  if (isset($dbh) && $dbh->inTransaction()) $dbh->rollBack();
  error_log('records/api/profile.php: ' . $e->getMessage());
  pf_out(500, ['ok' => false, 'code' => 'server', 'error' => 'The profile could not be loaded or saved.']);
}

/* ============================================================== helpers == */

function pf_load(PDO $dbh, $id, array $fields, array $cols) {
  $sel = ['p.patient_id', 'CAST(p.updated_at AS CHAR) AS version'];
  foreach ($fields as $key => $f) $sel[] = "p.`{$f[0]}` AS `$key`";
  foreach (['created_at', 'marital_status', 'client_id'] as $c) if (array_key_exists($c, $cols)) $sel[] = $c === 'created_at' ? "CAST(p.created_at AS CHAR) AS created_at" : "p.`$c`";
  $st = $dbh->prepare('SELECT ' . implode(', ', $sel) . ",
      i.insurance AS ins_name, ip.insu_id AS ins_scheme, ip.categorie AS ins_cat, ip.percentage AS ins_pct,
      d.district AS district_name, s.sector AS sector_name, c.cell AS cell_name, v.village AS village_name,
      (SELECT MAX(u.upid) FROM upid_patients u WHERE u.patient_id = p.patient_id) AS upid
    FROM patients p
    LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
    LEFT JOIN insurances i ON i.id = ip.insu_id
    LEFT JOIN districts_client d ON d.district_id = p.district
    LEFT JOIN sectors_client s ON s.sector_id = p.sector
    LEFT JOIN cells_client c ON c.cell_id = p.cellule
    LEFT JOIN villages v ON v.village_id = p.village
    WHERE p.patient_id = ?");
  $st->execute([$id]);
  $r = $st->fetch(PDO::FETCH_ASSOC);
  if (!$r) return null;
  $version = $r['version']; unset($r['version']);
  foreach (['sex', 'disability', 'prisoner', 'insurance_id', 'district', 'sector', 'cell', 'village', 'ins_scheme', 'ins_cat', 'ins_pct', 'patient_id'] as $k) {
    if (isset($r[$k]) && $r[$k] !== null && $r[$k] !== '') $r[$k] = (int) $r[$k];
  }
  $r['dob'] = pf_dob($r['age'] ?? '');
  return ['profile' => $r, 'version' => $version];
}

/* patients.age holds a date, an age in years, or garbage. */
function pf_dob($v) {
  $v = trim((string) $v);
  if ($v === '') return ['kind' => 'none'];
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v)) return ['kind' => 'date', 'date' => $v];
  if (ctype_digit($v)) return ['kind' => 'years', 'years' => (int) $v];
  $t = strtotime($v);
  if ($t) return ['kind' => 'date', 'date' => date('Y-m-d', $t)];
  return ['kind' => 'raw'];
}

function pf_options(PDO $dbh, array $p) {
  $o = [];
  $o['insurances'] = $dbh->query("SELECT ip.id, ip.insu_id AS scheme, i.insurance AS name, ip.categorie AS cat, ip.percentage AS pct
                                  FROM insurance_patients ip LEFT JOIN insurances i ON i.id = ip.insu_id
                                  ORDER BY i.insurance, ip.categorie, ip.percentage, ip.id")->fetchAll(PDO::FETCH_ASSOC);
  $o['districts'] = $dbh->query("SELECT district_id id, district name FROM districts_client ORDER BY district")->fetchAll(PDO::FETCH_ASSOC);
  $lists = [
    'sectors'  => ['district', "SELECT sector_id id, sector name FROM sectors_client WHERE district_id = ? ORDER BY sector"],
    'cells'    => ['sector',   "SELECT cell_id id, cell name FROM cells_client WHERE sector_id = ? ORDER BY cell"],
    'villages' => ['cell',     "SELECT village_id id, village name FROM villages WHERE cell_id = ? ORDER BY village"],
  ];
  foreach ($lists as $k => $l) {
    $o[$k] = [];
    if (!empty($p[$l[0]])) { $st = $dbh->prepare($l[1]); $st->execute([(int) $p[$l[0]]]); $o[$k] = $st->fetchAll(PDO::FETCH_ASSOC); }
  }
  $o['zones'] = [['Z', 'Zone'], ['HZ', 'Hors zone'], ['HD', 'Hors district']];
  return $o;
}

function pf_validate(PDO $dbh, array $changes, array $fields, array $cols) {
  $set = []; $err = [];
  foreach ($changes as $key => $val) {
    list($col, $kind, $max) = $fields[$key];
    $nullable = !empty($cols[$col]);
    if (is_array($val) || is_object($val)) { $err[$key] = 'Invalid value.'; continue; }
    $val = is_string($val) ? trim(preg_replace('/\s+/u', ' ', $val)) : $val;
    switch ($kind) {
      case 'text':
        if ($max && mb_strlen((string) $val) > $max) { $err[$key] = "At most $max characters."; break; }
        if ($key === 'beneficiary' && $val === '') { $err[$key] = 'The name cannot be empty.'; break; }
        $set[$col] = ($val === '' && $nullable) ? null : (string) $val;
        break;
      case 'phone':
        if ($val !== '' && !preg_match('/^\+?[0-9 ]{7,20}$/', (string) $val)) { $err[$key] = 'Digits only, e.g. 0788 123 456.'; break; }
        $set[$col] = $val === '' ? ($nullable ? null : '') : preg_replace('/\s+/', '', (string) $val);
        break;
      case 'sex':
        if (!in_array((int) $val, [1, 2], true)) { $err[$key] = 'Choose male or female.'; break; }
        $set[$col] = (int) $val;
        break;
      case 'flag':
        if (!in_array((string) $val, ['0', '1'], true) && !in_array($val, [0, 1, true, false], true)) { $err[$key] = 'Yes or no.'; break; }
        $set[$col] = (int) (bool) $val;
        break;
      case 'dob':
        if ($val === '') { $set[$col] = ''; break; }
        $d = DateTime::createFromFormat('!Y-m-d', (string) $val);
        if (!$d || $d->format('Y-m-d') !== $val) { $err[$key] = 'Use a full date.'; break; }
        if ($d > new DateTime('today')) { $err[$key] = 'The date of birth is in the future.'; break; }
        if ($d < new DateTime('-125 years')) { $err[$key] = 'The date of birth is too far back.'; break; }
        $set[$col] = $val;
        break;
      case 'insurance':
        $st = $dbh->prepare("SELECT 1 FROM insurance_patients WHERE id = ?");
        $st->execute([(int) $val]);
        if (!$st->fetchColumn()) { $err[$key] = 'Choose an insurance from the list.'; break; }
        $set[$col] = (int) $val;
        break;
      case 'geo':
        $set[$col] = (int) $val;
        break;
    }
  }
  /* Address: all four together, and they must form one chain. */
  $geo = array_intersect_key($changes, array_flip(['district', 'sector', 'cell', 'village']));
  if ($geo) {
    foreach (['district', 'sector', 'cell', 'village'] as $g) if (empty($changes[$g])) $err[$g] = 'Choose the ' . $g . '.';
    if (!array_intersect_key($err, array_flip(['district', 'sector', 'cell', 'village']))) {
      $st = $dbh->prepare("SELECT 1 FROM villages v
                             JOIN cells_client c ON c.cell_id = v.cell_id
                             JOIN sectors_client s ON s.sector_id = c.sector_id
                           WHERE v.village_id = ? AND c.cell_id = ? AND s.sector_id = ? AND s.district_id = ?");
      $st->execute([(int) $changes['village'], (int) $changes['cell'], (int) $changes['sector'], (int) $changes['district']]);
      if (!$st->fetchColumn()) $err['village'] = 'This village is not in the chosen cell, sector and district.';
    }
  }
  return [$set, $err];
}
