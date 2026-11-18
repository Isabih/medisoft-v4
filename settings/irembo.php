<?php
/**
 * settings/irembo.php — Admin-only. Settings > Irembo.
 *
 * Everything about the Irembo (e-payment) connection of this facility in one place:
 *   - Status: is the settings table there, is every value filled, can the secret be read, is the key file there.
 *   - Settings: edit the row of local_irembo_settings (id = 1) that app/api/insert_tm_and_receipt.php and
 *     detail/js/irembo.js read through app/config/irembo_settings.php.
 *   - Activity: Irembo receipts of the last 30 days, and a link to the cashier's Irembo report.
 *   - Recent log: the tail of storage/logs/irembo.log, with keys and phone numbers masked.
 *
 * The table is created automatically when missing (db/migrations/2026_11_01_local_irembo_settings.sql, applied by
 * db/auto_migrate.php; irembo_ensure_settings_table() covers a request that only included link2.php).
 *
 * The secret key is write-only here: it is encrypted (AES-256-GCM, key in medisoft_private/irembo_settings.key) before
 * it is stored and is never shown again; leave the field empty to keep the saved one.
 * "Enabled" is stored but payments do not check it (requested 2026-11-01).
 *
 * Access: medisoft_require_admin() runs before any output; a POST also needs this session's CSRF token.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

require_once __DIR__ . '/../link2.php';
require_once __DIR__ . '/../app/config/irembo_settings.php';

if (empty($_SESSION['hz_settings_csrf'])) {
  $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
}

$hz_errors = [];
$hz_pdo = null;
try {
  $hz_pdo = (new Database())->connect();
  $hz_pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
  $hz_errors[] = 'The database could not be reached.';
}

/* the table is created when it is missing (same file the auto migration applies) */
$hz_table_created = false;
if ($hz_pdo) {
  try {
    $hz_pdo->query("SELECT 1 FROM local_irembo_settings LIMIT 1");
  } catch (Throwable $e) {
    $hz_table_created = irembo_ensure_settings_table($hz_pdo);
    if (!$hz_table_created) {
      $hz_errors[] = 'The table local_irembo_settings does not exist and could not be created.';
    }
  }
}

function hz_irembo_row(?PDO $pdo): ?array
{
  if (!$pdo) return null;
  try {
    $r = $pdo->query("SELECT * FROM local_irembo_settings WHERE id = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
  } catch (Throwable $e) {
    return null;
  }
}
$hz_row = hz_irembo_row($hz_pdo);

/* ===== save ===== */
$hz_form = [
  'fosa_id'        => (string) ($hz_row['fosa_id'] ?? ''),
  'pai'            => (string) ($hz_row['payment_account_identifier'] ?? ''),
  'item_code'      => (string) ($hz_row['item_code'] ?? ''),
  'public_key'     => (string) ($hz_row['public_key'] ?? ''),
  'callback_url'   => (string) ($hz_row['callback_url'] ?? ''),
  'is_enabled'     => (int) ($hz_row['is_enabled'] ?? 0),
];
if ($hz_row === null && $hz_form['fosa_id'] === '' && $hz_pdo) {
  try {   /* first save: suggest this facility's FOSA id */
    $fid = $hz_pdo->query("SELECT fosaid FROM address WHERE address_id = 1")->fetchColumn();
    if ($fid) $hz_form['fosa_id'] = str_pad((string) $fid, 4, '0', STR_PAD_LEFT);
  } catch (Throwable $e) {}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $hz_pdo) {
  $hz_form = [
    'fosa_id'      => trim((string) ($_POST['fosa_id'] ?? '')),
    'pai'          => trim((string) ($_POST['payment_account_identifier'] ?? '')),
    'item_code'    => trim((string) ($_POST['item_code'] ?? '')),
    'public_key'   => trim((string) ($_POST['public_key'] ?? '')),
    'callback_url' => trim((string) ($_POST['callback_url'] ?? '')),
    'is_enabled'   => !empty($_POST['is_enabled']) ? 1 : 0,
  ];
  $hz_secret = trim((string) ($_POST['secret_key'] ?? ''));

  if (!hash_equals($_SESSION['hz_settings_csrf'], (string) ($_POST['csrf'] ?? ''))) {
    $hz_errors[] = 'Your session expired or the form was submitted from elsewhere. Please try again.';
  } else {
    if (!preg_match('/^[0-9A-Za-z]{1,20}$/', $hz_form['fosa_id']))                         $hz_errors[] = 'FOSA id: letters and digits only (up to 20), for example 0445.';
    if (!preg_match('/^[A-Za-z0-9_\-]{1,150}$/', $hz_form['pai']))                          $hz_errors[] = 'Payment account identifier: letters, digits, "_" and "-" only, for example ZAZAHC_RWF.';
    if (!preg_match('/^[A-Za-z0-9_\-]{1,150}$/', $hz_form['item_code']))                    $hz_errors[] = 'Item code: letters, digits, "_" and "-" only, for example PC-87d7bff8d4.';
    if (!preg_match('/^pk_(live|test)_[A-Za-z0-9]{8,450}$/', $hz_form['public_key']))       $hz_errors[] = 'Public key must look like pk_live_… (or pk_test_…).';
    if ($hz_form['callback_url'] !== '' && (!preg_match('~^https://[^\s]{4,480}$~', $hz_form['callback_url']) || !filter_var($hz_form['callback_url'], FILTER_VALIDATE_URL)))
                                                                                             $hz_errors[] = 'Callback URL must be a full https:// address, or empty to use the default.';
    $hz_has_secret = $hz_row !== null && trim((string) $hz_row['secret_ciphertext']) !== '';
    if ($hz_secret !== '' && !preg_match('/^sk_(live|test)_[A-Za-z0-9]{8,450}$/', $hz_secret)) $hz_errors[] = 'Secret key must look like sk_live_… (or sk_test_…).';
    if ($hz_secret === '' && !$hz_has_secret)                                                $hz_errors[] = 'Enter the secret key: none is saved yet.';

    if (!$hz_errors) {
      $cipher = null;
      if ($hz_secret !== '') {
        if (!irembo_settings_ensure_key() || ($cipher = irembo_settings_encrypt($hz_secret)) === null) {
          $hz_errors[] = 'The secret could not be encrypted: the key file ' . basename(irembo_settings_key_file()) . ' is missing and could not be created next to the web folder. Nothing was saved.';
        }
      }
      if (!$hz_errors) {
        try {
          $p = [$hz_form['fosa_id'], $hz_form['pai'], $hz_form['item_code'], $hz_form['public_key'], $hz_form['callback_url'] !== '' ? $hz_form['callback_url'] : null, $hz_form['is_enabled']];
          if ($hz_row === null) {
            $st = $hz_pdo->prepare("INSERT INTO local_irembo_settings (id, fosa_id, payment_account_identifier, item_code, public_key, callback_url, is_enabled, secret_ciphertext) VALUES (1, ?, ?, ?, ?, ?, ?, ?)");
            $st->execute(array_merge($p, [$cipher]));
          } elseif ($cipher !== null) {
            $st = $hz_pdo->prepare("UPDATE local_irembo_settings SET fosa_id = ?, payment_account_identifier = ?, item_code = ?, public_key = ?, callback_url = ?, is_enabled = ?, secret_ciphertext = ? WHERE id = 1");
            $st->execute(array_merge($p, [$cipher]));
          } else {
            $st = $hz_pdo->prepare("UPDATE local_irembo_settings SET fosa_id = ?, payment_account_identifier = ?, item_code = ?, public_key = ?, callback_url = ?, is_enabled = ? WHERE id = 1");
            $st->execute($p);
          }
          header('Location: ' . app_href('settings/irembo.php') . '?saved=1' . ($cipher !== null ? '&secret=1' : ''));
          exit;
        } catch (Throwable $e) {
          error_log('settings/irembo: save failed: ' . $e->getMessage());
          $hz_errors[] = 'The settings could not be saved.';
        }
      }
    }
  }
}

$hz_saved = empty($hz_errors) && isset($_GET['saved']);

/* ===== status ===== */
$hz_secret_plain = '';
$hz_secret_ok = false;
if ($hz_row) {
  $hz_secret_plain = irembo_settings_secret($hz_row);
  $hz_secret_ok = $hz_secret_plain !== '';
}
$hz_secret_kind = $hz_secret_ok ? (strpos($hz_secret_plain, 'sk_live_') === 0 ? 'live' : (strpos($hz_secret_plain, 'sk_test_') === 0 ? 'test' : 'unknown')) : '';
$hz_secret_plain = '';   // never used again

$hz_fosa_addr = '';
if ($hz_pdo) {
  try { $hz_fosa_addr = (string) $hz_pdo->query("SELECT fosaid FROM address WHERE address_id = 1")->fetchColumn(); } catch (Throwable $e) {}
}
$hz_key_file = irembo_settings_key_file();
$hz_key_from_env = (getenv('IREMBO_SETTINGS_KEY') !== false && getenv('IREMBO_SETTINGS_KEY') !== '');
$hz_key_ok = irembo_settings_key() !== null;

$hz_pk = (string) ($hz_row['public_key'] ?? '');
$hz_checks = [];
$add = function (string $label, string $state, string $detail) use (&$hz_checks) { $hz_checks[] = [$label, $state, $detail]; };   // state: ok | warn | bad
$add('Settings table', $hz_row !== null || $hz_table_created ? ($hz_row ? 'ok' : 'warn') : 'bad',
     $hz_row ? 'local_irembo_settings has its row (id 1).' : ($hz_table_created ? 'The table was just created. Fill in the settings below.' : 'No row yet. Fill in the settings below.'));
$add('FOSA id', $hz_row && $hz_row['fosa_id'] !== '' ? ((ltrim((string) $hz_row['fosa_id'], '0') === ltrim($hz_fosa_addr, '0') || $hz_fosa_addr === '') ? 'ok' : 'warn') : 'bad',
     $hz_row ? ('Saved: ' . $hz_row['fosa_id'] . ($hz_fosa_addr !== '' && ltrim((string) $hz_row['fosa_id'], '0') !== ltrim($hz_fosa_addr, '0') ? ' · this facility (address.fosaid) is ' . $hz_fosa_addr : '')) : 'Not set.');
$add('Payment account identifier', $hz_row && $hz_row['payment_account_identifier'] !== '' ? 'ok' : 'bad', $hz_row ? (string) $hz_row['payment_account_identifier'] : 'Not set.');
$add('Item code', $hz_row && $hz_row['item_code'] !== '' ? 'ok' : 'bad', $hz_row ? (string) $hz_row['item_code'] : 'Not set.');
$add('Public key', $hz_pk !== '' ? (strpos($hz_pk, 'pk_live_') === 0 ? 'ok' : 'warn') : 'bad',
     $hz_pk !== '' ? (strpos($hz_pk, 'pk_live_') === 0 ? 'Live key' : 'Not a live key (test or unknown)') . ' · ' . substr($hz_pk, 0, 8) . '…' : 'Not set.');
$add('Secret key', $hz_secret_ok ? ($hz_secret_kind === 'live' ? 'ok' : 'warn') : 'bad',
     $hz_secret_ok ? 'Saved and readable (' . $hz_secret_kind . ' key). It is never shown.' : ($hz_row ? 'Saved but cannot be read: the key file is missing or does not match. Enter the secret again below.' : 'Not saved.'));
$add('Encryption key', $hz_key_ok ? 'ok' : 'warn',
     $hz_key_ok ? ($hz_key_from_env ? 'From the IREMBO_SETTINGS_KEY environment variable.' : 'File ' . basename($hz_key_file) . ' in the medisoft_private folder (outside the web folder). Keep a copy of it.') : 'No key yet. It is created when you save a secret.');
$hz_cb = (string) ($hz_row['callback_url'] ?? '');
$add('Callback URL', 'ok', $hz_cb !== '' ? $hz_cb : 'Empty: the built-in default is used.');
$add('Enabled flag', 'ok', ($hz_row && (int) $hz_row['is_enabled'] === 1 ? 'On.' : 'Off.') . ' Information only: payments use these settings whichever way it is set.');
$hz_bad = count(array_filter($hz_checks, fn($c) => $c[1] === 'bad'));
$hz_warn = count(array_filter($hz_checks, fn($c) => $c[1] === 'warn'));

/* ===== activity: Irembo receipts, last 30 days ===== */
$hz_act = null;
if ($hz_pdo) {
  try {
    $hz_act = $hz_pdo->query("
      SELECT COUNT(DISTINCT CASE WHEN irembo_status = 1 THEN receipt_id END) AS paid,
             COUNT(DISTINCT CASE WHEN irembo_status = 0 AND irembo_invoice IS NOT NULL AND irembo_invoice <> '' THEN receipt_id END) AS pending,
             MAX(CASE WHEN irembo_status = 1 THEN receipt_date END) AS last_paid
      FROM receipts WHERE active > 0 AND receipt_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)")->fetch(PDO::FETCH_ASSOC);
  } catch (Throwable $e) { $hz_act = null; }
}

/* ===== recent log, secrets and phone numbers masked ===== */
$hz_log_lines = [];
$hz_log_file = __DIR__ . '/../storage/logs/irembo.log';
if (is_readable($hz_log_file)) {
  $size = (int) @filesize($hz_log_file);
  $fh = @fopen($hz_log_file, 'rb');
  if ($fh) {
    if ($size > 65536) fseek($fh, -65536, SEEK_END);
    $chunk = (string) stream_get_contents($fh);
    fclose($fh);
    $lines = array_values(array_filter(preg_split('/\r?\n/', $chunk), 'strlen'));
    foreach (array_slice($lines, -40) as $l) {
      $l = preg_replace('/\b(sk|pk)_(live|test)_[A-Za-z0-9]+/', '$1_$2_••••', $l);
      $l = preg_replace('/(secretKey|irembopay-signature)[:=]\s*\S+/i', '$1: ••••', $l);
      $l = preg_replace('/\b(?:250)?0?7[2389]\d{7}\b/', '07•••••••', $l);
      $hz_log_lines[] = mb_substr($l, 0, 400);
    }
  }
}

$hz_settings_page  = 'irembo';
$hz_settings_crumb = 'Irembo';
$hz_h = fn($s) => htmlspecialchars((string) $s);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Irembo &middot; Medisoft Settings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
  <style>
    .hz-ir-stack { display: grid; gap: 16px; max-width: 900px; }
    .hz-ir-checks { list-style: none; margin: 0; padding: 0; }
    .hz-ir-checks li { display: grid; grid-template-columns: 190px 70px 1fr; gap: 10px; align-items: baseline; padding: 8px 0; border-top: 1px solid var(--hz-border); font-size: 13px; }
    .hz-ir-checks li:first-child { border-top: 0; }
    .hz-ir-checks .k { font-weight: 600; color: var(--hz-text); }
    .hz-ir-checks .d { color: var(--hz-muted); word-break: break-all; }
    .hz-ir-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px 16px; }
    .hz-ir-grid .full { grid-column: 1 / -1; }
    .hz-ir-grid .form-control { border-radius: 8px; border-color: var(--hz-border); font-size: 13px; }
    .hz-ir-stats { display: flex; gap: 28px; flex-wrap: wrap; }
    .hz-ir-stats b { display: block; font-size: 22px; color: var(--hz-navy); }
    .hz-ir-stats span { font-size: 12px; color: var(--hz-muted); }
    .hz-ir-log { margin: 0; max-height: 280px; overflow: auto; background: #0f172a; color: #cbd5e1; border-radius: 8px; padding: 10px 12px; font: 11.5px/1.5 Consolas, monospace; white-space: pre-wrap; word-break: break-all; }
    @media (max-width: 700px) { .hz-ir-checks li { grid-template-columns: 1fr; gap: 2px; } .hz-ir-grid { grid-template-columns: 1fr; } }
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
            <h1 class="hz-rp-h1">Irembo</h1>
            <p class="hz-set-sub">Connection settings, status, recent activity and log of the Irembo e-payment for this facility.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <?php if ($hz_saved): ?>
          <div class="hz-set-banner is-ok" role="status"><i class="fas fa-check-circle"></i>
            <p><b>Saved.</b> Irembo payments use these settings now.<?= isset($_GET['secret']) ? ' The secret key was encrypted and stored.' : '' ?></p></div>
        <?php endif; ?>
        <?php foreach ($hz_errors as $hz_err): ?>
          <div class="hz-set-banner is-err" role="alert"><i class="fas fa-exclamation-circle"></i><p><?= $hz_h($hz_err) ?></p></div>
        <?php endforeach; ?>

        <div class="hz-ir-stack">

          <section class="hz-set-card" aria-labelledby="hzIrStatus">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-heartbeat"></i></span>
              <h3 class="hz-set-card-title" id="hzIrStatus">Status</h3>
              <?php if ($hz_bad): ?><span class="hz-badge hz-badge-danger"><?= $hz_bad ?> to fix</span>
              <?php elseif ($hz_warn): ?><span class="hz-badge hz-badge-warning"><?= $hz_warn ?> to check</span>
              <?php else: ?><span class="hz-badge hz-badge-success">Ready</span><?php endif; ?>
            </div>
            <ul class="hz-ir-checks">
              <?php foreach ($hz_checks as [$lbl, $st, $det]): ?>
                <li><span class="k"><?= $hz_h($lbl) ?></span>
                  <span><span class="hz-badge hz-badge-<?= $st === 'ok' ? 'success' : ($st === 'warn' ? 'warning' : 'danger') ?>"><?= $st === 'ok' ? 'OK' : ($st === 'warn' ? 'Check' : 'Fix') ?></span></span>
                  <span class="d"><?= $hz_h($det) ?></span></li>
              <?php endforeach; ?>
            </ul>
            <p class="hz-set-help">The table is created automatically when it is missing (migration
              <code>db/migrations/2026_11_01_local_irembo_settings.sql</code>, applied by the auto migration).</p>
          </section>

          <form class="hz-set-card hz-set-form" method="post" action="settings/irembo.php" id="hzIremboForm" autocomplete="off" style="max-width:none">
            <input type="hidden" name="csrf" value="<?= $hz_h($_SESSION['hz_settings_csrf']) ?>">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-sliders-h"></i></span>
              <h3 class="hz-set-card-title">Settings</h3>
            </div>
            <div class="hz-ir-grid">
              <div><label class="hz-set-field-label" for="irFosa">FOSA id</label>
                <input class="form-control" id="irFosa" name="fosa_id" maxlength="20" required value="<?= $hz_h($hz_form['fosa_id']) ?>"></div>
              <div><label class="hz-set-field-label" for="irPai">Payment account identifier</label>
                <input class="form-control" id="irPai" name="payment_account_identifier" maxlength="150" required value="<?= $hz_h($hz_form['pai']) ?>" placeholder="ZAZAHC_RWF"></div>
              <div><label class="hz-set-field-label" for="irItem">Item code</label>
                <input class="form-control" id="irItem" name="item_code" maxlength="150" required value="<?= $hz_h($hz_form['item_code']) ?>" placeholder="PC-xxxxxxxxxx"></div>
              <div><label class="hz-set-field-label" for="irCb">Callback URL (optional)</label>
                <input class="form-control" id="irCb" name="callback_url" maxlength="500" value="<?= $hz_h($hz_form['callback_url']) ?>" placeholder="https://… (empty = default)"></div>
              <div class="full"><label class="hz-set-field-label" for="irPk">Public key</label>
                <input class="form-control" id="irPk" name="public_key" maxlength="500" required spellcheck="false" value="<?= $hz_h($hz_form['public_key']) ?>" placeholder="pk_live_…"></div>
              <div class="full"><label class="hz-set-field-label" for="irSk">Secret key</label>
                <input class="form-control" id="irSk" name="secret_key" type="password" maxlength="500" spellcheck="false" autocomplete="new-password"
                       placeholder="<?= $hz_row && trim((string) $hz_row['secret_ciphertext']) !== '' ? '•••••••• saved (leave empty to keep it)' : 'sk_live_…' ?>">
                <p class="hz-set-help">Write-only: it is encrypted before it is stored and is never shown again.</p></div>
              <div class="full"><label class="hz-set-option" style="margin:0">
                <input type="checkbox" name="is_enabled" value="1" <?= $hz_form['is_enabled'] ? 'checked' : '' ?>>
                <span><b>Enabled</b><small>Information only. Irembo payments use these settings whether this is on or off.</small></span></label></div>
            </div>
            <div class="hz-set-card-foot"><button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save</button></div>
          </form>

          <section class="hz-set-card" aria-labelledby="hzIrAct">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-receipt"></i></span>
              <h3 class="hz-set-card-title" id="hzIrAct">Activity, last 30 days</h3>
            </div>
            <?php if ($hz_act): ?>
              <div class="hz-ir-stats">
                <div><b><?= (int) $hz_act['paid'] ?></b><span>Paid by Irembo</span></div>
                <div><b><?= (int) $hz_act['pending'] ?></b><span>Invoice created, not paid</span></div>
                <div><b><?= $hz_act['last_paid'] ? $hz_h($hz_act['last_paid']) : '—' ?></b><span>Last Irembo payment</span></div>
              </div>
            <?php else: ?>
              <p class="hz-set-card-desc">The receipts could not be read.</p>
            <?php endif; ?>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-sm" href="journalx.php#irembo"><i class="fas fa-external-link-alt"></i> Open the cashier's Irembo report</a>
            </div>
          </section>

          <section class="hz-set-card" aria-labelledby="hzIrLog">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-stream"></i></span>
              <h3 class="hz-set-card-title" id="hzIrLog">Recent log</h3>
            </div>
            <?php if ($hz_log_lines): ?>
              <pre class="hz-ir-log"><?= $hz_h(implode("\n", $hz_log_lines)) ?></pre>
              <p class="hz-set-help">Last <?= count($hz_log_lines) ?> lines of <code>storage/logs/irembo.log</code>. Keys and phone numbers are masked.</p>
            <?php else: ?>
              <p class="hz-set-card-desc">Nothing logged yet.</p>
            <?php endif; ?>
          </section>

        </div>
      </main>
    </div>
  </div>
</body>
</html>
