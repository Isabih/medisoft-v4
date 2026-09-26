<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Dashboard - Home</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../bootstrap/js/jquery.min.js"></script>
  <script src="../bootstrap/js/bootstrap.min.js"></script>
  <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../css/sidenav-home.css">
  <link rel="stylesheet" href="../css/sidemenu.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }
  </style>
</head>

<body>
  <?php $d=1; include "sections/sidenav.html"; ?>
  <div class="container-fluid">
    <div class="container">
      <!-- header section -->
      <?php
      require "../php/reports-header.php";
      createHeaderDash('home', 'Dashboard', 'Underconstraction');
      ?>
      <!-- header section end -->

      <!-- form content -->
<?php
/* =============================================================================
   Family Planning database tools - buttons for the pages under fp/db/.
   Added 2026-09-13 so nobody has to type a URL to run a migration.

   The order of $FP_RUNBOOK is the order of fp/db/MIGRATION-QUICKSTART.md. Do not
   reorder it: backing up BEFORE applying migrations is the whole point, and the
   numbers on the buttons are what the runbook refers to.

   Every page linked here refuses any request that is not from this machine
   (REMOTE_ADDR 127.0.0.1), so these buttons only work on the server itself.
   That is deliberate - it is why they can be reached without a login.

   NOT ON THIS PAGE, ON PURPOSE: fp/db/install.php?action=schema&force=1, which
   DROPS every fp_ table. It is a documented last resort in the runbook, not a
   button somebody can hit by accident. If you truly need it, type it.
   ============================================================================= */
$FP_DB = '../fp/db/';

/* The five steps, in runbook order. 'confirm' => a page that CHANGES the
   database; the button asks first and is coloured to match. */
$FP_RUNBOOK = [
  ['n' => 1, 'url' => 'backup.php?run=yes',   'key' => 'backup', 'label' => 'Back up the database',
   'hint' => 'Writes a full .sql dump to C:\\xampp\\backups. Do this first, every time.',
   'class' => 'btn-danger', 'icon' => 'fa-database',
   'confirm' => 'Take a full backup now? It can take a minute on a large database.'],

  ['n' => 2, 'url' => '',                     'key' => 'status', 'label' => 'Migration status',
   'hint' => 'Read-only. Says how many migrations are applied and how many are pending.',
   'class' => 'btn-primary', 'icon' => 'fa-list-ol', 'confirm' => ''],

  ['n' => 3, 'url' => 'migrate.php?action=up','key' => 'migrate', 'label' => 'Apply migrations',
   'hint' => 'Runs every pending migration in order. Safe to re-run; stops at the first failure.',
   'class' => 'btn-danger', 'icon' => 'fa-play',
   'confirm' => 'Apply all pending migrations to the database? Make sure step 1 finished first.'],

  ['n' => 4, 'url' => 'install-billing.php?action=install', 'key' => 'billing', 'label' => 'Seed billing rules',
   'hint' => 'Maps FP methods to THIS centre\'s acts. Run after adding any missing act in Tarification.',
   'class' => 'btn-warning', 'icon' => 'fa-money-bill',
   'confirm' => 'Re-seed the FP billing rules from this centre\'s tarification?'],

  ['n' => 5, 'url' => 'selftest.php',         'key' => 'health', 'label' => 'Health check',
   'hint' => 'Read-only. 36 checks. Must end HEALTHY before anyone uses the module.',
   'class' => 'btn-success', 'icon' => 'fa-heartbeat', 'confirm' => ''],
];
$FP_RUNBOOK[1]['url'] = 'migrate.php';

/* Read-only. None of these writes anything, so none of them asks first. */
$FP_CHECKS = [
  ['url' => 'check-pf-schema.php',       'label' => 'Schema in step',
   'hint' => 'Compares db/pf-schema.sql to the real schema, column by column.'],
  ['url' => 'dump-fp-schema.php',        'label' => 'Dump schema',
   'hint' => 'SHOW CREATE for every fp_ table and view, plus the migration ledger.'],
  ['url' => 'migrate-selftest.php',      'label' => 'Test the runner',
   'hint' => 'Checks the migration runner itself.'],
  ['url' => 'diagnose.php',              'label' => 'Diagnose',
   'hint' => 'General FP install diagnosis.'],
  ['url' => 'comment-audit.php',         'label' => 'Comment audit',
   'hint' => 'Catches an HTML comment leaking onto the consultation screen.'],
  ['url' => 'check-lab-results.php',     'label' => 'Lab results',
   'hint' => 'Where results come from, and which exams were selected in FP.'],
  ['url' => 'check-lab-request.php',     'label' => 'Lab requests',
   'hint' => 'Whether priority / sample type / notes reach the laboratory.'],
  ['url' => 'check-method-decision.php', 'label' => 'Method decision',
   'hint' => 'Whether the method and plan answers are saved.'],
  ['url' => 'check-enrollment-fields.php','label' => 'Enrollment fields',
   'hint' => 'Which client fields reach fp_enrollments.'],
  ['url' => 'check-consumables.php',     'label' => 'Consumables',
   'hint' => 'Whether consumables come from the consommables table.'],
  ['url' => 'check-followups.php',       'label' => 'Follow-up visits',
   'hint' => 'Whether follow-up visits are being written.'],
  ['url' => 'check-unfinished.php',      'label' => 'Unfinished consultations',
   'hint' => 'Consultations started but never completed.'],
];

/* One-off, and only when the situation calls for it. */
$FP_SETUP = [
  ['url' => 'migrate.php?action=adopt', 'label' => 'Adopt existing tables', 'class' => 'btn-warning',
   'hint' => 'For a centre that had FP tables before the runner existed, or a database installed from pf-schema.sql. Records what is already there; creates nothing.',
   'confirm' => 'Record the migrations this database already satisfies?'],
  ['url' => 'maternity-link.php?run=yes', 'label' => 'Link maternity deliveries', 'class' => 'btn-warning',
   'hint' => 'Points the postpartum view at this centre\'s maternity tables. Without it the PPFP figures read zero.',
   'confirm' => 'Rebuild fp_v_deliveries over this centre\'s maternity records?'],
  ['url' => 'maternity-link.php?rollback=yes', 'label' => 'Unlink maternity', 'class' => 'btn-outline-secondary',
   'hint' => 'Puts the postpartum view back to the manual fp_deliveries table only.',
   'confirm' => 'Put fp_v_deliveries back to manual-only?'],
  ['url' => 'pf-schema.sql', 'label' => 'pf-schema.sql', 'class' => 'btn-outline-primary',
   'hint' => 'All 20 FP tables, 3 views and the reference seeds in one file - for installing a new centre.',
   'confirm' => ''],
];
?>
      <style>
        /* sidenav-home.css sets `.card { width:100%; height:100% }` for the
           sidebar's own card, and it applies to EVERY card on the page: ours
           stretched to the full container height, leaving ~800px of empty grey
           under the buttons. Scoped to this panel so the global rule, and every
           other page that depends on it, is left exactly as it is. */
        #fp-db-tools .card { height: auto; background-color: #fff; border-radius: .25rem; }
        #fp-db-tools .btn small { white-space: normal; display: block; line-height: 1.25; }
        #fp-db-tools .btn-outline-success small { color: #6c757d !important; }
        #fp-db-tools .btn:hover small { color: inherit !important; }

        /* Step state, filled in from fp/db/status.php. A finished step keeps its
           own colour - red still means "this one writes to the database" - and
           recedes instead, so the eye lands on whatever is still outstanding. */
        #fp-db-tools .fp-step { position: relative; }
        #fp-db-tools .fp-flag {
          position: absolute; top: 6px; right: 6px; font-size: 11px; font-weight: 700;
          padding: 1px 7px; border-radius: 10px; background: #fff; line-height: 1.4;
        }
        #fp-db-tools a.fp-done  { opacity: .68; }
        #fp-db-tools a.fp-done:hover { opacity: 1; }
        #fp-db-tools a.fp-done  .fp-flag { color: #1e7e34; }
        #fp-db-tools a.fp-warn  .fp-flag { color: #b45309; }
        #fp-db-tools a.fp-todo  .fp-flag { color: #c82333; }
        /* outline, not box-shadow: Bootstrap's own .btn rules win the box-shadow
           cascade and the ring silently never drew. outline also costs no layout. */
        #fp-db-tools a.fp-todo { outline: 3px solid #c82333; outline-offset: -3px; }
        #fp-db-tools a.fp-warn { outline: 3px solid #ffc107; outline-offset: -3px; }
        #fp-db-tools .fp-detail { font-size: 12px; line-height: 1.3; margin-top: 6px; color: #6c757d; }
        #fp-db-tools .fp-detail.done { color: #1e7e34; }
        #fp-db-tools .fp-detail.warn { color: #b45309; font-weight: 600; }
        #fp-db-tools .fp-detail.todo { color: #c82333; font-weight: 600; }
        #fp-db-tools #fp-status-line { font-size: 12px; }
      </style>

      <div class="row" id="fp-db-tools">
        <div class="col-12 px-0">

          <!-- ================= 1. the runbook, in order ================= -->
          <div class="card border-primary shadow rounded">
            <div class="card-header bg-primary text-white">
              <h3 class="mb-0"><i class="fas fa-notes-medical"></i> Family Planning &mdash; database</h3>
              <small>The five steps, in the order the runbook gives them. Red buttons change the database and ask first.</small>
              <div id="fp-status-line" class="mt-1">Reading the current state&hellip;</div>
            </div>
            <div class="card-body">
              <div class="row">
                <?php foreach ($FP_RUNBOOK as $b): ?>
                  <div class="col-md-4 col-lg-2 mb-3">
                    <a href="<?= $FP_DB . $b['url'] ?>" target="_blank" rel="noopener"
                       class="btn <?= $b['class'] ?> w-100 fp-step d-flex flex-column justify-content-center p-3"
                       data-step="<?= $b['key'] ?>"
                       title="<?= htmlspecialchars($b['hint']) ?>"
                       <?= $b['confirm'] ? 'onclick="return confirm(\'' . htmlspecialchars($b['confirm'], ENT_QUOTES) . '\')"' : '' ?>>
                      <span class="fp-flag" data-flag="<?= $b['key'] ?>"></span>
                      <span class="badge badge-light mb-2 align-self-center">STEP <?= $b['n'] ?></span>
                      <i class="fas <?= $b['icon'] ?> fa-lg mb-2"></i>
                      <strong><?= $b['label'] ?></strong>
                    </a>
                    <div class="fp-detail" data-detail="<?= $b['key'] ?>">checking&hellip;</div>
                  </div>
                <?php endforeach; ?>
                <div class="col-md-4 col-lg-2 mb-3 d-flex">
                  <div class="alert alert-light border w-100 mb-0 small">
                    <strong>After every update</strong><br>
                    Someone opens <em>Apply migrations</em>. New code often ships new
                    migrations; if nobody runs it the module breaks in ways that look random.
                  </div>
                </div>
              </div>
              <p class="text-muted small mb-0">
                These pages answer only on this machine, which is why they need no login.
                Full instructions: <code>fp/db/MIGRATION-QUICKSTART.md</code> &middot;
                troubleshooting: <code>fp/db/RUNBOOK.md</code>.
              </p>
            </div>
          </div>

          <!-- ================= 2. read-only checks ================= -->
          <div class="card border-success shadow rounded my-4">
            <div class="card-header bg-success text-white">
              <h3 class="mb-0"><i class="fas fa-search"></i> Checks</h3>
              <small>All read-only. They answer questions with real data and change nothing, so they are safe to open at any time.</small>
            </div>
            <div class="card-body">
              <div class="row">
                <?php foreach ($FP_CHECKS as $c): ?>
                  <div class="col-md-4 col-lg-3 mb-3">
                    <a href="<?= $FP_DB . $c['url'] ?>" target="_blank" rel="noopener"
                       class="btn btn-outline-success w-100 text-left"
                       title="<?= htmlspecialchars($c['hint']) ?>">
                      <strong><?= $c['label'] ?></strong><br>
                      <small class="text-muted"><?= htmlspecialchars($c['hint']) ?></small>
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>

          <!-- ================= 3. one-off setup ================= -->
          <div class="card border-warning shadow rounded mb-4">
            <div class="card-header bg-warning">
              <h3 class="mb-0"><i class="fas fa-wrench"></i> Setup</h3>
              <small>Only when the situation calls for it &mdash; a new centre, or postpartum figures reading zero.</small>
            </div>
            <div class="card-body">
              <div class="row">
                <?php foreach ($FP_SETUP as $s): ?>
                  <div class="col-md-6 col-lg-3 mb-3">
                    <a href="<?= $FP_DB . $s['url'] ?>" target="_blank" rel="noopener"
                       class="btn <?= $s['class'] ?> w-100 text-left"
                       title="<?= htmlspecialchars($s['hint']) ?>"
                       <?= $s['confirm'] ? 'onclick="return confirm(\'' . htmlspecialchars($s['confirm'], ENT_QUOTES) . '\')"' : '' ?>>
                      <strong><?= $s['label'] ?></strong><br>
                      <small><?= htmlspecialchars($s['hint']) ?></small>
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
              <p class="text-muted small mb-0">
                Rebuilding the FP tables from scratch is deliberately not a button here.
                It drops every <code>fp_</code> table, so it is a last resort you type
                yourself &mdash; see <code>fp/db/RUNBOOK.md</code>.
              </p>
            </div>
          </div>

        </div>
      </div>

      <script>
      /* Ask fp/db/status.php which steps are already done and mark them.
         It is read-only and cheap - a few COUNTs and a look at the backup
         folder - so it is safe to call on every page load and on Refresh.
         If it cannot be reached the buttons simply stay as they are: a
         dashboard that still works is better than one that shows a wrong tick. */
      (function () {
        var FLAG = { done: '\u2713 done', todo: '\u2192 to do', warn: '\u26A0 check', unknown: '' };
        var line = document.getElementById('fp-status-line');

        function paint(data) {
          var steps = (data && data.steps) || {};
          Object.keys(steps).forEach(function (key) {
            var st = steps[key].state || 'unknown';
            var a = document.querySelector('#fp-db-tools a[data-step="' + key + '"]');
            var flag = document.querySelector('#fp-db-tools [data-flag="' + key + '"]');
            var det = document.querySelector('#fp-db-tools [data-detail="' + key + '"]');
            if (a) { a.classList.remove('fp-done', 'fp-todo', 'fp-warn'); a.classList.add('fp-' + st); }
            if (flag) flag.textContent = FLAG[st] || '';
            if (det) { det.textContent = steps[key].detail || ''; det.className = 'fp-detail ' + st; }
          });
          var when = new Date(data.generated || Date.now());
          line.innerHTML = 'Database <strong>' + (data.database || '?') + '</strong> \u00B7 checked ' +
            when.toLocaleTimeString() + ' \u00B7 <a href="#" id="fp-refresh" class="text-white"><u>refresh</u></a>';
          document.getElementById('fp-refresh').addEventListener('click', function (e) { e.preventDefault(); load(); });
        }

        function fail(msg) {
          line.textContent = 'Step status unavailable (' + msg + ') - the buttons still work.';
          document.querySelectorAll('#fp-db-tools .fp-detail').forEach(function (d) { d.textContent = ''; });
        }

        function load() {
          line.textContent = 'Reading the current state\u2026';
          fetch('<?= $FP_DB ?>status.php', { cache: 'no-store' })
            .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
            .then(function (d) { d.error ? fail(d.error) : paint(d); })
            .catch(function (e) { fail(e.message); });
        }
        load();
      })();
      </script>

    </div>
  </div>
</body>

</html>