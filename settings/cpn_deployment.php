<?php
/**
 * settings/cpn_deployment.php - CPN / ANC record (service 2) deployment.
 *
 * Added 2026-12-08 on the model of asrh_deployment.php. Admin only. Every relative URL resolves against
 * <base> = the Medisoft root.
 *
 * What the page does:
 *   0. Before anything is drawn, the schema check (sections/schema-autoheal-run.php, module 'anc') adopts the
 *      anc_ tables that already exist, applies pending migrations and adds any missing table or column.
 *   1. It asks app/api/anc/deploy_summary.php (read only) for the files, the anc_ migrations, the tables,
 *      the CPN row in `services` and the record counts.
 *   2. When a migration is still pending it applies them AUTOMATICALLY through the shared runner
 *      (app/api/anc/migrate.php?action=up: a backup of each table it touches is written to db/ first;
 *      the runner can only touch anc_ tables).
 *   3. When the CPN service row is missing it registers it (app/api/anc/register_service.php:
 *      inserts (2, 'CPN') only when id 2 is free; refuses otherwise).
 *   4. Tables without a ledger are adopted by step 0; the Adopt button below stays for a technician.
 * Nothing here deletes data. "Revert latest migration" is a technician tool under Advanced.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['anc'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'cpn';
$hz_settings_crumb = 'CPN Deployment';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>CPN Deployment &middot; Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="bootstrap/css/bootstrap.min.css">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <link rel="stylesheet" href="settings/css/deployments.css?v=<?= @filemtime(__DIR__ . '/css/deployments.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">CPN (ANC) deployment</h1>
            <p class="hz-set-sub">The anc_ tables of the antenatal record (patient details, consultation, investigations, treatment, follow-up package, TD vaccination, discharge), their migrations and the CPN service (2), checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>

  <div id="nu" class="pb-4">

    <!-- ============ status ============ -->
    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-baby-carriage text-primary"></i> CPN record</h4>
          <div class="mb-2">
            <button type="button" id="nu-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a href="care/anc-dashboard.php" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary"><i class="fas fa-chart-line"></i> ANC dashboard</a>
            <a id="nu-queue" href="care/worklist.php?service=2" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-clipboard-list"></i> Today's queue</a>
          </div>
        </div>
        <div id="nu-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'anc_ tables', 'fa-table'], ['migr', 'Migrations', 'fa-list-ol'],
            ['svc', 'Service', 'fa-hospital'], ['iec', 'Women', 'fa-female'], ['couns', 'Consultations', 'fa-stethoscope'],
          ] as [$k, $label, $icon]): ?>
            <div class="col-6 col-md-4 col-lg-2 mb-3">
              <div class="tile wait" data-tile="<?= $k ?>">
                <div class="lbl"><i class="fas <?= $icon ?>"></i> <?= $label ?></div>
                <div class="val">&hellip;</div>
                <div class="sub">&nbsp;</div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <pre id="nu-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <!-- ============ what to fix ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="nu-fixes" class="mb-0 pl-3"></ul>
        <p id="nu-nofix" class="text-success mb-0 d-none"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <!-- ============ checklist ============ -->
    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="nu-checks"></tbody></table>
      </div>
    </div>

    <!-- ============ advanced ============ -->
    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>Advanced tools (for technicians)</summary>
          <p class="small text-muted mt-2 mb-2">Links open in a new tab. Buttons ask first.</p>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/anc/deploy_summary.php">Summary (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/anc/migrate.php">Migration status (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/anc/register_service.php">Service status (JSON)</a>
          <button type="button" class="btn btn-sm btn-outline-danger" data-act="down"
                  data-ask="Revert the LATEST CPN migration? Only migrations with a revert step can be undone (the lookup indexes); the record tables are never dropped from here. Recovery only.">Revert latest migration</button>
          <p class="small text-muted mt-2 mb-0">Migrations live in <code>db/migrations/anc/NNN_*.php</code>: an update is a new numbered file, never an edit of an applied one.
            The follow-up log tables (anc_fu_actions, anc_chw_assignments, anc_sms_queue) stay with <code>db/migrations/2026_10_11_anc_followup_log.sql</code> &middot; guide: <code>anc/README.md</code>.</p>
        </details>
      </div>
    </div>

  </div>

  <script>
  (function () {
    var API = 'app/api/anc/';
    var root = document.getElementById('nu');
    var banner = document.getElementById('nu-banner');
    var logEl = document.getElementById('nu-log');
    var fixesEl = document.getElementById('nu-fixes');
    var checksEl = document.getElementById('nu-checks');
    var autoDone = false, busy = false, manual = false;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function readJSON(r, url) {
      if (r.status === 403) throw new Error('refused - open this page on the server itself, or sign in as admin');
      return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0].split('/').pop()); } });
    }
    function getJSON(url) { return fetch(url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { return readJSON(r, url); }); }
    /* writes: POST + application/json + ?confirm=yes, as the runner requires (CSRF guard) */
    function postJSON(url) {
      return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: '{}' })
        .then(function (r) { return readJSON(r, url); });
    }
    function log(t, cls) { logEl.classList.remove('d-none'); logEl.innerHTML += (cls ? '<span class="' + cls + '">' + esc(t) + '</span>' : esc(t)) + '\n'; }
    function setBanner(kind, html) { banner.className = 'alert alert-' + kind + ' mb-3'; banner.innerHTML = html; }
    function tile(k, cls, val, sub) {
      var t = root.querySelector('[data-tile="' + k + '"]');
      t.className = 'tile ' + cls; t.querySelector('.val').innerHTML = val; t.querySelector('.sub').innerHTML = sub || '&nbsp;';
    }
    function link(href, label) { return ' <a href="' + href + '" target="_blank" rel="noopener">' + label + '</a>'; }
    function button(act, label, ask) { return ' <button type="button" class="btn btn-sm btn-outline-primary ml-1" data-act="' + act + '" data-ask="' + esc(ask) + '">' + label + '</button>'; }
    function fix(cls, html, extra) {
      var li = document.createElement('li'); li.className = 'mb-2';
      li.innerHTML = '<span class="' + cls + '">' + html + '</span>' + (extra || '');
      fixesEl.appendChild(li); document.getElementById('nu-nofix').classList.add('d-none');
    }
    function check(state, label, detail) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary' }[state];
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td>' + detail + '</td>';
      checksEl.appendChild(tr); return tr;
    }
    function n(v) { return Number(v || 0).toLocaleString(); }

    /* ---------- the summary ---------- */
    function render(s) {
      fixesEl.innerHTML = ''; checksEl.innerHTML = '';
      document.getElementById('nu-nofix').classList.remove('d-none');

      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, m = s.migrations, applied = m.filter(function (x) { return x.state !== 'pending'; }).length;
      tile('tables', t.missing.length ? 'mid' : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      tile('migr', s.pending.length ? 'mid' : (s.edited.length ? 'bad' : 'ok'), applied + ' / ' + m.length, s.pending.length ? s.pending.length + ' to apply' : (s.edited.length ? 'file edited after apply' : 'applied'));
      var sv = s.service;
      tile('svc', sv.registered ? 'ok' : (sv.state.indexOf('blocked') === 0 ? 'bad' : 'mid'), sv.registered ? 'id ' + sv.id : '&ndash;', esc(sv.state));
      if (s.data) {
        tile('iec', 'ok', n(s.data.women), 'with an ANC record');
        tile('couns', 'ok', n(s.data.consultations), (s.data.last ? 'last visit ' + esc(s.data.last) : 'nothing recorded yet') + ' &middot; ' + n(s.data.followups) + ' follow-ups');
      } else {
        tile('iec', 'wait', '&ndash;', 'tables not installed');
        tile('couns', 'wait', '&ndash;', 'tables not installed');
      }
      if (sv.registered) document.getElementById('nu-queue').href = 'care/worklist.php?service=' + sv.id;

      m.forEach(function (x) {
        var st = x.state === 'pending' ? 'todo' : (x.state.indexOf('edited') !== -1 ? 'warn' : 'done');
        check(st, 'Migration ' + x.version + ' ' + x.name, esc(x.state) + (x.applied_at ? ' &middot; ' + esc(x.applied_at) : ''));
      });
      check(sv.registered ? 'done' : (sv.state.indexOf('blocked') === 0 ? 'todo' : 'warn'), 'Service CPN in `services`',
            sv.registered ? 'id ' + sv.id + (sv.queue_rows ? ' &middot; ' + n(sv.queue_rows) + ' visits queued so far' : '') : esc(sv.state));
      if (s.files.missing.length) { check('todo', 'Code files', s.files.missing.length + ' of ' + s.files.expected + ' missing'); fix('todo', '<strong>Code files missing:</strong> ' + esc(s.files.missing.slice(0, 6).join(', ')) + (s.files.missing.length > 6 ? ' +' + (s.files.missing.length - 6) + ' more' : '') + ' - git pull or copy them.'); }
      else check('done', 'Code files', 'all ' + s.files.expected + ' files in place');
      check(s.tile.launcher ? 'done' : 'warn', 'CPN tile', s.tile.launcher ? 'Clinical services &rarr; CPN opens the ANC worklist' : 'not on Clinical services (applications1x.php)');
      if (sv.state.indexOf('blocked') === 0) fix('todo', '<strong>Service id 2 is already used</strong> by another service (' + esc(sv.preferred_id_holds) + '). CPN was not registered: the launcher and the worklist route CPN by id 2, so that row must be corrected by hand.');
      if (s.edited.length) fix('warn', '<strong>Migration file(s) ' + esc(s.edited.join(', ')) + ' changed after they were applied.</strong> Put the change in a new numbered file instead; this database keeps the old version.');
      return s;
    }

    /* ---------- decide ---------- */
    function decide(s) {
      if (s.state === 'ready') {
        setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Database ready for CPN.</strong> All ' + s.migrations.length + ' migrations are applied in <strong>' + esc(s.database) + '</strong> and the service is registered (id ' + s.service.id + ').');
        return;
      }
      if (s.state === 'blocked') {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>CPN cannot be deployed yet</strong> - see What to fix. Nothing was changed.');
        return;
      }
      if (s.state === 'adopt') {
        setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>This database has anc_ tables that were installed without the migration runner.</strong> Adopt them once, so updates can run.');
        fix('warn', '<strong>Adopt the existing tables</strong> (records the migrations they already satisfy).', button('adopt', 'Adopt', 'Record the CPN migrations this database already satisfies?'));
        return;
      }
      /* migrate - automatic, once per page load */
      if (manual) { setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>' + s.pending.length + ' migration(s) pending</strong> after the tool you ran. Press Refresh to apply them again.'); return; }
      if (autoDone) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The update did not finish.</strong> See the log below.'); return; }
      autoDone = true; busy = true;
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Updating the database: ' + (s.pending.length ? s.pending.length + ' migration(s) to apply' : '') + (s.pending.length && !s.service.registered ? ' and ' : '') + (!s.service.registered ? 'registering the CPN service' : '') + '&hellip;');
      logEl.innerHTML = '';
      var p = Promise.resolve();
      if (s.pending.length) p = p.then(function () {
        log('applying ' + s.pending.join(', ') + ' (each table is backed up to db/ first)…');
        return postJSON(API + 'migrate.php?action=up&confirm=yes').then(function (r) {
          (r.log || []).forEach(function (l) { log('  ' + l, /FAILED/.test(l) ? 'todo' : 'done'); });
          if (!r.ok) throw new Error(r.error || 'a migration failed - see the red line above');
        });
      });
      if (!s.service.registered) p = p.then(function () {
        log('registering CPN in services…');
        return postJSON(API + 'register_service.php?action=up&confirm=yes').then(function (r) {
          if (!r.ok) throw new Error(r.error || 'not registered');
          log('  ' + r.state + ' (id ' + r.id + ')', 'done');
        });
      });
      p.then(function () { log('Done.', 'done'); })
       .catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
       .then(function () { busy = false; load(); });
    }

    function load() {
      if (busy) return;
      getJSON(API + 'deploy_summary.php').then(function (s) {
        if (!s.ok) throw new Error(s.error || 'summary failed');
        decide(render(s));
      }).catch(function (e) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cannot read the database state:</strong> ' + esc(e.message)); });
    }

    /* the buttons that ask first: Adopt, Revert latest */
    root.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-act]'); if (!b || busy) return;
      if (!window.confirm(b.dataset.ask)) return;
      busy = true; logEl.innerHTML = '';
      log(b.dataset.act === 'down' ? 'reverting the latest migration…' : 'adopting the existing tables…');
      postJSON(API + 'migrate.php?action=' + b.dataset.act + '&confirm=yes').then(function (r) {
        if (r.ok === false) throw new Error(r.error || 'failed');
        (r.log || (r.adopted ? ['adopted: ' + (r.adopted.join(', ') || 'nothing')] : [])).forEach(function (l) { log('  ' + l, 'done'); });
      }).catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; autoDone = true; manual = true; load(); });
    });
    document.getElementById('nu-refresh').addEventListener('click', function () { autoDone = false; manual = false; logEl.classList.add('d-none'); load(); });
    load();
  })();
  </script>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
