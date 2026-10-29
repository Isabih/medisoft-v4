<?php
/* =============================================================================
   records/api/directory.php - Client directory (read-only)
   -----------------------------------------------------------------------------
   GET  q     free text: name, insurance no., client ID, phone, NID, UPID
        ins   insurances.id to filter on ('' = all)
        page  1-based, size 12..96 (default 24)
   ->   {ok:true, data:{rows, total, page, size, pages, facets:[{id,name,n}]}}
   GET  last=1,2,3  -> {ok:true, data:{last:{id:'YYYY-MM-DD'}}}  (latest non-deleted order;
        fetched after the cards render because orders is large)
        {ok:false, error, code}     401 code:'auth' when the session is gone

   Host tables are read only. Insurance goes through insurance_patients
   (patients.insurance_id -> insurance_patients.id -> .insu_id -> insurances.id);
   joining patients.insurance_id straight to insurances is wrong.
   Optional host columns are detected, never assumed.
   ============================================================================= */
error_reporting(E_ERROR);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function dir_out($code, $body) { http_response_code($code); echo json_encode($body, JSON_UNESCAPED_UNICODE); exit; }

if (empty($_SESSION['name'])) dir_out(401, ['ok' => false, 'code' => 'auth', 'error' => 'Your session has ended. Sign in again.']);
session_write_close();

require __DIR__ . '/../../link.php';   /* $dbh (PDO), DB_* */
$dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);   /* named params repeat across OR arms */

$T0 = microtime(true); $tm = ['boot' => round(($T0 - $_SERVER['REQUEST_TIME_FLOAT']) * 1000)]; $lap = function ($k) use (&$tm, &$T0) { $n = microtime(true); $tm[$k] = round(($n - $T0) * 1000); $T0 = $n; };
try {
  /* ---- which optional columns does this centre have? ---- */
  $cols = [];
  foreach ($dbh->query("SELECT TABLE_NAME t, COLUMN_NAME c FROM information_schema.columns
                        WHERE table_schema = DATABASE()
                          AND table_name IN ('patients','insurance_patients','upid_patients','orders')") as $r) {
    $cols[$r['t']][$r['c']] = true;
  }
  $has = function ($t, $c) use ($cols) { return isset($cols[$t][$c]); };
  $ipJoin  = $has('insurance_patients', 'id') && $has('insurance_patients', 'insu_id');
  $hasUpid = $has('upid_patients', 'patient_id') && $has('upid_patients', 'upid');
  $lap('schema');

  /* ---- ?last=1,2,3 : last billed date for up to 96 client ids (loaded after the cards) ---- */
  if (isset($_GET['last'])) {
    $ids = array_slice(array_unique(array_filter(array_map('intval', explode(',', (string) $_GET['last'])))), 0, 96);
    $last = [];
    if ($ids && $has('orders', 'client_id') && $has('orders', 'date')) {
      $del = $has('orders', 'deleted') ? ' AND (deleted = 0 OR deleted IS NULL)' : '';
      foreach ($dbh->query("SELECT client_id, MAX(date) d FROM orders WHERE client_id IN (" . implode(',', $ids) . ") AND date > '1970-01-01' $del GROUP BY client_id") as $r) {
        $last[(int) $r['client_id']] = $r['d'];
      }
    }
    $lap('last');
    dir_out(200, ['ok' => true, 'data' => ['last' => (object) $last, 'known' => $ids, 'ms' => $tm]]);
  }

  /* ---- input ---- */
  $q    = trim((string) ($_GET['q'] ?? ''));
  $q    = mb_substr(preg_replace('/\s+/', ' ', $q), 0, 80);
  $ins  = isset($_GET['ins']) && $_GET['ins'] !== '' ? (int) $_GET['ins'] : null;
  $size = max(12, min(96, (int) ($_GET['size'] ?? 24)));
  $page = max(1, (int) ($_GET['page'] ?? 1));

  /* ---- joins ---- */
  $from = " FROM patients p ";
  if ($ipJoin) {
    $from .= " LEFT JOIN insurance_patients ip ON ip.id = p.insurance_id
               LEFT JOIN insurances i ON i.id = ip.insu_id ";
    $insExpr = 'ip.insu_id';
  } else {
    $from .= " LEFT JOIN insurances i ON 1 = 0 ";   /* cannot resolve safely: show no scheme rather than a wrong one */
    $insExpr = 'NULL';
  }

  /* ---- search ---- */
  $where = []; $args = [];
  if ($q !== '') {
    $nameExpr = "CONCAT_WS(' ', p.given_name, p.family_name, p.beneficiary)";
    foreach (explode(' ', $q) as $k => $tok) {
      $or = ["$nameExpr LIKE :n$k", "p.insurance_code LIKE :n$k"];
      if ($ipJoin) $or[] = "i.insurance LIKE :n$k";
      $args[":n$k"] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $tok) . '%';
      if (ctype_digit($tok)) {
        $or[] = "p.patient_id = :id$k";            $args[":id$k"] = (int) $tok;
        if ($has('patients', 'tel'))  { $or[] = "p.tel LIKE :n$k"; }
        if ($has('patients', 'nida')) { $or[] = "p.nida LIKE :n$k"; }
      }
      if ($hasUpid) {
        $or[] = "EXISTS (SELECT 1 FROM upid_patients u WHERE u.patient_id = p.patient_id AND u.upid LIKE :n$k)";
      }
      $where[] = '(' . implode(' OR ', $or) . ')';
    }
  }
  $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

  /* ---- facets: per scheme, for the current search, ignoring the scheme filter ---- */
  $st = $dbh->prepare("SELECT $insExpr AS id, MAX(i.insurance) AS name, COUNT(*) AS n $from $whereSql GROUP BY $insExpr ORDER BY n DESC");
  $st->execute($args);
  $facets = []; $all = 0;
  foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
    $all += (int) $f['n'];
    $facets[] = ['id' => $f['id'] === null ? null : (int) $f['id'], 'name' => $f['name'] ?? 'Unknown', 'n' => (int) $f['n']];
  }

  $lap('facets');
  /* ---- scheme filter ---- */
  if ($ins !== null) {
    $whereSql .= ($whereSql ? ' AND ' : ' WHERE ') . ($ins === 0 ? "$insExpr IS NULL" : "$insExpr = :ins");
    if ($ins !== 0) $args[':ins'] = $ins;
  }
  $total = $all;
  if ($ins !== null) {
    $total = 0;
    foreach ($facets as $f) if (($ins === 0 && $f['id'] === null) || $f['id'] === $ins) $total = $f['n'];
  }
  $pages = max(1, (int) ceil($total / $size));
  $page  = min($page, $pages);
  $lap('count');
  $off   = ($page - 1) * $size;

  /* ---- page of rows ---- */
  $sel = ['p.patient_id', 'p.given_name', 'p.family_name', 'p.beneficiary', 'p.insurance_code', 'p.age', 'p.sex',
          "$insExpr AS insu_id", 'i.insurance'];
  foreach (['tel', 'created_at'] as $c) if ($has('patients', $c)) $sel[] = "p.$c";
  foreach (['categorie', 'percentage'] as $c) if ($ipJoin && $has('insurance_patients', $c)) $sel[] = "ip.$c AS ins_$c";
  if ($hasUpid) $sel[] = "(SELECT MAX(u.upid) FROM upid_patients u WHERE u.patient_id = p.patient_id) AS upid";
  /* Exact ID hit first, then newest registrations. */
  $order = 'p.patient_id DESC';
  if ($q !== '' && ctype_digit($q)) { $order = "(p.patient_id = :exact) DESC, " . $order; $args[':exact'] = (int) $q; }

  $st = $dbh->prepare('SELECT ' . implode(', ', $sel) . " $from $whereSql ORDER BY $order LIMIT $size OFFSET $off");
  $st->execute($args);
  $raw = $st->fetchAll(PDO::FETCH_ASSOC);

  $lap('rows');
  $rows = [];
  foreach ($raw as $r) {
    $name = trim(($r['given_name'] ?? '') . ' ' . ($r['family_name'] ?? ''));
    if ($name === '') $name = trim((string) ($r['beneficiary'] ?? ''));
    if ($name === '') $name = 'Patient #' . $r['patient_id'];
    $rows[] = [
      'id'        => (int) $r['patient_id'],
      'name'      => $name,
      'sex'       => ((int) $r['sex'] === 1) ? 'M' : (((int) $r['sex'] === 2) ? 'F' : null),
      'age'       => dir_age($r['age'] ?? null),
      'ins_id'    => $r['insu_id'] === null ? null : (int) $r['insu_id'],
      'insurance' => $r['insurance'] ?? null,
      'ins_extra' => dir_ins_extra($r),
      'ins_no'    => (string) ($r['insurance_code'] ?? ''),
      'upid'      => $r['upid'] ?? null,
      'tel'       => isset($r['tel']) ? trim((string) $r['tel']) : null,
      'since'     => !empty($r['created_at']) && $r['created_at'] > '1970-01-01' ? substr($r['created_at'], 0, 10) : null,
    ];
  }

  dir_out(200, ['ok' => true, 'data' => [
    'rows' => $rows, 'total' => $total, 'all' => $all, 'page' => $page, 'size' => $size, 'pages' => $pages,
    'facets' => $facets, 'q' => $q, 'ins' => $ins, 'ms' => $tm,
  ]]);
} catch (Throwable $e) {
  error_log('records/api/directory.php: ' . $e->getMessage());
  dir_out(500, ['ok' => false, 'code' => 'server', 'error' => 'The directory could not be loaded.']);
}

/* patients.age is VARCHAR: an age, a date, or garbage. */
function dir_age($v) {
  $v = trim((string) $v);
  if ($v === '') return null;
  if (ctype_digit($v)) { $n = (int) $v; return ($n >= 1 && $n <= 125) ? $n : null; }   /* '0' is how unknown ages were captured */
  $t = strtotime($v);
  if (!$t || $t > time() || $t < strtotime('-125 years')) return null;
  $d = (new DateTime('@' . $t))->diff(new DateTime());
  return $d->y >= 2 ? $d->y : ($d->y * 12 + $d->m) . ' mo';   /* infants read better in months */
}
function dir_ins_extra($r) {
  $bits = [];
  if (isset($r['ins_categorie']) && trim((string) $r['ins_categorie']) !== '' && (string) $r['ins_categorie'] !== '0') $bits[] = 'cat ' . $r['ins_categorie'];
  if (isset($r['ins_percentage']) && $r['ins_percentage'] !== '' && $r['ins_percentage'] !== null && (float) $r['ins_percentage'] > 0) $bits[] = rtrim(rtrim((string) $r['ins_percentage'], '0'), '.') . '%';
  return $bits ? implode(' · ', $bits) : null;
}
