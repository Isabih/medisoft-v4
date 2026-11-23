<?php
/**
 * settings/cancer_deployment.php — Breast & Cervical Cancer Screening deployment.
 * Check files, cancer_ migrations, CANCER SCREENING service (27), consult acts, selftest.
 * Auto-applies pending migrations, registers the service, and seeds CAN-* acts once per load.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
$hz_schema_modules = ['cancer'];   // 23 Nov 2026: every table and column of this module, checked and auto-migrated on each load
require __DIR__ . '/sections/schema-autoheal-run.php';

$hz_settings_page  = 'cancer';
$hz_settings_crumb = 'Cancer Screening Deployment';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Cancer Screening Deployment &middot; Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Cancer Screening deployment</h1>
            <p class="hz-set-sub">Breast &amp; Cervical forms, cancer_ tables, service 27, consultation acts and the selftest — checked and kept up to date from one screen.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <div class="hz-dep">
<?php require __DIR__ . '/sections/schema-autoheal-card.php'; ?>
  <div id="cs" class="pb-4">

    <div class="card shadow mb-3">
      <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between">
          <h4 class="mb-2 mr-3"><i class="fas fa-ribbon text-danger"></i> Cancer Screening</h4>
          <div class="mb-2">
            <button type="button" id="cs-refresh" class="btn btn-sm btn-outline-secondary"><i class="fas fa-sync-alt"></i> Refresh</button>
            <a id="cs-queue" href="care/worklist.php?service=27" target="_blank" rel="noopener" class="btn btn-sm btn-primary"><i class="fas fa-clipboard-list"></i> Today's queue</a>
          </div>
        </div>
        <div id="cs-banner" class="alert alert-secondary mb-3"><i class="fas fa-spinner fa-spin"></i> Checking the database&hellip;</div>

        <div class="row">
          <?php foreach ([
            ['db', 'Database', 'fa-server'], ['tables', 'cancer_ tables', 'fa-table'], ['migr', 'Migrations', 'fa-list-ol'],
            ['svc', 'Service', 'fa-hospital'], ['acts', 'Consult acts', 'fa-file-invoice'], ['visits', 'Visits', 'fa-user'],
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
        <pre id="cs-log" class="bg-light border rounded p-2 mt-2 mb-0 d-none"></pre>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between">
        <h5 class="mb-0"><i class="fas fa-stethoscope"></i> Selftest</h5>
        <button type="button" id="cs-selftest-run" class="btn btn-sm btn-outline-secondary"><i class="fas fa-play"></i> Run selftest</button>
      </div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="cs-selftest">
          <tr><td colspan="2" class="text-muted">Runs when tables are in place. Read-only schema, service, wiring and act checks.</td></tr>
        </tbody></table>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-tools"></i> What to fix</h5></div>
      <div class="card-body">
        <ul id="cs-fixes" class="mb-0 pl-3"></ul>
        <p id="cs-nofix" class="text-success mb-0 d-none"><i class="fas fa-check-circle"></i> Nothing to fix.</p>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-header bg-white"><h5 class="mb-0"><i class="fas fa-clipboard-check"></i> Checks</h5></div>
      <div class="card-body p-0">
        <table class="table table-sm checks mb-0"><tbody id="cs-checks"></tbody></table>
      </div>
    </div>

    <div class="card shadow mb-3">
      <div class="card-body adv">
        <details>
          <summary>Advanced tools (for technicians)</summary>
          <p class="small text-muted mt-2 mb-2">Links open in a new tab. Buttons ask first.</p>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/deploy_summary.php">Summary (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/migrate.php">Migration status</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/register_service.php">Service status</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/selftest.php">Selftest (JSON)</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/seed_acts.php">Acts status</a>
          <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="app/api/cancer/repair_clientts.php">clientts.mouvement_id status</a>
          <button type="button" class="btn btn-sm btn-outline-danger" data-act="down"
                  data-ask="Revert the LATEST cancer migration? Tables are backed up to db/ first. Recovery only.">Revert latest migration</button>
        </details>
      </div>
    </div>
  </div>

  <script>
  (function () {
    var API = 'app/api/cancer/';
    var root = document.getElementById('cs');
    var banner = document.getElementById('cs-banner');
    var logEl = document.getElementById('cs-log');
    var fixesEl = document.getElementById('cs-fixes');
    var checksEl = document.getElementById('cs-checks');
    var stEl = document.getElementById('cs-selftest');
    var autoDone = false, busy = false, manual = false;

    function esc(t) { return String(t).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
    function readJSON(r, url) {
      if (r.status === 403) throw new Error('refused — open this page on the server itself, or sign in as admin');
      return r.text().then(function (t) { try { return JSON.parse(t); } catch (e) { throw new Error('HTTP ' + r.status + ' from ' + url.split('?')[0].split('/').pop()); } });
    }
    function getJSON(url) { return fetch(url, { cache: 'no-store', credentials: 'same-origin' }).then(function (r) { return readJSON(r, url); }); }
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
    function button(act, label, ask) { return ' <button type="button" class="btn btn-sm btn-outline-primary ml-1" data-act="' + act + '" data-ask="' + esc(ask) + '">' + label + '</button>'; }
    function fix(cls, html, extra) {
      var li = document.createElement('li'); li.className = 'mb-2';
      li.innerHTML = '<span class="' + cls + '">' + html + '</span>' + (extra || '');
      fixesEl.appendChild(li); document.getElementById('cs-nofix').classList.add('d-none');
    }
    function check(state, label, detail) {
      var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger', info: 'fa-info-circle text-secondary' }[state];
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(label) + '</td><td>' + detail + '</td>';
      checksEl.appendChild(tr);
    }
    function n(v) { return Number(v || 0).toLocaleString(); }
    function paintSelftest(self) {
      if (!self || !self.lines) {
        stEl.innerHTML = '<tr><td colspan="2" class="text-muted">Selftest not run yet (tables missing).</td></tr>';
        return;
      }
      stEl.innerHTML = '';
      self.lines.forEach(function (l) {
        var st = l.status === 'PASS' ? 'done' : (l.status === 'WARN' ? 'warn' : 'todo');
        var ic = { done: 'fa-check-circle text-success', warn: 'fa-exclamation-triangle text-warning', todo: 'fa-times-circle text-danger' }[st];
        var tr = document.createElement('tr');
        tr.innerHTML = '<td><i class="fas ' + ic + '"></i> ' + esc(l.status) + '</td><td>' + esc(l.message) + '</td>';
        stEl.appendChild(tr);
      });
    }

    function render(s) {
      fixesEl.innerHTML = ''; checksEl.innerHTML = '';
      document.getElementById('cs-nofix').classList.remove('d-none');

      tile('db', 'ok', '<span style="font-size:16px">' + esc(s.database) + '</span>', 'MySQL ' + esc(String(s.mysql).split('-')[0]));
      var t = s.tables, m = s.migrations || [], applied = m.filter(function (x) { return x.state !== 'pending'; }).length;
      tile('tables', t.missing.length ? 'mid' : 'ok', t.present + ' / ' + t.expected, t.missing.length ? t.missing.length + ' missing' : 'all created');
      tile('migr', (s.pending || []).length ? 'mid' : ((s.edited || []).length ? 'bad' : 'ok'), applied + ' / ' + m.length, (s.pending || []).length ? s.pending.length + ' to apply' : 'applied');
      var sv = s.service || {};
      tile('svc', sv.registered ? 'ok' : (String(sv.state || '').indexOf('blocked') === 0 ? 'bad' : 'mid'), sv.registered ? 'id ' + sv.id : '&ndash;', esc(sv.state || ''));
      var acts = s.acts || [];
      tile('acts', acts.length >= 2 ? 'ok' : 'mid', n(acts.length), acts.length ? acts.map(function (a) { return a.code; }).join(', ') : 'none seeded');
      if (s.data) tile('visits', 'ok', n(s.data.visits), n(s.data.cervical) + ' cervical &middot; ' + n(s.data.breast) + ' breast &middot; ' + n(s.data.queued) + ' queued today');
      else tile('visits', 'wait', '&ndash;', 'tables not installed');
      if (sv.registered) document.getElementById('cs-queue').href = 'care/worklist.php?service=' + sv.id;

      m.forEach(function (x) {
        var st = x.state === 'pending' ? 'todo' : (String(x.state).indexOf('edited') !== -1 ? 'warn' : 'done');
        check(st, 'Migration ' + x.version + ' ' + x.name, esc(x.state) + (x.applied_at ? ' &middot; ' + esc(x.applied_at) : ''));
      });
      check(sv.registered ? 'done' : 'todo', 'Service CANCER SCREENING', sv.registered ? 'id ' + sv.id : esc(sv.state || 'not registered'));
      check(acts.length >= 2 ? 'done' : 'warn', 'Consultation / lab acts', acts.length ? esc(acts.map(function (a) { return a.code; }).join(', ')) : 'CAN-CONS / CAN-FU not seeded');
      if ((s.files.missing || []).length) {
        check('todo', 'Code files', s.files.missing.length + ' of ' + s.files.expected + ' missing');
        fix('todo', '<strong>Code files missing:</strong> ' + esc(s.files.missing.slice(0, 8).join(', ')));
      } else check('done', 'Code files', 'all ' + s.files.expected + ' in place');

      var w = s.wiring || {};
      check(w.hz_clinical ? 'done' : 'todo', 'hz_is_cancer_service', w.hz_clinical ? 'wired in care/api/hz_clinical.php' : 'missing');
      check(w.worklist ? 'done' : 'todo', 'Worklist profile', w.worklist ? 'opens cancer/cancer-care.php' : 'missing');
      check(w.runner ? 'done' : 'todo', 'Migration runner', w.runner ? 'module cancer registered' : 'missing');
      check(w.tile ? 'done' : 'warn', 'CANCER SCREENING tile', w.tile ? 'on Clinical Services' : 'not on applications1x.php');

      var ct = (s.host && s.host.clientts) || {};
      check(ct.ok ? 'done' : 'todo', 'clientts.mouvement_id', esc(ct.detail || 'unknown'));
      if (!ct.ok) {
        fix('todo',
          '<strong>Reception queue insert will fail</strong> (SQL 1364: Field mouvement_id has no default). ' + esc(ct.detail || ''),
          ct.can_repair
            ? button('repair_clientts', 'Repair clientts', 'Restore AUTO_INCREMENT PRIMARY KEY on clientts.mouvement_id? Safe when ids are unique.')
            : '');
      }

      if (String(sv.state || '').indexOf('blocked') === 0) fix('todo', '<strong>Service id 27 is already used</strong> (' + esc(sv.preferred_id_holds || '') + ').');
      if ((s.edited || []).length) fix('warn', '<strong>Migration file(s) edited after apply:</strong> ' + esc(s.edited.join(', ')));
      if (acts.length < 2) fix('warn', '<strong>Screening consult acts missing.</strong> Refresh to seed CAN-CONS / CAN-FU (and optional CAN-HPV / CAN-BUS).');

      paintSelftest(s.selftest);
      if (s.selftest && s.selftest.fail) {
        check('todo', 'Selftest', esc(s.selftest.summary));
        (s.selftest.lines || []).filter(function (l) { return l.status === 'FAIL'; }).forEach(function (l) {
          fix('todo', '<strong>Selftest:</strong> ' + esc(l.message));
        });
      } else if (s.selftest) {
        check(s.selftest.warn ? 'warn' : 'done', 'Selftest', esc(s.selftest.summary));
      }
      return s;
    }

    function decide(s) {
      if (s.state === 'ready') {
        setBanner('success', '<i class="fas fa-check-circle"></i> <strong>Database ready for Cancer Screening.</strong> Migrations applied in <strong>' + esc(s.database) + '</strong>, service id ' + s.service.id + ', acts seeded.');
        return;
      }
      if (s.state === 'blocked') {
        setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>Cancer Screening cannot be deployed yet</strong> — see What to fix.');
        return;
      }
      if (s.state === 'adopt') {
        setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> <strong>cancer_ tables exist without a migration ledger.</strong> Adopt them once.');
        fix('warn', '<strong>Adopt the existing tables</strong>', button('adopt', 'Adopt', 'Record the cancer migrations this database already satisfies?'));
        return;
      }
      if (manual) { setBanner('warning', '<i class="fas fa-exclamation-triangle"></i> Pending work remains after the last tool. Press Refresh.'); return; }
      if (autoDone) { setBanner('danger', '<i class="fas fa-times-circle"></i> <strong>The update did not finish.</strong> See the log.'); return; }
      autoDone = true; busy = true;
      var needActs = !(s.acts && s.acts.length >= 2);
      var needClientts = !((s.host && s.host.clientts && s.host.clientts.ok));
      setBanner('info', '<i class="fas fa-spinner fa-spin"></i> Updating: migrations / service / acts / host queue&hellip;');
      logEl.innerHTML = '';
      var p = Promise.resolve();
      if (needClientts) p = p.then(function () {
        log('repairing clientts.mouvement_id (AUTO_INCREMENT PK)…');
        return postJSON(API + 'repair_clientts.php?confirm=yes').then(function (r) {
          (r.log || []).forEach(function (l) { log('  ' + l, 'done'); });
          if (!r.ok) throw new Error(r.error || 'clientts repair failed');
          log('  ' + ((r.status && r.status.detail) || 'repaired'), 'done');
        });
      });
      if ((s.pending || []).length) p = p.then(function () {
        log('applying ' + s.pending.join(', ') + '…');
        return postJSON(API + 'migrate.php?action=up&confirm=yes').then(function (r) {
          (r.log || []).forEach(function (l) { log('  ' + l, /FAILED/.test(l) ? 'todo' : 'done'); });
          if (!r.ok) throw new Error(r.error || 'migration failed');
        });
      });
      if (!s.service.registered) p = p.then(function () {
        log('registering CANCER SCREENING…');
        return postJSON(API + 'register_service.php?confirm=yes').then(function (r) {
          if (!r.ok) throw new Error(r.error || 'not registered');
          log('  registered id ' + (r.service && r.service.id), 'done');
        });
      });
      if (needActs) p = p.then(function () {
        log('seeding CAN-* acts…');
        return postJSON(API + 'seed_acts.php?confirm=yes').then(function (r) {
          if (!r.ok) throw new Error(r.error || 'acts not seeded');
          log('  added: ' + ((r.added && r.added.length) ? r.added.join(', ') : 'none (already present)'), 'done');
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

    root.addEventListener('click', function (ev) {
      var b = ev.target.closest('[data-act]'); if (!b || busy) return;
      if (!window.confirm(b.dataset.ask)) return;
      busy = true; logEl.innerHTML = '';
      var act = b.dataset.act;
      if (act === 'repair_clientts') {
        log('repairing clientts.mouvement_id…');
        postJSON(API + 'repair_clientts.php?confirm=yes').then(function (r) {
          if (r.ok === false) throw new Error(r.error || 'failed');
          (r.log || []).forEach(function (l) { log('  ' + l, 'done'); });
        }).catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
          .then(function () { busy = false; autoDone = false; manual = false; load(); });
        return;
      }
      log(act === 'down' ? 'reverting…' : 'adopting…');
      postJSON(API + 'migrate.php?action=' + act + '&confirm=yes').then(function (r) {
        if (r.ok === false) throw new Error(r.error || 'failed');
        (r.log || (r.adopted ? ['adopted'] : [])).forEach(function (l) { log('  ' + l, 'done'); });
      }).catch(function (e) { log('STOPPED: ' + e.message, 'todo'); })
        .then(function () { busy = false; autoDone = true; manual = true; load(); });
    });
    document.getElementById('cs-refresh').addEventListener('click', function () { autoDone = false; manual = false; logEl.classList.add('d-none'); load(); });
    document.getElementById('cs-selftest-run').addEventListener('click', function () {
      getJSON(API + 'selftest.php').then(function (r) {
        paintSelftest(r);
        setBanner(r.ok ? 'success' : 'warning', '<i class="fas fa-' + (r.ok ? 'check' : 'exclamation') + '-circle"></i> Selftest: ' + esc(r.summary || ''));
      }).catch(function (e) { setBanner('danger', esc(e.message)); });
    });
    load();
  })();
  </script>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
