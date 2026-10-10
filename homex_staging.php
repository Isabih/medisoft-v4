<?php
/* =============================================================================
   homex_staging.php  —  STAGING redesign of homex.php (Reception)
   -----------------------------------------------------------------------------
   Front-end (UI/UX) redesign to the Medisoft template at /template.
   • Live homex.php is NOT touched. This is a parallel page for review.
   • No database schema/queries changed. Same session guards, same reference
     reads, same window.API endpoints as the live page.
   • The Bootstrap layout header (app/views/layouts/header.php) is intentionally
     NOT included here — this page uses the template CSS/JS instead.
   • stock_inventory.php (a DB-writing monthly batch job) is intentionally NOT
     included on the staging page — it is backend behaviour, not UI.
   Assets are copied into ./staging/ so this preview is self-contained.
   ============================================================================= */

error_reporting(1 | 0);
$title = "Register Patient";

/* ===== session ===== */
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/cbhi/cbhi_role_guard.php';
cbhi_restrict_medisoft_access();

/* ===== includes (same as live, minus the Bootstrap head) ===== */
include __DIR__ . '/link_base_url.php';                 // defines BASE_URL (used by live header)
include __DIR__ . '/link.php';                          // $link (mysqli), $dbh (PDO)
include __DIR__ . '/encounters/hie_credential.php';
include_once __DIR__ . '/app/api/get_one_client_info.php';

if (empty($_SESSION['name'])) {
  header("Location: login.php");
  exit;
}

$error = $error ?? '';

/* NOTE: stock_inventory.php deliberately omitted on staging (DB writes). */

/* ===== session timeout (same as live) ===== */
$idletime = 900;
if (isset($_SESSION['timeout'])) {
  if ((time() - $_SESSION['timeout']) > $idletime) {
    header("Location: logout.php");
    exit;
  }
}
$_SESSION['timeout'] = time();

/* ===== reference reads (same as live) ===== */
$insurances = $link->query("SELECT id, insurance FROM insurances");
$services   = $link->query("SELECT id, service FROM services");
$stations   = $link->query("SELECT sector_id, sector FROM sectors_client");
$sections   = $link->query("SELECT fosaid FROM address");
$section    = $sections ? ($sections->fetch_assoc() ?: []) : [];

$user       = $_SESSION['user_id'] ?? '';
$offline    = getOffline();
$online     = (int)($offline['offline'] ?? 0);

/* insurance components (functions used by the Insurance tab) */
include __DIR__ . '/app/views/components/insurance_component.php';
include __DIR__ . '/app/views/components/insurance_modals_component.php';

/* ===== robust BASE URL (same as live) ===== */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__);
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');

/* ===== user chip (from session) ===== */
$u_name = $_SESSION['name'] ?? '';
$u_role = $_SESSION['post'] ?? ($_SESSION['role'] ?? '');
$u_parts = preg_split('/\s+/', trim($u_name));
$u_init = strtoupper(substr($u_parts[0][0] ?? '', 0, 1) . substr($u_parts[1][0] ?? '', 0, 1));
if ($u_init === '') $u_init = '--';
$facility = $section['fosaid'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reception · Medisoft (staging)</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%231B3B6F'/%3E%3Cpath d='M6 18h5l2-5 4 10 3-7 2 2h4' fill='none' stroke='%232C7BE5' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">

  <!-- Template CSS layers (copied into ./staging/assets) -->
  <link rel="stylesheet" href="staging/assets/css/variables.css">
  <link rel="stylesheet" href="staging/assets/css/base.css">
  <link rel="stylesheet" href="staging/assets/css/layout.css">
  <link rel="stylesheet" href="staging/assets/css/components.css">
  <link rel="stylesheet" href="staging/assets/css/forms.css">
  <link rel="stylesheet" href="staging/assets/css/modals.css">
  <link rel="stylesheet" href="staging/assets/css/pages.css">
  <link rel="stylesheet" href="staging/assets/css/print.css" media="print">
  <link rel="stylesheet" href="staging/module.css">

  <!-- jQuery + shared age formatter (needed by the ported Triage tab) -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="app/views/js/age_display.js"></script>

  <script>
    // Same base_url the live page exposes.
    const base_url = <?= json_encode(rtrim(BASE_URL, '/')) ?>;
  </script>
</head>
<body>

<?php // ===== window.API (identical contract to the live homex.php) ===== ?>
<script>
  (function () {
    const ORIGIN = <?= json_encode($ORIGIN) ?>;
    const BASE   = <?= json_encode($PHP_BASE) ?>;
    const ROOT   = ORIGIN + (BASE.startsWith('/') ? BASE : ('/' + BASE));
    window.API = {
      rssbLookup: ROOT + 'app/api/rssb_lookup.php',
      mmiLookup: ROOT + 'app/api/mmi_lookup.php',
      mmiVerify: ROOT + 'app/api/mmi_verify_otp.php',
      mmiReception: ROOT + 'app/api/mmi_patient_reception.php',
      getServices: ROOT + 'app/api/get_services.php',
      nidaLookup1: ROOT + 'app/api/nida_lookup.php',
      nidaLookup2: ROOT + 'app/api/get_one_client_info.php',
      nidaLookup3: ROOT + 'app/api/nida_by_nid.php',
      insuranceEligibility: ROOT + 'app/api/insurance_eligibility.php',
      ROOT,
      rhipOrigin: <?= json_encode($RHIP_ORIGIN) ?>
    };
    window.base_url = BASE;
  })();

  // Triage pending badge — same rule as the live page (reuses triage_status.php,
  // always reports TODAY). Drives the count on the Triage sidebar item.
  window.refreshTriagePendingBadge = function () {
    var badge = document.getElementById("triage-pending-badge");
    if (!badge || !window.jQuery || !window.base_url) return;
    var today = new Date().toISOString().split("T")[0];
    jQuery.get(window.base_url + "/app/api/triage_status.php", { from: today, to: today, search: "" })
      .done(function (data) {
        var n = Array.isArray(data) ? data.filter(function (c) { return c.triage_status !== "Completed"; }).length : 0;
        badge.textContent = n;
        badge.classList.toggle("d-none", n === 0);
      })
      .fail(function () { badge.classList.add("d-none"); });
  };
  document.addEventListener("DOMContentLoaded", function () { window.refreshTriagePendingBadge(); });
</script>

<div class="stage-ribbon">STAGING PREVIEW — new UI for reception. The live page (homex.php) is unchanged. Only the <strong>Triage</strong> tab is redesigned so far.</div>

<!-- ===== Topbar ===== -->
<header class="topbar">
  <button class="icon-btn ghost no-print" data-action="toggle-sidebar" aria-label="Toggle menu"><span class="h-icon" data-icon="menu"></span></button>
  <div class="logo">
    <img alt="Medisoft" data-fallback="text" src="staging/assets/images/medisoft.jfif">
    <div class="logo-fallback hidden">Medisoft <span class="logo-fallback-tagline">ADVANCED EMR</span></div>
  </div>
  <div class="logo-divider"></div>
  <div class="crumbs"><span>Reception</span><span class="sep">—</span><strong id="crumbPage">Triage</strong></div>
  <a class="btn small" href="index.php">Medisoft</a>
  <div class="spacer"></div>
  <span class="ctx-chip"><span class="h-icon" data-icon="home"></span><span id="currentFacility"><?= htmlspecialchars($facility ?: 'Facility') ?></span></span>
  <div class="user-chip">
    <div class="avatar" id="currentUserInitials"><?= htmlspecialchars($u_init) ?></div>
    <div><div class="name" id="currentUserName"><?= htmlspecialchars($u_name ?: 'User') ?></div><div class="role" id="currentUserRole"><?= htmlspecialchars($u_role) ?></div></div>
    <a href="logout.php" class="btn btn-primary small" style="margin-left:10px">Logout</a>
  </div>
</header>

<div class="shell">
  <!-- ===== Sidebar (the reception tabs) ===== -->
  <aside class="sidebar">
    <div class="nav-section">Reception</div>
    <div class="nav-item" data-page="AddPatient"><span class="nav-icon" data-icon="user-plus"></span><span class="nav-label">Add New Patient</span></div>
    <div class="nav-item" data-page="Existing"><span class="nav-icon" data-icon="users"></span><span class="nav-label">Existing</span></div>
    <div class="nav-item" data-page="NewService"><span class="nav-icon" data-icon="clipboard"></span><span class="nav-label">Get New Service</span></div>
    <div class="nav-item" data-page="Insurance"><span class="nav-icon" data-icon="file"></span><span class="nav-label">Insurance</span></div>
    <div class="nav-item" data-page="NCDS"><span class="nav-icon" data-icon="activity"></span><span class="nav-label">NCDS Patients</span></div>
    <div class="nav-item" data-page="ANC"><span class="nav-icon" data-icon="baby"></span><span class="nav-label">ANC Patients</span></div>
    <div class="nav-item active" data-page="Triage"><span class="nav-icon" data-icon="stethoscope"></span><span class="nav-label">Triage</span><span class="nav-count hot d-none" id="triage-pending-badge">0</span></div>
    <div class="nav-item" data-page="UpdateUPID"><span class="nav-icon" data-icon="edit"></span><span class="nav-label">Update UPID</span></div>
    <div class="sidebar-foot"><b>Medisoft</b> · reception (staging)</div>
  </aside>

  <!-- ===== Content ===== -->
  <main class="content">

    <?php
    // Placeholder for a tab not yet redesigned.
    function stage_placeholder($title, $note) {
      echo '<div class="panel"><div class="panel-body"><div class="stage-todo">'
         . '<span class="h-icon" data-icon="clipboard"></span>'
         . '<h4>' . htmlspecialchars($title) . '</h4>'
         . '<p>' . $note . '</p>'
         . '<span class="badge b-neutral">Not yet redesigned</span>'
         . '</div></div></div>';
    }
    ?>

    <section class="page hidden" id="page-AddPatient">
      <div class="page-header"><div class="page-title"><h1>Add New Patient</h1><p>Register a new patient and open their first service</p></div></div>
      <?php stage_placeholder('Add New Patient', 'The registration form will be rebuilt in the template style next. It still works on the live page (homex.php).'); ?>
    </section>

    <section class="page hidden" id="page-Existing">
      <div class="page-header"><div class="page-title"><h1>Existing</h1><p>Find and reuse an existing patient</p></div></div>
      <?php stage_placeholder('Existing patients', 'This list will be rebuilt next. Available now on the live page.'); ?>
    </section>

    <section class="page hidden" id="page-NewService">
      <div class="page-header"><div class="page-title"><h1>Get New Service</h1><p>Open a new visit for a known patient</p></div></div>
      <?php stage_placeholder('Get New Service', 'To be redesigned. Available now on the live page.'); ?>
    </section>

    <section class="page hidden" id="page-Insurance">
      <div class="page-header"><div class="page-title"><h1>Insurance</h1><p>Eligibility check (CBHI / RAMA / MMI)</p></div></div>
      <?php stage_placeholder('Insurance', 'To be redesigned. Available now on the live page.'); ?>
    </section>

    <section class="page hidden" id="page-NCDS">
      <div class="page-header"><div class="page-title"><h1>NCDS Patients</h1><p>Non-communicable disease patients</p></div></div>
      <?php stage_placeholder('NCDS Patients', 'To be redesigned. Available now on the live page.'); ?>
    </section>

    <section class="page hidden" id="page-ANC">
      <div class="page-header"><div class="page-title"><h1>ANC Patients</h1><p>Antenatal care patients</p></div></div>
      <?php stage_placeholder('ANC Patients', 'To be redesigned. Available now on the live page.'); ?>
    </section>

    <!-- ---------- Triage (redesigned) ---------- -->
    <section class="page" id="page-Triage">
      <div class="page-header">
        <div class="page-title"><h1>Triage</h1><p>Record triage vital signs for today's patients</p></div>
      </div>
      <?php include __DIR__ . '/staging/tabs/triage.php'; ?>
    </section>

    <section class="page hidden" id="page-UpdateUPID">
      <div class="page-header"><div class="page-title"><h1>Update UPID</h1><p>Assign or repair the Unique Patient ID</p></div></div>
      <?php stage_placeholder('Update UPID', 'To be redesigned. Available now on the live page.'); ?>
    </section>

    <?php if (!empty($error)): ?>
      <div class="alert-box danger" style="margin-top:16px"><span class="h-icon" data-icon="alert"></span><div><?= htmlspecialchars($error) ?></div></div>
    <?php endif; ?>

  </main>
</div>

<!-- Template behaviour: icons, helpers, sidebar page switching -->
<script src="staging/assets/js/icons.js"></script>
<script src="staging/assets/js/helpers.js"></script>
<script src="staging/assets/js/navigation.js"></script>

<!-- Minimal chrome behaviour (app.js is not loaded on staging: it fetches a
     user endpoint and would redirect). Just the menu toggle + logo fallback. -->
<script>
  document.addEventListener('DOMContentLoaded', function () {
    var t = document.querySelector('[data-action="toggle-sidebar"]');
    if (t) t.addEventListener('click', function () { document.body.classList.toggle('sidebar-open'); });
    document.querySelectorAll('img[data-fallback="text"]').forEach(function (img) {
      img.addEventListener('error', function () { img.style.display = 'none'; var n = img.nextElementSibling; if (n) n.classList.remove('hidden'); });
    });
  });
</script>
</body>
</html>
