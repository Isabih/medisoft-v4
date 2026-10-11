<?php
/**
 * settings/insurance-coverage.php - Insurance Billing configuration.
 *
 * Stores the health center's insurance billing method for MUSA patients.
 * It does NOT calculate anything: Billing reads these values and does the
 * money calculations, as it always has - the Billing summary
 * (app/api/make_tot_invoice.php) and the receipt / PAYER amount
 * (app/api/make_receipt.php), both through app/logics/musa_insurance_billing.php.
 *
 * Storage is the existing health-center record, address (address_id = 1,
 * the row Billing reads):
 *   address.percentage              existing method flag, read across the app
 *                                   as "== 1": 1 = Percentage, 0 = Ticket
 *                                   Moderateur.
 *   address.musa_patient_percentage % of an insured MUSA order the patient
 *                                   pays in Percentage mode (was hardcoded 10).
 *                                   Added by db/migrations/
 *                                   2026_10_07_address_musa_patient_percentage.sql.
 *                                   Kept when switching to TM, so switching back
 *                                   restores it.
 *
 * Ticket Moderateur rules are fixed by the MUSA category (insurance_patients
 * rows 1-3, which patients.insurance_id points at) and are only displayed
 * here: category 1 pays no TM, categories 2 and 3 pay TM-MUSA.
 *
 * Admin-only for GET and POST: sections/session.php runs before anything
 * else, so a crafted POST from a non-admin is redirected before it is read.
 * POSTs also need the session CSRF token (same $_SESSION['csrf_token']
 * convention as app/api/delete_patient_permanent.php).
 */
require __DIR__ . '/sections/session.php';
require_once __DIR__ . '/../link2.php';

$hz_settings_page  = 'insurance-coverage';
$hz_settings_crumb = 'Insurance Billing';

if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pdo = (new Database())->connect();

$hz_load = function () use ($pdo) {
  return $pdo->query("SELECT * FROM address WHERE address_id = 1")->fetch() ?: null;
};
$hz_address  = $hz_load();
$hz_has_col  = $hz_address !== null && array_key_exists('musa_patient_percentage', $hz_address);

$hz_errors   = [];
$hz_method   = ($hz_address && (int) $hz_address['percentage'] === 1) ? 'percentage' : 'tm';
$hz_percent  = $hz_has_col ? (string) (int) $hz_address['musa_patient_percentage'] : '10';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $hz_token = (string) ($_POST['csrf_token'] ?? '');
  if (!hash_equals($_SESSION['csrf_token'], $hz_token)) {
    $hz_errors[] = 'Your session expired. Reload the page and try again.';
  }
  if ($hz_address === null) {
    $hz_errors[] = 'The health center record (address) was not found.';
  }

  $hz_method = (string) ($_POST['billing_method'] ?? '');
  if (!in_array($hz_method, ['percentage', 'tm'], true)) {
    $hz_errors[] = 'Choose an insurance billing method.';
    $hz_method = 'percentage';
  }

  /* The percentage is only read and validated in Percentage mode; in TM mode
     the stored value is left untouched. Whole numbers only, like every other
     percentage in Medisoft (address.percentage, insurance_patients.percentage). */
  if ($hz_method === 'percentage') {
    $hz_percent = trim((string) ($_POST['musa_patient_percentage'] ?? ''));
    if (!$hz_has_col) {
      $hz_errors[] = 'The percentage cannot be saved until the database migration has been run (see below).';
    } elseif (!preg_match('/^\d{1,3}$/', $hz_percent) || (int) $hz_percent > 100) {
      $hz_errors[] = 'Enter the patient percentage as a whole number from 0 to 100.';
    }
  }

  if (!$hz_errors) {
    if ($hz_method === 'percentage') {
      $stmt = $pdo->prepare("UPDATE address SET percentage = 1, musa_patient_percentage = :p WHERE address_id = 1");
      $stmt->execute([':p' => (int) $hz_percent]);
    } else {
      $pdo->exec("UPDATE address SET percentage = 0 WHERE address_id = 1");
    }
    /* authentificating.php caches address.percentage in the session at login;
       keep this admin's own copy in step. */
    $_SESSION['percentage'] = $hz_method === 'percentage' ? 1 : 0;

    header('Location: insurance-coverage.php?saved=1');
    exit;
  }
  http_response_code(422);
}

$hz_saved = ($_GET['saved'] ?? '') === '1' && !$hz_errors;
$hz_tm_rules = [
  ['cat' => 1, 'label' => 'No TM',      'badge' => 'hz-badge-success'],
  ['cat' => 2, 'label' => 'TM applies', 'badge' => 'hz-badge-warning'],
  ['cat' => 3, 'label' => 'TM applies', 'badge' => 'hz-badge-warning'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include __DIR__ . '/sections/head.php'; ?>
</head>
<body class="hz-body">
  <div class="hz-app">
    <?php include __DIR__ . '/sections/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/sections/topbar.php'; ?>

      <div class="hz-content">
        <div class="hz-rp-head">
          <h1 class="hz-rp-h1">Insurance Billing</h1>
          <div class="hz-rp-head-a">
            <a href="index.php" class="hz-btn hz-btn-sm"><i class="fas fa-arrow-left"></i> Settings</a>
          </div>
        </div>
        <p class="hz-st-sub">How MUSA patients are billed for orders marked as insured. Other insurers keep their own rules.</p>

        <div class="hz-st-form">
          <?php if ($hz_saved): ?>
            <div class="hz-acct-msg is-ok" role="status"><i class="fas fa-check-circle"></i> Insurance billing saved.</div>
          <?php elseif ($hz_errors): ?>
            <div class="hz-acct-msg is-err" role="alert">
              <i class="fas fa-exclamation-circle"></i> Nothing was saved.
              <?php foreach ($hz_errors as $hz_e): ?><div><?= htmlspecialchars($hz_e) ?></div><?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($hz_address === null): ?>
            <div class="hz-acct-card">
              <div class="hz-rp-state is-err">
                <i class="fas fa-exclamation-triangle"></i>
                <b>Health center record not found</b>
                <span>Billing reads its settings from the address table (address_id = 1), which has no row.</span>
              </div>
            </div>
          <?php else: ?>
            <?php if (!$hz_has_col): ?>
              <div class="hz-st-notice is-warn">
                <i class="fas fa-database"></i>Run <code>db/migrations/2026_10_07_address_musa_patient_percentage.sql</code> on this database to store a percentage. Until then Billing keeps using 10%.
              </div>
            <?php endif; ?>

            <form method="post" action="insurance-coverage.php" class="hz-acct-card" id="hzInsuranceBillingForm" novalidate>
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">

              <h2>Insurance Billing Method</h2>
              <p class="hz-acct-sub">The health center uses one method for all insured MUSA orders: medical acts, products, consumables and every other order type.</p>

              <fieldset class="hz-st-options">
                <legend class="visually-hidden">Insurance Billing Method</legend>

                <label class="hz-st-option">
                  <input type="radio" class="form-check-input" name="billing_method" value="percentage" <?= $hz_method === 'percentage' ? 'checked' : '' ?>>
                  <span class="hz-st-option-body">
                    <span class="hz-st-option-title">Percentage</span>
                    <span class="hz-st-option-text">The patient pays a set percentage of each insured order. MUSA pays the rest.</span>
                  </span>
                </label>

                <div class="hz-st-option-detail hz-acct-f" data-method="percentage">
                  <label for="hzMusaPercent">Patient pays</label>
                  <div class="input-group hz-st-percent">
                    <input type="number" class="form-control" id="hzMusaPercent" name="musa_patient_percentage"
                           value="<?= htmlspecialchars($hz_percent) ?>" min="0" max="100" step="1" inputmode="numeric"
                           aria-describedby="hzMusaPercentHelp" <?= $hz_has_col ? '' : 'disabled' ?>>
                    <span class="input-group-text">%</span>
                  </div>
                  <div class="hz-st-help" id="hzMusaPercentHelp">Whole number from 0 to 100. MUSA pays the remaining <span id="hzMusaInsurerShare"><?= is_numeric($hz_percent) ? max(0, 100 - (int) $hz_percent) : '' ?></span>%.</div>
                  <div class="hz-st-field-err" id="hzMusaPercentErr" hidden>Enter a whole number from 0 to 100.</div>
                </div>

                <label class="hz-st-option">
                  <input type="radio" class="form-check-input" name="billing_method" value="tm" <?= $hz_method === 'tm' ? 'checked' : '' ?>>
                  <span class="hz-st-option-body">
                    <span class="hz-st-option-title">Ticket Modérateur</span>
                    <span class="hz-st-option-text">The patient pays the TM-MUSA ticket, depending on their MUSA category.</span>
                  </span>
                </label>

                <div class="hz-st-option-detail" data-method="tm">
                  <table class="hz-st-rules">
                    <thead><tr><th>MUSA category</th><th>Ticket Modérateur</th></tr></thead>
                    <tbody>
                      <?php foreach ($hz_tm_rules as $hz_r): ?>
                        <tr><td>Category <?= $hz_r['cat'] ?></td><td><span class="hz-badge <?= $hz_r['badge'] ?>"><?= $hz_r['label'] ?></span></td></tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                  <div class="hz-st-help">These rules are predefined and cannot be changed here.</div>
                </div>
              </fieldset>

              <div class="hz-st-form-foot">
                <span class="hz-st-help">Billing calculates summaries when a visit is opened, so the change applies to any visit opened from now on. Some older pages read the method at sign-in, so other users see it there after signing in again.</span>
                <button type="submit" class="hz-btn hz-btn-primary"><i class="fas fa-save"></i> Save</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <script src="js/insurance-billing.js"></script>
</body>
</html>
