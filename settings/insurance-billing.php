<?php
/**
 * settings/insurance-billing.php — Admin-only. Settings > Insurance Billing.
 *
 * Chooses how the health center bills the insured part of MUSA orders, for
 * patients whose patients.insurance_id is 1, 2 or 3 (insurance_patients:
 * MUSA categories 1-3) and only for orders with orders.insured = 1:
 *
 *   Percentage         one insurance percentage; the patient pays the rest.
 *   Ticket Moderateur  predefined: insurance 1 pays no TM, insurance 2 and 3 pay
 *                      TM through the existing TM-MUSA ticket on Billing Details.
 *
 * This page only STORES the choice. All amounts are still calculated by
 * Billing (app/api/make_tot_invoice.php + app/views/js/manage_orders_details.js),
 * which read the same row. Storage reuses the existing address row Billing
 * already reads (address_id = 1):
 *   address.percentage               1 = Percentage, 0 = Ticket Moderateur
 *                                    (the flag Billing already used)
 *   address.musa_patient_percentage  the PATIENT's share in Percentage mode;
 *                                    this page shows/accepts the insurance's
 *                                    share (100 - patient's share). Kept as-is
 *                                    when switching to TM, so switching back
 *                                    restores it.
 *
 * Access: medisoft_require_admin() runs before anything else, so it covers
 * both viewing (GET) and saving (POST); a POST also needs this session's CSRF
 * token. Values are validated here, server-side, whatever the browser sent.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

require_once __DIR__ . '/../link2.php';

const HZ_IB_PERCENTAGE = 'percentage';
const HZ_IB_TM         = 'ticket_moderateur';

if (empty($_SESSION['hz_settings_csrf'])) {
  $_SESSION['hz_settings_csrf'] = bin2hex(random_bytes(16));
}

$hz_errors  = [];
$hz_address = null;
$hz_has_rate_column = false;

try {
  $hz_pdo = (new Database())->connect();
  $hz_stmt = $hz_pdo->query("SELECT * FROM address WHERE address_id = 1");
  $hz_address = $hz_stmt ? $hz_stmt->fetch(PDO::FETCH_ASSOC) : null;
  $hz_has_rate_column = is_array($hz_address) && array_key_exists('musa_patient_percentage', $hz_address);
} catch (Throwable $e) {
  $hz_pdo = null;
  $hz_errors[] = 'The configuration could not be read from the database.';
}
if ($hz_pdo && !$hz_address) {
  $hz_errors[] = 'The facility address record (address_id = 1) that Billing reads was not found.';
}

/* current stored state */
$hz_mode = ($hz_address && (int) $hz_address['percentage'] === 1) ? HZ_IB_PERCENTAGE : HZ_IB_TM;
$hz_insurance_pct = $hz_has_rate_column
  ? 100 - max(0, min(100, (int) $hz_address['musa_patient_percentage']))
  : 90; // Billing's own fallback when the column is missing (patient share 10)
$hz_pct_input = (string) $hz_insurance_pct;

/* ===== save ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $hz_token  = (string) ($_POST['csrf'] ?? '');
  $hz_method = (string) ($_POST['insurance_billing_method'] ?? '');
  $hz_raw    = trim((string) ($_POST['insurance_percentage'] ?? ''));

  if (!hash_equals($_SESSION['hz_settings_csrf'], $hz_token)) {
    $hz_errors[] = 'Your session expired or the form was submitted from elsewhere. Please try again.';
  } elseif (!in_array($hz_method, [HZ_IB_PERCENTAGE, HZ_IB_TM], true)) {
    $hz_errors[] = 'Choose an insurance billing method.';
  } elseif ($hz_method === HZ_IB_PERCENTAGE && !preg_match('/^\d{1,3}$/', $hz_raw)) {
    /* whole numbers only: every percentage Medisoft stores (address.percentage,
       insurance_patients.percentage) is an INT */
    $hz_errors[] = 'Enter the insurance percentage as a whole number from 0 to 100.';
  } elseif ($hz_method === HZ_IB_PERCENTAGE && (int) $hz_raw > 100) {
    $hz_errors[] = 'The insurance percentage cannot be more than 100.';
  } elseif ($hz_method === HZ_IB_PERCENTAGE && !$hz_has_rate_column) {
    $hz_errors[] = 'This database is missing address.musa_patient_percentage. Run settings/migrations/2026_10_10_address_musa_patient_percentage.sql, then save again.';
  } elseif (!$hz_pdo || !$hz_address) {
    // read error already reported above
  } else {
    try {
      if ($hz_method === HZ_IB_PERCENTAGE) {
        $hz_upd = $hz_pdo->prepare("UPDATE address SET percentage = 1, musa_patient_percentage = :patient_share WHERE address_id = 1");
        $hz_upd->execute(['patient_share' => 100 - (int) $hz_raw]);
      } else {
        /* the stored percentage is deliberately left untouched */
        $hz_pdo->exec("UPDATE address SET percentage = 0 WHERE address_id = 1");
      }
      header('Location: ' . app_href('settings/insurance-billing.php') . '?saved=1');
      exit;
    } catch (Throwable $e) {
      $hz_errors[] = 'The configuration could not be saved.';
    }
  }

  /* re-show what was submitted */
  if (in_array($hz_method, [HZ_IB_PERCENTAGE, HZ_IB_TM], true)) {
    $hz_mode = $hz_method;
  }
  if ($hz_raw !== '') {
    $hz_pct_input = $hz_raw;
  }
}

$hz_saved = empty($hz_errors) && isset($_GET['saved']);

/* labels for the three predefined insurance IDs, read from the existing tables */
$hz_tm_labels = [];
if ($hz_pdo) {
  try {
    $hz_lbl = $hz_pdo->query("SELECT ip.id, ip.categorie, i.insurance
                                FROM insurance_patients ip LEFT JOIN insurances i ON i.id = ip.insu_id
                               WHERE ip.id IN (1, 2, 3)");
    foreach ($hz_lbl->fetchAll(PDO::FETCH_ASSOC) as $hz_row) {
      $hz_tm_labels[(int) $hz_row['id']] = trim($hz_row['insurance'] . ' · Category ' . $hz_row['categorie']);
    }
  } catch (Throwable $e) {
    $hz_tm_labels = [];
  }
}
$hz_tm_rules = [1 => false, 2 => true, 3 => true]; // insurance_id => patient pays TM (fixed rule)

$hz_settings_page  = 'insurance-billing';
$hz_settings_crumb = 'Insurance Billing';
$hz_is_pct = $hz_mode === HZ_IB_PERCENTAGE;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Insurance Billing &middot; Medisoft Settings</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="settings/css/settings.css?v=<?= @filemtime(__DIR__ . '/css/settings.css') ?: '1' ?>">
</head>
<body class="hz-body hz-set-page">
  <div class="hz-app">
    <?php include __DIR__ . '/layout/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/layout/topbar.php'; ?>

      <main class="hz-content">
        <div class="hz-rp-head">
          <div class="hz-set-head-text">
            <h1 class="hz-rp-h1">Insurance Billing</h1>
            <p class="hz-set-sub">How the insured part of the bill is handled for patients with insurance 1, 2 or 3.</p>
          </div>
          <div class="hz-rp-head-a">
            <a class="hz-btn hz-btn-sm" href="settings/"><i class="fas fa-arrow-left"></i> Back to Settings</a>
          </div>
        </div>

        <?php if ($hz_saved): ?>
          <div class="hz-set-banner is-ok" role="status">
            <i class="fas fa-check-circle"></i>
            <p><b>Saved.</b> Billing now uses <?= $hz_is_pct ? 'Percentage (' . (int) $hz_insurance_pct . '% paid by the insurance)' : 'Ticket Modérateur' ?>.</p>
          </div>
        <?php endif; ?>
        <?php foreach ($hz_errors as $hz_err): ?>
          <div class="hz-set-banner is-err" role="alert">
            <i class="fas fa-exclamation-circle"></i>
            <p><?= htmlspecialchars($hz_err) ?></p>
          </div>
        <?php endforeach; ?>

        <form class="hz-set-card hz-set-form" method="post" action="settings/insurance-billing.php" id="hzInsuranceBillingForm" novalidate>
          <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['hz_settings_csrf']) ?>">

          <fieldset class="hz-set-fieldset">
            <legend class="hz-set-card-title">Insurance billing method</legend>
            <p class="hz-set-card-desc">Applies only to orders marked as insured (<code>orders.insured = 1</code>) of patients
              with insurance 1, 2 or 3. Uninsured orders and other insurances are not affected.</p>

            <div class="hz-set-options">
              <label class="hz-set-option">
                <input type="radio" name="insurance_billing_method" value="<?= HZ_IB_PERCENTAGE ?>" <?= $hz_is_pct ? 'checked' : '' ?>>
                <span>
                  <b>Percentage</b>
                  <small>The insurance pays one configured percentage of each insured order. The patient pays the rest.</small>
                </span>
              </label>
              <label class="hz-set-option">
                <input type="radio" name="insurance_billing_method" value="<?= HZ_IB_TM ?>" <?= $hz_is_pct ? '' : 'checked' ?>>
                <span>
                  <b>Ticket Modérateur</b>
                  <small>Predefined per insurance. No percentage is used.</small>
                </span>
              </label>
            </div>
          </fieldset>

          <div class="hz-set-panel" id="hzIbPercentage" data-ib-panel="<?= HZ_IB_PERCENTAGE ?>" <?= $hz_is_pct ? '' : 'hidden' ?>>
            <label class="hz-set-field-label" for="hzIbPercent">Insurance percentage</label>
            <div class="hz-set-pct">
              <input class="form-control" type="number" id="hzIbPercent" name="insurance_percentage"
                     min="0" max="100" step="1" inputmode="numeric" required
                     value="<?= htmlspecialchars($hz_pct_input) ?>" aria-describedby="hzIbPercentHelp hzIbPercentErr">
              <span class="hz-set-pct-suffix">%</span>
            </div>
            <p class="hz-set-help" id="hzIbPercentHelp">Whole number from 0 to 100, paid by the insurance. The patient pays
              <b id="hzIbPatientShare"><?= is_numeric($hz_pct_input) ? max(0, 100 - (int) $hz_pct_input) : '—' ?></b>%.</p>
            <p class="hz-set-field-err" id="hzIbPercentErr" hidden>Enter a whole number from 0 to 100.</p>
          </div>

          <div class="hz-set-panel" id="hzIbTm" data-ib-panel="<?= HZ_IB_TM ?>" <?= $hz_is_pct ? 'hidden' : '' ?>>
            <div class="hz-set-field-label">Ticket Modérateur rules</div>
            <ul class="hz-set-rules">
              <?php foreach ($hz_tm_rules as $hz_id => $hz_pays): ?>
                <li>
                  <span class="hz-set-rule-name">Insurance <?= $hz_id ?>
                    <?php if (!empty($hz_tm_labels[$hz_id])): ?><small><?= htmlspecialchars($hz_tm_labels[$hz_id]) ?></small><?php endif; ?>
                  </span>
                  <?php if ($hz_pays): ?>
                    <span class="hz-badge hz-badge-warning">TM applies</span>
                  <?php else: ?>
                    <span class="hz-badge hz-badge-success">No TM</span>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
            <p class="hz-set-help">These rules are predefined and cannot be changed here. TM is charged with the existing
              TM-MUSA ticket on Billing Details. The stored insurance percentage is kept for when you switch back.</p>
          </div>

          <div class="hz-set-notice">
            <i class="fas fa-info-circle"></i>
            <p>Billing calculates amounts when a bill is opened, so the saved method also applies when an earlier visit's
              bill is opened or reprinted.</p>
          </div>

          <div class="hz-set-card-foot">
            <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save</button>
          </div>
        </form>
      </main>
    </div>
  </div>
  <script src="settings/js/insurance-billing.js?v=<?= @filemtime(__DIR__ . '/js/insurance-billing.js') ?: '1' ?>"></script>
</body>
</html>
