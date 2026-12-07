<?php
/**
 * settings/index.php — Admin-only System Settings, entry point (reorganised 23 Nov 2026).
 *
 * One card per Settings area, grouped by what it is for (billing, mother & child, HIV, chronic & specialised care,
 * patient flow, database, guides). The list comes from settings/layout/registry.php, the same list the sidebar is
 * drawn from. Every card says WHAT the area is and WHEN to open it, and, for areas with database tables, shows a
 * live status (up to date / update waiting / needs repair / not installed) read with ModuleSchemaHealer::check().
 *
 * This page only READS: the status check changes nothing (the repair happens on each module's own page and on
 * Settings → Database Migrations). The result is kept for 2 minutes in the session so moving around Settings stays
 * fast; "Check again" reads it fresh.
 *
 * Access: medisoft_require_admin() (settings/admin_guard.php) runs before any output.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();
require_once __DIR__ . '/layout/registry.php';

$hz_e = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);

/* ---------- Insurance Billing: the method currently stored (read only) ---------- */
$hz_ib_badge = null;
$hz_pdo = null;
try {
    require_once __DIR__ . '/../link2.php';
    $hz_pdo = (new Database())->connect();
    $hz_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $hz_ib_row = $hz_pdo->query("SELECT * FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC);
    if ($hz_ib_row) {
        $hz_ib_badge = (int) $hz_ib_row['percentage'] === 1
            ? 'Percentage · ' . (100 - max(0, min(100, (int) ($hz_ib_row['musa_patient_percentage'] ?? 10)))) . '%'
            : 'Ticket Modérateur';
    }
} catch (Throwable $e) {
    $hz_ib_badge = null;   // the card still links to the page, which reports the problem
}

/* ---------- live module status (read only, cached 2 minutes) ---------- */
$hz_status = [];          // healer module id => check() result
$hz_status_error = null;
$hz_status_at = null;
$hz_cache = $_SESSION['hz_settings_status'] ?? null;
if (empty($_GET['refresh']) && is_array($hz_cache) && (time() - (int) ($hz_cache['at'] ?? 0)) < 120) {
    $hz_status = $hz_cache['data']; $hz_status_at = (int) $hz_cache['at'];
} elseif ($hz_pdo) {
    try {
        require_once __DIR__ . '/../app/models/care/ModuleSchemaHealer.php';
        $hz_healer = new ModuleSchemaHealer($hz_pdo);
        $hz_ids = [];
        foreach (hz_settings_items() as $hz_it) foreach ($hz_it['schema'] as $hz_m) $hz_ids[$hz_m] = true;
        foreach (array_keys($hz_ids) as $hz_m) {
            try {
                $c = $hz_healer->check($hz_m);
                $hz_status[$hz_m] = ['ok' => $c['ok'], 'pending' => count($c['pending'] ?? []), 'errors' => count($c['errors'] ?? []),
                    'tables' => count($c['tables']), 'tablesPresent' => count(array_filter($c['tables'], fn($r) => $r['exists'])),
                    'missingCols' => array_sum(array_map(fn($r) => $r['exists'] ? count($r['missing']) : 0, $c['tables']))];
            } catch (Throwable $e) {
                $hz_status[$hz_m] = null;
            }
        }
        $hz_status_at = time();
        $_SESSION['hz_settings_status'] = ['at' => $hz_status_at, 'data' => $hz_status];
    } catch (Throwable $e) {
        $hz_status_error = $e->getMessage();
    }
}

/** One status for a card: the worst of its modules. [key, text, badge class, rank] */
function hz_card_status(array $schema, array $status): ?array
{
    if (!$schema) return null;
    $worst = null;
    foreach ($schema as $m) {
        $s = $status[$m] ?? null;
        if ($s === null)                                   $r = ['unknown', 'Status unknown', 'muted', 1];
        elseif ($s['ok'])                                  $r = ['ok', 'Up to date', 'success', 0];
        elseif ($s['tablesPresent'] === 0 && $s['tables']) $r = ['new', 'Not installed yet', 'muted', 2];
        elseif ($s['missingCols'] || $s['tablesPresent'] < $s['tables']) $r = ['repair', 'Needs repair', 'danger', 4];
        else                                               $r = ['update', 'Update waiting', 'warning', 3];
        if ($worst === null || $r[3] > $worst[3]) $worst = $r;
    }
    return $worst;
}

$hz_counts = ['ok' => 0, 'update' => 0, 'repair' => 0, 'new' => 0, 'unknown' => 0];
$hz_attention = [];
foreach (hz_settings_items() as $hz_it) {
    $st = hz_card_status($hz_it['schema'], $hz_status);
    if (!$st) continue;
    $hz_counts[$st[0]]++;
    if (in_array($st[0], ['repair', 'update'], true)) $hz_attention[] = $hz_it + ['st' => $st];
}
$hz_with_status = array_sum($hz_counts);

$hz_settings_page  = 'overview';
$hz_settings_crumb = 'Overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <!-- every relative href/src below resolves against the Medisoft root,
       whatever folder the app is installed in (config/app_paths.php) -->
  <base href="<?= $hz_e(app_href()) ?>">
  <title>Settings &middot; Medisoft</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <style>
    /* 23 Nov 2026 overview: health strip, search, group intros, card status. Local to this page. */
    .hz-ov-health { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)) 2fr; gap: 12px; margin: 4px 0 18px; }
    .hz-ov-stat { background: #fff; border: 1px solid var(--hz-border, #e2e8f0); border-radius: 10px; padding: 12px 14px; }
    .hz-ov-stat b { display: block; font-size: 24px; line-height: 1.1; font-weight: 800; }
    .hz-ov-stat span { font-size: 12px; color: var(--hz-muted, #64748b); }
    .hz-ov-stat.is-ok b { color: #166534; } .hz-ov-stat.is-update b { color: #92400e; } .hz-ov-stat.is-repair b { color: #991b1b; } .hz-ov-stat.is-new b { color: #475569; }
    .hz-ov-attn { background: #fff; border: 1px solid var(--hz-border, #e2e8f0); border-radius: 10px; padding: 12px 14px; font-size: 12.5px; }
    .hz-ov-attn h3 { font-size: 12px; text-transform: uppercase; letter-spacing: .04em; color: var(--hz-muted, #64748b); margin: 0 0 6px; }
    .hz-ov-attn a.hz-ov-chip { display: inline-flex; align-items: center; gap: 6px; margin: 0 6px 6px 0; padding: 3px 10px; border-radius: 999px;
      text-decoration: none; font-weight: 600; font-size: 12px; border: 1px solid; }
    .hz-ov-chip.is-repair { color: #991b1b; background: #fee2e2; border-color: #fecaca; }
    .hz-ov-chip.is-update { color: #92400e; background: #fef3c7; border-color: #fde68a; }
    .hz-ov-meta { font-size: 12px; color: var(--hz-muted, #64748b); margin-top: 4px; }
    .hz-ov-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0 0 6px; }
    .hz-ov-search { flex: 1 1 260px; max-width: 420px; position: relative; }
    .hz-ov-search input { width: 100%; height: 36px; border-radius: 8px; border: 1px solid var(--hz-border, #cbd5e1); padding: 0 12px 0 34px; font-size: 13px; }
    .hz-ov-search i { position: absolute; left: 12px; top: 11px; font-size: 13px; color: var(--hz-muted, #64748b); }
    .hz-ov-jump a { font-size: 12px; margin-right: 10px; text-decoration: none; }
    .hz-ov-help { font-size: 12.5px; color: var(--hz-muted, #64748b); margin: -4px 0 10px; max-width: 900px; }
    .hz-ov-legend { font-size: 12.5px; margin: 0 0 16px; }
    .hz-ov-legend summary { cursor: pointer; color: var(--hz-primary, #1a4c81); font-weight: 600; }
    .hz-ov-legend ul { margin: 8px 0 0; padding-left: 18px; color: var(--hz-muted, #475569); }
    .hz-set-card .hz-ov-when { margin: 0; font-size: 12px; color: #475569; line-height: 1.45; }
    .hz-set-card .hz-ov-when b { color: #334155; }
    .hz-set-card.is-danger { border-color: #fecaca; }
    .hz-ov-badges { margin-left: auto; display: flex; gap: 4px; flex-wrap: wrap; justify-content: flex-end; }
    .hz-set-card-head .hz-ov-badges .hz-badge { margin-left: 0; }
    .hz-badge-muted { background: #f1f5f9; color: #475569; }
    .hz-ov-none { display: none; font-size: 13px; color: var(--hz-muted, #64748b); }
    @media (max-width: 1100px) { .hz-ov-health { grid-template-columns: repeat(2, minmax(0, 1fr)); } .hz-ov-attn { grid-column: 1 / -1; } }
  </style>
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Settings</h1>
            <p class="hz-set-sub">Everything an administrator configures or checks in Medisoft. Each card says what the area is and when to open it.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/migrations.php"><i class="fas fa-layer-group"></i> Database Migrations</a>
          </div>
        </div>

        <!-- ============ health at a glance ============ -->
        <?php if ($hz_status_error !== null): ?>
          <div class="hz-set-banner is-err" role="status"><i class="fas fa-exclamation-circle"></i><p>The module status could not be read: <?= $hz_e($hz_status_error) ?>. The cards below still open every page.</p></div>
        <?php elseif ($hz_with_status): ?>
        <section class="hz-ov-health" aria-label="Module health">
          <div class="hz-ov-stat is-ok"><b><?= $hz_counts['ok'] ?></b><span>areas up to date</span></div>
          <div class="hz-ov-stat is-update"><b><?= $hz_counts['update'] ?></b><span>with an update waiting</span></div>
          <div class="hz-ov-stat is-repair"><b><?= $hz_counts['repair'] ?></b><span>need a repair</span></div>
          <div class="hz-ov-stat is-new"><b><?= $hz_counts['new'] ?></b><span>not installed yet</span></div>
          <div class="hz-ov-attn">
            <h3>Needs your attention</h3>
            <?php if ($hz_attention): ?>
              <?php foreach ($hz_attention as $hz_a): ?>
                <a class="hz-ov-chip is-<?= $hz_e($hz_a['st'][0]) ?>" href="<?= $hz_e($hz_a['href']) ?>"><i class="fas <?= $hz_e($hz_a['icon']) ?>"></i> <?= $hz_e($hz_a['menu'] ?? $hz_a['label']) ?></a>
              <?php endforeach; ?>
              <div class="hz-ov-meta">Open one: its page repairs it automatically. Or open <a href="settings/migrations.php">Database Migrations</a> to repair all of them at once.</div>
            <?php else: ?>
              <span style="color:#166534"><i class="fas fa-check-circle"></i> Nothing. Every installed module has all its tables and columns.</span>
            <?php endif; ?>
            <div class="hz-ov-meta">
              Checked <?= $hz_status_at ? date('H:i', $hz_status_at) : '' ?> &middot; <a href="settings/?refresh=1">Check again</a>
            </div>
          </div>
        </section>
        <?php endif; ?>

        <details class="hz-ov-legend">
          <summary><i class="fas fa-info-circle"></i> How to read this page</summary>
          <ul>
            <li><b>Up to date</b> &mdash; every table and column the module needs is in the database.</li>
            <li><b>Update waiting</b> &mdash; new code arrived (git pull) and its migration has not run yet. Opening the module page runs it.</li>
            <li><b>Needs repair</b> &mdash; a table or column is missing. Opening the module page adds it (after a backup); nothing is ever deleted.</li>
            <li><b>Not installed yet</b> &mdash; the facility has not used this module. Opening its page installs its tables.</li>
            <li><i class="fas fa-exclamation-triangle text-danger"></i> <b>Can delete data</b> &mdash; the tool rewrites or empties tables. Take a backup first.</li>
            <li>This page only reads; it never changes the database.</li>
          </ul>
        </details>

        <div class="hz-ov-tools">
          <label class="hz-ov-search">
            <i class="fas fa-search"></i>
            <input type="search" id="hzOvFind" placeholder="Find a setting or module (e.g. irembo, HIV, beds, primary key)" autocomplete="off" aria-label="Find a setting or module">
          </label>
          <span class="hz-ov-jump">
            <?php foreach (HZ_SETTINGS_GROUPS as $hz_gk => $hz_g): ?>
              <a href="settings/#grp-<?= $hz_e($hz_gk) ?>"><?= $hz_e($hz_g['label']) ?></a>
            <?php endforeach; ?>
          </span>
        </div>

        <?php foreach (HZ_SETTINGS_GROUPS as $hz_gk => $hz_g): ?>
          <section class="hz-ov-group" id="grp-<?= $hz_e($hz_gk) ?>" data-group>
            <h2 class="hz-set-label"><?= $hz_e($hz_g['label']) ?></h2>
            <p class="hz-ov-help"><?= $hz_e($hz_g['help']) ?></p>
            <div class="hz-set-grid">
              <?php foreach ($hz_g['items'] as $hz_it):
                  $hz_it += ['danger' => false, 'schema' => []];
                  $hz_st = hz_card_status($hz_it['schema'], $hz_status);
                  $hz_tid = 'hzSet_' . preg_replace('/\W/', '_', $hz_it['id']); ?>
                <section class="hz-set-card<?= $hz_it['danger'] ? ' is-danger' : '' ?>" aria-labelledby="<?= $hz_tid ?>"
                         data-find="<?= $hz_e(strtolower($hz_it['label'] . ' ' . ($hz_it['menu'] ?? '') . ' ' . $hz_it['what'] . ' ' . $hz_it['when'] . ' ' . $hz_g['label'])) ?>">
                  <div class="hz-set-card-head">
                    <span class="hz-set-icon"><i class="fas <?= $hz_e($hz_it['icon']) ?>"></i></span>
                    <h3 class="hz-set-card-title" id="<?= $hz_tid ?>"><?= $hz_e($hz_it['label']) ?></h3>
                    <span class="hz-ov-badges">
                      <?php if ($hz_it['id'] === 'insurance-billing' && $hz_ib_badge !== null): ?><span class="hz-badge hz-badge-info"><?= $hz_e($hz_ib_badge) ?></span><?php endif; ?>
                      <?php if ($hz_st): ?><span class="hz-badge hz-badge-<?= $hz_e($hz_st[2]) ?>"><?= $hz_e($hz_st[1]) ?></span><?php endif; ?>
                      <?php if ($hz_it['danger']): ?><span class="hz-badge hz-badge-danger" title="Can delete or rewrite data"><i class="fas fa-exclamation-triangle"></i> Can delete data</span><?php endif; ?>
                    </span>
                  </div>
                  <p class="hz-set-card-desc"><?= $hz_e($hz_it['what']) ?></p>
                  <p class="hz-ov-when"><b>Open it</b> <?= $hz_e(lcfirst($hz_it['when'])) ?></p>
                  <div class="hz-set-card-foot">
                    <a class="hz-btn hz-btn-primary hz-btn-sm" href="<?= $hz_e($hz_it['href']) ?>"><i class="fas fa-arrow-right"></i> Open</a>
                  </div>
                </section>
              <?php endforeach; ?>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_eye">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-eye"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_eye">Eye-care</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the Eye-care module: files, eye_ tables, migrations and the selftest.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/eye_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_pharmacy">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-pills"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_pharmacy">Pharmacy</h3>
            </div>
            <p class="hz-set-card-desc">Check Dispensing and Stock, and control the sending of daily consumption and stock levels to RMS.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/pharmacy_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_xfer">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-random"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_xfer">Internal Transfer</h3>
            </div>
            <p class="hz-set-card-desc">Table setup for the patient transfer inside the facility: the internal_transfers log table, the INTER-TRANSFER service (20) and the places that use them.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/internal_transfer_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
        </div>

        <h2 class="hz-set-label">Database tools</h2>

        <div class="hz-set-grid">
          <section class="hz-set-card" aria-labelledby="hzSetDep_tables">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-database"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_tables">Table Resets</h3>
            </div>
            <p class="hz-set-card-desc">Empties the chosen table (patients, orders, queue&hellip;) and restarts its numbering, or sets the HIE status back. Cannot be undone: take a backup first.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/tables.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>

  <script>
  (function () {
    'use strict';
    /* Filter the cards as you type. Purely a view filter: nothing is fetched or changed. */
    var input = document.getElementById('hzOvFind'), none = document.getElementById('hzOvNone');
    if (!input) return;
    input.addEventListener('input', function () {
      var q = input.value.trim().toLowerCase(), any = false;
      document.querySelectorAll('[data-group]').forEach(function (g) {
        var shown = 0;
        g.querySelectorAll('[data-find]').forEach(function (c) {
          var hit = !q || c.getAttribute('data-find').indexOf(q) !== -1;
          c.style.display = hit ? '' : 'none';
          if (hit) shown++;
        });
        g.style.display = shown ? '' : 'none';
        if (shown) any = true;
      });
      none.style.display = any ? 'none' : 'block';
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === '/' && document.activeElement !== input && !/input|textarea|select/i.test(document.activeElement.tagName)) { ev.preventDefault(); input.focus(); }
    });
  })();
  </script>
</body>
</html>
