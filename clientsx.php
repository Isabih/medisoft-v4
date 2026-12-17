<?php require_once __DIR__ . '/config/user_privileges.php'; ms_require_page('clients'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
/* =============================================================================
   clientsx.php - Client records (consumption history per client)
   -----------------------------------------------------------------------------
   UI redesign on the Medisoft template kit (records/assets = private copy).
   Back end unchanged:
     - same session / idle guard and user lookup as head.php
     - same POST field (client_id)
     - same internal call to app/api/clientsx_api.php
     - same links: fiche_display_client.php?client=  and  nu1.php?client_id2=
   Everything below the data block is presentation only.
   ============================================================================= */
error_reporting(E_PARSE | E_ERROR);
include(__DIR__ . '/link.php');
session_start();
if (!$_SESSION['name']) {
  header("Location: login.php");
  exit;
}
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: logout.php");
  }
}
$_SESSION['timeout'] = time();
if (empty($_SESSION['rec_csrf'])) $_SESSION['rec_csrf'] = bin2hex(random_bytes(16));   /* profile saves */
$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if ($select_query_run) {
  if (mysqli_num_rows($select_query_run) > 0) {
    $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
    $use_id = $row['id'];
    $post = $row['post'];
  } else {
    die('Error in the SELECT query' . mysqli_error($link));
  }
}

/* ---------------------------------------------------------------- data --- */
$searched = isset($_POST['client_id']);
$clientId = $searched ? (int) $_POST['client_id'] : 0;
$patients = null;
$apiError = '';

if ($searched) {
  ob_start();
  $_GET['client_id'] = $clientId;
  include(__DIR__ . '/app/api/clientsx_api.php');
  $json = ob_get_clean();
  /* The API file sends a JSON Content-Type; this page is HTML, so reset it. */
  if (!headers_sent()) header('Content-Type: text/html; charset=utf-8');
  $patients = json_decode($json, true);
  if (isset($patients['error'])) {
    $apiError = (string) $patients['error'];
    $patients = [];
  }
  if (!is_array($patients)) $patients = [];
}

/* ------------------------------------------------------- view helpers --- */
function rec_h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function rec_num($n) {
  $n = (float) $n;
  return number_format($n, floor($n) == $n ? 0 : 2, '.', ',');
}
function rec_initials($name) {
  $parts = preg_split('/\s+/', trim((string) $name));
  $i = '';
  foreach ($parts as $p) { if ($p !== '') $i .= mb_strtoupper(mb_substr($p, 0, 1)); if (mb_strlen($i) >= 2) break; }
  return $i !== '' ? $i : '?';
}
function rec_date_label($d) {
  $t = strtotime((string) $d);
  if (!$t) return (string) $d;
  $today = strtotime(date('Y-m-d'));
  if ($t == $today) return 'Today · ' . date('d M Y', $t);
  if ($t == $today - 86400) return 'Yesterday · ' . date('d M Y', $t);
  return date('D d M Y', $t);
}
/* orders.time is a full datetime; under a day heading only the clock matters. */
function rec_clock($t) {
  $t = (string) $t;
  return preg_match('/(\d{1,2}:\d{2})(:\d{2})?\s*$/', $t, $m) ? $m[1] : $t;
}
function rec_type($t) {
  static $map = [
    'med'             => ['Medicines',      'pill'],
    'consommable'     => ['Consumables',    'stock'],
    'consultation'    => ['Consultation',   'stethoscope'],
    'laboratoire'     => ['Laboratory',     'flask'],
    'soins'           => ['Nursing care',   'heart'],
    'hospitalisation' => ['Hospitalisation','bed'],
    'ambulance'       => ['Ambulance',      'transfer'],
  ];
  $t = (string) $t;
  if (isset($map[$t])) return ['key' => $t, 'label' => $map[$t][0], 'icon' => $map[$t][1]];
  $key = 'x-' . (preg_replace('/[^a-z0-9]+/', '', strtolower($t)) ?: 'other');
  return ['key' => $key, 'label' => $t !== '' ? ucfirst($t) : 'Other', 'icon' => 'file'];
}

/* Flatten orders -> item rows, newest first, grouped by consumption date. */
function rec_build($patient) {
  $rows = [];
  foreach (($patient['orders'] ?? []) as $order) {
    $type = rec_type($order['type'] ?? '');
    foreach (($order['details'] ?? []) as $d) {
      $rows[] = [
        'designation' => (string) ($d['designation'] ?? ''),
        'qty'   => (float) ($d['quantity'] ?? 0),
        'price' => (float) ($d['unityp'] ?? 0),
        'total' => (float) ($d['quantity'] ?? 0) * (float) ($d['unityp'] ?? 0),
        'date'  => (string) ($d['date'] ?? ''),
        'time'  => (string) ($d['time'] ?? ''),
        'user'  => (string) ($order['username'] ?? ''),
        'type'  => $type,
      ];
    }
  }
  usort($rows, function ($a, $b) {
    return strcmp($b['date'] . ' ' . $b['time'], $a['date'] . ' ' . $a['time']);
  });
  $groups = []; $types = []; $sum = 0;
  foreach ($rows as $r) {
    $groups[$r['date']][] = $r;
    $k = $r['type']['key'];
    if (!isset($types[$k])) $types[$k] = ['label' => $r['type']['label'], 'icon' => $r['type']['icon'], 'n' => 0, 'sum' => 0];
    $types[$k]['n']++;
    $types[$k]['sum'] += $r['total'];
    $sum += $r['total'];
  }
  uasort($types, function ($a, $b) { return $b['sum'] <=> $a['sum']; });
  return ['rows' => $rows, 'groups' => $groups, 'types' => $types, 'sum' => $sum,
          'visits' => count($groups), 'last' => $rows ? $rows[0]['date'] : ''];
}

$ver = '20261011a';
$userName = (string) ($_SESSION['name'] ?? '');
$userRole = (string) ($post ?? ($_SESSION['post'] ?? ''));
?>
<?php
/* Record view: the old clientsx.php output, reused by the full page and by the modal (partial=1). */
function rec_render_record($apiError, $patients, $clientId, $userName) {
?>
<?php if ($apiError !== ''): ?>
      <div class="alert-box danger"><span class="h-icon" data-icon="alert"></span><div><b>Could not load the record</b><?= rec_h($apiError) ?></div></div>

<?php elseif (empty($patients)): ?>
      <div class="panel">
        <div class="empty-state">
          <span class="h-icon" data-icon="user-x"></span>
          <h4>No client with ID #<?= (int) $clientId ?></h4>
          <p>Check the number and try again.</p>
        </div>
      </div>

<?php else: foreach ($patients as $pi => $patient):
        $id   = $patient['patient_id'];
        $data = rec_build($patient);
        $uid  = 'rec' . (int) $pi;
?>
      <div class="rec-client" id="<?= $uid ?>">
        <div class="print-header print-only">
          <h1>Client record · <?= rec_h($patient['beneficiary'] ?? '') ?> · #<?= rec_h($id) ?> · <?= rec_h($patient['insurance_code'] ?? '') ?></h1>
          <div class="meta">Printed by <?= rec_h(ucwords($userName)) ?> · <?= date('d M Y H:i') ?></div>
        </div>
        <!-- Client header + compact summary -->
        <div class="panel rec-head">
          <div class="rec-head-main">
            <div class="rec-ava"><?= rec_h(rec_initials($patient['beneficiary'] ?? '')) ?></div>
            <div class="rec-who">
              <div class="rec-name"><?= rec_h($patient['beneficiary'] ?? '') ?></div>
              <div class="rec-meta">
                <span class="rec-id">#<?= rec_h($id) ?></span>
                <?php if (($patient['insurance_code'] ?? '') !== ''): ?><span class="rec-ins"><span class="lbl">Insurance no.</span> <?= rec_h($patient['insurance_code']) ?></span><?php endif; ?>
              </div>
            </div>
            <dl class="rec-sum">
              <div><dt>Total billed</dt><dd class="rec-sum-total"><?= rec_num($data['sum']) ?> <small>RWF</small></dd></div>
              <div><dt>Items</dt><dd><?= count($data['rows']) ?></dd></div>
              <div><dt>Days</dt><dd><?= (int) $data['visits'] ?></dd></div>
              <div><dt>Last activity</dt><dd><?= $data['last'] ? rec_h(date('d M Y', strtotime($data['last']))) : '—' ?></dd></div>
            </dl>
            <div class="rec-actions no-print">
              <a href="nu1.php?client_id2=<?= rec_h($id) ?>" class="btn" data-profile="<?= (int) $id ?>"><span class="h-icon" data-icon="user"></span> Patient profile</a>
              <a href="nu1.php?client_id2=<?= rec_h($id) ?>" class="btn" data-profile-edit="<?= (int) $id ?>"><span class="h-icon" data-icon="edit"></span> Update profile</a><!-- 17 Dec 2026: opens the profile in edit mode -->
              <button type="button" class="btn" data-rec-print><span class="h-icon" data-icon="print"></span> Print list</button>
              <a href="fiche_display_client.php?client=<?= rec_h($id) ?>" class="btn btn-primary" target="_blank" rel="noopener"><span class="h-icon" data-icon="file"></span> Print patient fiche</a>
            </div>
          </div>
        </div>

        <!-- Consumption -->
        <div class="panel rec-list" data-rec-list>
<?php if (!$data['rows']): ?>
          <div class="panel-header"><h2>Consumption history</h2></div>
          <div class="empty-state">
            <span class="h-icon" data-icon="inbox"></span>
            <h4>Nothing billed yet</h4>
            <p>This client has no medicines, consumables or acts recorded.</p>
          </div>
<?php else: ?>
          <div class="panel-header">
            <h2>Consumption history</h2>
            <span class="sub" data-rec-showing><?= count($data['rows']) ?> items</span>
            <div class="rec-head-tools no-print">
              <div class="search">
                <span class="h-icon" data-icon="search"></span>
                <input type="search" placeholder="Filter by item or user" aria-label="Filter items" data-rec-search>
                <button class="clear" type="button" aria-label="Clear">×</button>
              </div>
              <?php if ($data['visits'] > 1): ?>
              <button type="button" class="btn small" data-rec-toggle-all aria-pressed="false"><span class="h-icon" data-icon="chevron-down"></span> <span>Expand all</span></button>
              <?php endif; ?>
            </div>
          </div>

          <!-- Where the money went: one bar, one legend that is also the filter -->
          <div class="rec-mix">
            <div class="rec-bar" aria-hidden="true">
              <?php foreach ($data['types'] as $k => $t): $pct = $data['sum'] > 0 ? $t['sum'] / $data['sum'] * 100 : 0; if ($pct <= 0) continue; ?>
              <span data-t="<?= rec_h($k) ?>" style="width:<?= number_format($pct, 2, '.', '') ?>%" title="<?= rec_h($t['label']) ?> · <?= rec_num($t['sum']) ?> RWF"></span>
              <?php endforeach; ?>
            </div>
            <div class="rec-legend no-print" role="tablist" aria-label="Filter by category">
              <button type="button" class="rec-chip active" data-value="all" role="tab" aria-selected="true">All <b><?= count($data['rows']) ?></b></button>
              <?php foreach ($data['types'] as $k => $t): $pct = $data['sum'] > 0 ? round($t['sum'] / $data['sum'] * 100) : 0; ?>
              <button type="button" class="rec-chip" data-value="<?= rec_h($k) ?>" data-t="<?= rec_h($k) ?>" role="tab" aria-selected="false">
                <i class="dot"></i><?= rec_h($t['label']) ?> <b><?= (int) $t['n'] ?></b>
                <span class="amt"><?= rec_num($t['sum']) ?><?= $pct > 0 ? ' · ' . $pct . '%' : '' ?></span>
              </button>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="table-wrap">
            <table class="tbl compact rec-tbl">
              <thead>
                <tr>
                  <th>Item</th>
                  <th>Category</th>
                  <th class="num">Qty</th>
                  <th class="num">Unit price</th>
                  <th class="num">Total</th>
                  <th>Entered</th>
                  <th>User</th>
                </tr>
              </thead>
<?php $gi = 0; foreach ($data['groups'] as $date => $items):
        $sub = 0; $dayTypes = [];
        foreach ($items as $r) { $sub += $r['total']; $dayTypes[$r['type']['key']] = ($dayTypes[$r['type']['key']] ?? 0) + 1; }
        $open = $gi === 0; $gid = $uid . '-d' . $gi; $gi++; ?>
              <tbody class="rec-group<?= $open ? '' : ' collapsed' ?>" data-date="<?= rec_h($date) ?>" id="<?= $gid ?>">
                <tr class="rec-day">
                  <td colspan="4">
                    <button type="button" class="rec-day-btn" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="<?= $gid ?>">
                      <span class="h-icon rec-chev" data-icon="chevron-right"></span>
                      <b><?= rec_h(rec_date_label($date)) ?></b>
                      <span class="muted" data-day-n><?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?></span>
                      <span class="rec-day-mix">
                        <?php foreach ($dayTypes as $k => $n): ?><span class="rec-mini" data-t="<?= rec_h($k) ?>" title="<?= rec_h($data['types'][$k]['label']) ?>"><i class="dot"></i><?= (int) $n ?></span><?php endforeach; ?>
                      </span>
                    </button>
                  </td>
                  <td class="num"><b data-day-sum><?= rec_num($sub) ?></b></td>
                  <td colspan="2"></td>
                </tr>
<?php foreach ($items as $r): ?>
                <tr class="rec-row" data-t="<?= rec_h($r['type']['key']) ?>" data-total="<?= rec_h($r['total']) ?>"
                    data-q="<?= rec_h(mb_strtolower($r['designation'] . ' ' . $r['user'] . ' ' . $r['type']['label'])) ?>">
                  <td class="rec-item"><?= rec_h($r['designation']) ?></td>
                  <td><span class="rec-type" data-t="<?= rec_h($r['type']['key']) ?>"><span class="h-icon" data-icon="<?= $r['type']['icon'] ?>"></span><?= rec_h($r['type']['label']) ?></span></td>
                  <td class="num"><?= rec_num($r['qty']) ?></td>
                  <td class="num"><?= rec_num($r['price']) ?></td>
                  <td class="num"><b><?= rec_num($r['total']) ?></b></td>
                  <td class="tnum muted" title="<?= rec_h($r['time']) ?>"><?= rec_h(rec_clock($r['time'])) ?></td>
                  <td><?= $r['user'] !== '' ? rec_h($r['user']) : '<span class="muted">—</span>' ?></td>
                </tr>
<?php endforeach; ?>
              </tbody>
<?php endforeach; ?>
              <tfoot>
                <tr>
                  <td colspan="4">Total <span class="muted rec-foot-note" data-rec-filter-note></span></td>
                  <td class="num" data-rec-foot-sum><?= rec_num($data['sum']) ?></td>
                  <td colspan="2" class="muted">RWF</td>
                </tr>
              </tfoot>
            </table>
          </div>
          <div class="empty-state-small rec-nomatch hidden" data-rec-nomatch><span class="h-icon" data-icon="search"></span> No item matches this filter.</div>
<?php endif; ?>
        </div>
      </div>
<?php endforeach; endif; ?>
<?php
}
?>
<?php
/* Modal request from the directory: only the record, same data path as the full page. */
if ($searched && isset($_POST['partial'])) {
  header('Content-Type: text/html; charset=utf-8');
  header('Cache-Control: no-store');
  rec_render_record($apiError, $patients, $clientId, $userName);
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $searched ? ($patients ? rec_h($patients[0]['beneficiary'] ?? 'Client') . ' - ' : '') . 'Client record' : 'Client directory' ?> - Medisoft</title>
<link rel="shortcut icon" href="img/icon.jpg" type="image/x-icon">
<meta name="rec-csrf" content="<?= rec_h($_SESSION['rec_csrf']) ?>">
<?php foreach (['variables', 'base', 'layout', 'components', 'forms', 'modals'] as $c): ?>
<link rel="stylesheet" href="records/assets/css/<?= $c ?>.css?v=<?= $ver ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="records/assets/css/print.css?v=<?= $ver ?>" media="print">
<link rel="stylesheet" href="records/assets/css/records.css?v=<?= $ver ?>">
<?php require_once __DIR__ . '/lang/i18n_tag.php'; ?>
</head>
<body>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" src="records/assets/images/medisoft.jfif" onerror="this.style.display='none';this.nextElementSibling.classList.remove('hidden')">
    <div class="logo-fallback hidden">Medisoft</div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Records</span><span class="sep">/</span><strong><?= $searched ? 'Client record' : 'Client directory' ?></strong></div>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="calendar"></span><span><?= date('D d M Y') ?></span></span>
  <div class="user-chip">
    <div class="avatar"><?= rec_h(rec_initials($userName)) ?></div>
    <div><div class="name"><?= rec_h(ucwords($userName)) ?></div><div class="role"><?= rec_h($userRole) ?></div></div>
    <a href="logout.php" class="btn btn-primary small rec-logout">Logout</a>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <div class="nav-section">Medisoft</div>
    <a class="nav-item" href="homex.php"><span class="nav-icon" data-icon="home"></span><span class="nav-label">Home</span></a>
    <a class="nav-item" href="applicationsx.php"><span class="nav-icon" data-icon="dashboard"></span><span class="nav-label">Applications</span></a>
    <div class="nav-section">Records</div>
    <a class="nav-item active" href="clientsx.php"><span class="nav-icon" data-icon="users"></span><span class="nav-label">Client directory</span></a>
    <div class="sidebar-foot"><b>Medisoft</b> · Records<?php require_once __DIR__ . '/config/facility_name.php'; echo medisoft_facility_foot_html(); /* 17 Dec 2026 */ ?></div>
  </aside>

  <main class="content">
    <section class="page">
<?php if (!$searched): ?>
      <!-- ================= Directory ================= -->
      <div class="page-header">
        <div class="page-title">
          <h1>Client directory</h1>
          <p id="dirLead">Every registered client. Search, filter by insurance, open a card to see what was billed.</p>
        </div>
      </div>

      <div class="panel dir" id="dir" data-api="records/api/directory.php">
        <div class="dir-top">
          <label class="dir-search" for="dirQ">
            <span class="h-icon" data-icon="search"></span>
            <input type="search" id="dirQ" placeholder="Search name, insurance no., client ID, phone or NID" autocomplete="off" autofocus aria-describedby="dirCount">
            <kbd class="no-print" title="Press / to search">/</kbd>
          </label>
          <div class="dir-count" id="dirCount" aria-live="polite">&nbsp;</div>
        </div>
        <div class="dir-facets" id="dirFacets" role="tablist" aria-label="Filter by insurance"></div>
        <div class="dir-grid" id="dirGrid" aria-busy="true">
          <?php for ($i = 0; $i < 12; $i++): ?><div class="ic ic-skel"><div class="skel line" style="width:40%"></div><div class="skel line" style="width:75%"></div><div class="skel line" style="width:55%"></div></div><?php endfor; ?>
        </div>
        <div class="dir-foot" id="dirFoot">
          <div class="pager" id="dirPager"></div>
          <div class="page-size"><span class="muted small">Per page</span>
            <select id="dirSize" aria-label="Cards per page"><option>12</option><option selected>24</option><option>48</option><option>96</option></select>
          </div>
        </div>
      </div>
      <!-- Fallback when the modal cannot load: post client_id exactly as the old ID box did. -->
      <form method="post" action="clientsx.php" id="dirOpen" class="hidden"><input type="hidden" name="client_id"></form>

      <!-- Client record modal: body is the same record view, fetched with partial=1 -->
      <div class="modal-overlay" id="recModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="recModalTitle">
        <div class="modal wide rec-modal">
          <div class="rec-modal-bar">
            <span class="h-icon" data-icon="user"></span>
            <b id="recModalTitle">Client record</b>
            <span class="muted small rec-modal-hint">Esc to close</span>
            <button type="button" class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
          </div>
          <div class="modal-body" id="recModalBody"></div>
        </div>
      </div>

<?php else:
        $back = array_filter(['q' => $_GET['q'] ?? '', 'ins' => $_GET['ins'] ?? '', 'page' => $_GET['page'] ?? '', 'size' => $_GET['size'] ?? ''], 'strlen');
        $backUrl = 'clientsx.php' . ($back ? '?' . http_build_query($back) : '');
?>
      <!-- ================= Record ================= -->
      <div class="page-header">
        <div class="page-title">
          <a class="rec-back no-print" href="<?= rec_h($backUrl) ?>"><span class="h-icon" data-icon="arrow-left"></span> Client directory</a>
          <h1>Client record</h1>
        </div>
        <form method="post" action="<?= rec_h($backUrl) ?>" class="rec-find no-print" autocomplete="off">
          <label class="rec-find-box" for="client_id">
            <span class="h-icon" data-icon="search"></span>
            <span class="rec-find-hash">#</span>
            <input type="number" name="client_id" id="client_id" min="1" inputmode="numeric"
                   placeholder="Client ID" required value="<?= (int) $clientId ?>">
          </label>
          <button type="submit" class="btn btn-primary"><span class="h-icon" data-icon="arrow-right"></span> Open record</button>
        </form>
      </div>
<?php endif; ?>

<?php if ($searched) rec_render_record($apiError, $patients, $clientId, $userName); ?>

    </section>
  </main>
</div>

<!-- Patient profile (view + edit); opened by [data-profile] -->
<div class="modal-overlay" id="profileModal" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="pfName" data-static>
  <div class="modal lg pf-modal">
    <div class="pf-head">
      <div class="pf-ava" data-pf-ava aria-hidden="true"></div>
      <div class="pf-who"><div class="pf-kicker">Patient profile</div><h2 id="pfName" data-pf-name>Patient profile</h2><div class="pf-sub" data-pf-sub></div></div>
      <button type="button" class="btn hidden" data-pf-edit><span class="h-icon" data-icon="edit"></span> Edit profile</button>
      <button type="button" class="close-btn" data-pf-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body pf-body" data-pf-body></div>
    <div class="modal-footer pf-foot hidden" data-pf-foot>
      <div class="left"><span class="pf-count" data-pf-count aria-live="polite">No changes yet</span><span class="muted small pf-keys">Ctrl+S to save</span></div>
      <button type="button" class="btn" data-pf-cancel>Cancel</button>
      <button type="button" class="btn btn-primary" data-pf-save disabled><span class="h-icon" data-icon="save"></span> <span>Save changes</span></button>
    </div>
  </div>
</div>

<script src="records/assets/js/icons.js?v=<?= $ver ?>"></script>
<script src="records/assets/js/ui.js?v=<?= $ver ?>"></script>
<script src="records/assets/js/records.js?v=<?= $ver ?>"></script>
<script src="records/assets/js/profile.js?v=<?= @filemtime(__DIR__ . '/records/assets/js/profile.js') ?: $ver ?>"></script>
<?php if (!$searched): ?><script src="records/assets/js/directory.js?v=<?= $ver ?>"></script><?php endif; ?>
</body>
</html>
