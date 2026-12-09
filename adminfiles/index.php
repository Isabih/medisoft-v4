<?php require_once __DIR__ . '/../config/user_privileges.php'; ms_require_page('admin_files'); /* 9 Dec 2026: Settings -> User privileges */ ?>
<?php
/**
 * Administrative files: documents register, staff files and leave, meetings and minutes, assets, office supplies.
 *
 * Built on the Medisoft module template (shares the asset copy in ../pharmacy/assets). Everything it stores lives in
 * adm_* tables created on first load; no host table is written. The pages, tables and dialogs are generated from
 * api/_resources.php, so a field is defined once. Access: any logged-in user can look; changing needs an editor
 * role and staff files need an administration role (both enforced by the API, mirrored here from the same lists).
 */
if (session_status() === PHP_SESSION_NONE) session_start();
if (empty($_SESSION['valid_user'])) { header('Location: ../login.php'); exit; }
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/api/_resources.php';
adm_ensure_schema($dbh);
$role    = isset($_SESSION['post']) ? trim((string) $_SESSION['post']) : '';
$canEdit = adm_can_edit($role);
$canHr   = adm_can_hr($role);
$v = '20261102-adm10';   // cache-buster, bump after every change

/* what the browser needs of each resource, without the SQL side */
$R = adm_resources();
$pages = [];
foreach ($R as $k => $r) { if (!empty($r['top']) && (empty($r['hr']) || $canHr)) $pages[$k] = $r; }
$cfg = [];
foreach ($R as $k => $r) {
    if (!empty($r['hr']) && !$canHr) continue;
    $cfg[$k] = array_diff_key($r, array_flip(['t', 'join', 'extra', 'order']));
}
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Administrative files - Medisoft</title>
<link rel="icon" href="../img/favicon.ico">
<link rel="stylesheet" href="../pharmacy/assets/css/variables.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/base.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/layout.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/components.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/forms.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/modals.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/pages.css?v=<?= $v ?>">
<link rel="stylesheet" href="../pharmacy/assets/css/print.css?v=<?= $v ?>" media="print">
<link rel="stylesheet" href="module.css?v=<?= $v ?>">
</head>
<body>

<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft - Advanced EMR by Dynasoft" data-fallback="text" src="../pharmacy/assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Administration</span><span class="sep">-</span><span>Administrative files</span><span class="sep">-</span><strong id="crumbPage">Overview</strong></div>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="home"></span><span id="currentFacility">Facility</span></span>
  <a class="icon-btn ghost" href="../homex.php" title="Home" aria-label="Home"><span class="h-icon" data-icon="home"></span></a>
  <a class="icon-btn ghost" href="../applicationsx.php" title="Applications" aria-label="Applications"><span class="h-icon" data-icon="dashboard"></span></a>
  <div class="user-chip">
    <div class="avatar" id="currentUserInitials">--</div>
    <div><div class="name" id="currentUserName">Loading</div><div class="role" id="currentUserRole"></div></div>
    <button id="logoutBtn" class="btn btn-primary small" style="margin-left:10px">Logout</button>
  </div>
</header>

<div class="shell">
  <aside class="sidebar">
    <div class="nav-section">Administrative files</div>
    <div class="nav-item active" data-page="Overview"><span class="nav-icon" data-icon="dashboard"></span><span class="nav-label">Overview</span></div>
<?php foreach ($pages as $k => $r): ?>
    <div class="nav-item" data-page="<?= h(ucfirst($k)) ?>"><span class="nav-icon" data-icon="<?= h($r['icon']) ?>"></span><span class="nav-label"><?= h($r['title']) ?></span></div>
<?php endforeach; ?>
  </aside>

  <main class="content">

    <!-- ---------- Overview ---------- -->
    <section class="page" id="page-Overview">
      <div class="page-header">
        <div class="page-title"><h1>Administrative files</h1><p>What needs the administrative office's attention today. Click a figure to open its list.</p></div>
        <div class="page-actions"><button class="btn" id="ovRefresh"><span class="h-icon" data-icon="refresh"></span> Refresh</button></div>
      </div>
      <div class="kpi-grid" id="ovKpis"></div>
    </section>

<?php foreach ($pages as $k => $r): $K = h($k); ?>
    <!-- ---------- <?= $K ?> ---------- -->
    <section class="page" id="page-<?= h(ucfirst($k)) ?>">
      <div class="page-header">
        <div class="page-title"><h1><?= h($r['title']) ?></h1><p><?= h($r['hint'] ?? '') ?></p></div>
        <div class="page-actions">
<?php if ($canEdit && (empty($r['hr']) || $canHr)): ?>
          <button class="btn btn-primary" data-add="<?= $K ?>"><span class="h-icon" data-icon="plus"></span> New <?= h($r['single']) ?></button>
<?php endif; ?>
        </div>
      </div>
      <div class="panel">
        <div class="toolbar">
          <div class="search"><span class="h-icon" data-icon="search"></span><input id="s-<?= $K ?>" placeholder="Search <?= h(strtolower($r['title'])) ?>"><button class="clear" aria-label="Clear">×</button></div>
<?php if (!empty($r['filter'])): ?>
          <div class="field sm adm-filter"><select id="f-<?= $K ?>" aria-label="Filter"><option value="">All</option></select></div>
<?php endif; ?>
          <span class="result-count ml-auto" id="c-<?= $K ?>"></span>
        </div>
        <div class="table-wrap"><table class="tbl clickable" id="t-<?= $K ?>"><thead><tr>
<?php foreach ($r['f'] as $x): if (empty($x['list'])) continue; ?>
          <th data-sort="<?= h($x['k']) ?>" class="sortable<?= in_array($x['t'], ['number', 'count'], true) ? ' num' : '' ?>"><?= h($x['l']) ?> <span class="h-icon" data-icon="sort"></span></th>
<?php endforeach; ?>
          <th class="no-print"></th>
        </tr></thead><tbody></tbody></table></div>
        <div class="pagination" id="p-<?= $K ?>"></div>
      </div>
    </section>

<?php endforeach; ?>
  </main>
</div>

<!-- ---------- add / edit dialog (built from the resource's fields) ---------- -->
<div class="modal-overlay" id="fm" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal">
    <div class="modal-header plain">
      <div class="hd-body"><h2 id="fmTitle">-</h2><div class="pat-sub" id="fmSub"></div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content">
      <form id="fmForm" class="form-grid cols-2" novalidate></form>
    </div></div>
    <div class="modal-footer"><button class="btn" data-close>Cancel</button><span class="spacer"></span><button class="btn hidden" id="fmBack" type="button">&lsaquo; Back</button><button class="btn btn-primary hidden" id="fmNext" type="button">Next &rsaquo;</button><button class="btn btn-primary" id="fmSave"><span class="h-icon" data-icon="check"></span> Save</button></div>
  </div>
</div>

<!-- ---------- detail dialog: the record, its attachment and its child list ---------- -->
<div class="modal-overlay" id="dm" role="dialog" aria-modal="true" aria-hidden="true">
  <div class="modal lg">
    <div class="modal-header plain">
      <div class="hd-body"><h2 id="dmTitle">-</h2><div class="pat-sub" id="dmSub"></div></div>
      <button class="close-btn" data-close aria-label="Close"><span class="h-icon" data-icon="close"></span></button>
    </div>
    <div class="modal-body"><div class="modal-content" id="dmBody"></div></div>
    <div class="modal-footer"><div class="left" id="dmLeft"></div><button class="btn" data-close>Close</button></div>
  </div>
</div>

<script>
  window.API_MODE = 'php';
  window.LOGIN_URL = '../login.php';
  window.ADM = <?= json_encode(['res' => $cfg, 'pages' => array_keys($pages), 'canEdit' => $canEdit, 'canHr' => $canHr, 'maxFile' => ADM_UPLOAD_MAX, 'ext' => ADM_UPLOAD_EXT], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<script src="../pharmacy/assets/js/icons.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/helpers.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/loader.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/api.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/ui.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/navigation.js?v=<?= $v ?>"></script>
<script src="module.js?v=<?= $v ?>"></script>
<script src="../pharmacy/assets/js/app.js?v=<?= $v ?>"></script>
</body>
</html>
