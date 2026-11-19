<?php
/**
 * settings/index.php — Admin-only System Settings, entry point.
 *
 * The overview of every system configuration area. Each area is one card
 * (title, short description, Open) linking to its own page in this folder,
 * sharing layout/sidebar.php + layout/topbar.php the way billing/'s pages
 * share billing/sections/.
 *
 * Access: medisoft_require_admin() (settings/admin_guard.php) runs before
 * any output - not logged in -> login.php, idle -> logout.php, not an admin
 * -> no.php. Reception only prints the Settings menu link for admins, but
 * that is cosmetic; this check is what actually protects the URL.
 *
 * Read-only: the Insurance Billing card shows the method currently stored
 * (see insurance-billing.php); nothing is written here.
 */
require_once __DIR__ . '/admin_guard.php';
medisoft_require_admin();

$hz_ib_badge = null;
try {
  require_once __DIR__ . '/../link2.php';
  $hz_ib_row = (new Database())->connect()->query("SELECT * FROM address WHERE address_id = 1")->fetch(PDO::FETCH_ASSOC);
  if ($hz_ib_row) {
    $hz_ib_badge = (int) $hz_ib_row['percentage'] === 1
      ? 'Percentage · ' . (100 - max(0, min(100, (int) ($hz_ib_row['musa_patient_percentage'] ?? 10)))) . '%'
      : 'Ticket Modérateur';
  }
} catch (Throwable $e) {
  $hz_ib_badge = null; // card still links to the page, which reports the problem
}

$hz_settings_page  = 'overview';
$hz_settings_crumb = 'Overview';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <!-- every relative href/src below resolves against the Medisoft root,
       whatever folder the app is installed in (config/app_paths.php) -->
  <base href="<?= htmlspecialchars(app_href()) ?>">
  <title>Settings &middot; Medisoft</title>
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
            <h1 class="hz-rp-h1">Settings</h1>
            <p class="hz-set-sub">System-wide configuration. Visible to administrators only.</p>
          </div>
        </div>

        <h2 class="hz-set-label">System Configuration</h2>

        <div class="hz-set-grid">
          <section class="hz-set-card" aria-labelledby="hzSetInsuranceTitle">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-shield-alt"></i></span>
              <h3 class="hz-set-card-title" id="hzSetInsuranceTitle">Insurance Billing</h3>
              <?php if ($hz_ib_badge !== null): ?>
                <span class="hz-badge hz-badge-info"><?= htmlspecialchars($hz_ib_badge) ?></span>
              <?php endif; ?>
            </div>
            <p class="hz-set-card-desc">Choose how the insured part of the bill is handled: one insurance percentage, or Ticket Modérateur.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/insurance-billing.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetIremboTitle">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-credit-card"></i></span>
              <h3 class="hz-set-card-title" id="hzSetIremboTitle">Irembo</h3>
            </div>
            <p class="hz-set-card-desc">Everything about the Irembo e-payment: keys and account settings (stored encrypted), status checks, recent activity and the log.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/irembo.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetIremboPayTitle">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-credit-card"></i></span>
              <h3 class="hz-set-card-title" id="hzSetIremboPayTitle">IremboPay</h3>
            </div>
            <p class="hz-set-card-desc">Automatic central IremboPay and local backup payment configuration, with the active payment mode.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/irembo-payment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-st-card">
            <div class="hz-st-card-head">
              <span class="hz-st-card-icon">
                <i class="fas fa-credit-card"></i>
              </span>
              <h3 class="hz-st-card-title">IremboPay</h3>
            </div>
            <p class="hz-st-card-text">
              Manage automatic and local backup payment configuration.
            </p>
            <div class="hz-st-card-foot">
              <span class="hz-badge hz-badge-info">Payment Settings</span>
              <a href="irembo-payment.php"
                 class="hz-btn hz-btn-primary hz-btn-sm">Open</a>
            </div>
          </section>
        </div>

        <h2 class="hz-set-label">Deployments</h2>

        <div class="hz-set-grid">
          <section class="hz-set-card" aria-labelledby="hzSetDep_pf">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-notes-medical"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_pf">Family Planning (PF)</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the Family Planning module: files, database tables, migrations and billing rules.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/dashboard.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_ncd">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-heartbeat"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_ncd">NCDs (HEARTS360)</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the NCD module: files, ncd_ tables and views, migrations and the nightly job.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/ncd_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_et">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-exchange-alt"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_et">E-transfer (RHIE)</h3>
            </div>
            <p class="hz-set-card-desc">Check the e-transfer tables, HIE upload service, transfer IDs and staff licences.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/etransfer_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_hiv">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-ribbon"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_hiv">HIV Care (ARV)</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the HIV Care module: files, hiv_ tables and views, migrations and OpenMRS imports.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/hiv_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_prep">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-pills"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_prep">PrEP Management</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the PrEP module: files, prep_settings / lab_visit_status / prep_clients / prep_records tables, and the PrEP service (21).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/prep_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_hts">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-vial"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_hts">HIV Testing Services</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the HTS module: files, hts_settings / lab_visit_status / hts_clients / hts_records tables, and the HTS service (22).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/hts_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_pep">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-shield-alt"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_pep">PEP Management</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the PEP module: files, pep_settings / lab_visit_status / pep_clients / pep_records tables, and the Post-Exposure Prophylaxis service (23).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/pep_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_disco">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-venus-mars"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_disco">Discordant Couples</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the Discordant Couples module: files, disco_settings / lab_visit_status / disco_clients / disco_records tables, and the Discordant Couples service (24).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/disco_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_kpop">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-users"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_kpop">Key Population (KPOP)</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the KPOP module: files, kpop_settings / lab_visit_status / kpop_clients / kpop_records tables, and the Key Population service (25).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/kpop_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_vmmc">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-cut"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_vmmc">VMMC</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the Voluntary Medical Male Circumcision module: files, vmmc_settings / lab_visit_status / vmmc_clients / vmmc_records tables, and the VMMC service (26).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/vmmc_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetGuides">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-book"></i></span>
              <h3 class="hz-set-card-title" id="hzSetGuides">Deployment Guides</h3>
            </div>
            <p class="hz-set-card-desc">Master deployment reference for the prevention modules (PrEP, HTS, PEP, Discordant Couples, KPOP): all files to deploy, files to change in Medisoft with locations, database objects and go-live steps.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/deployment-guides.html">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_nut">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-apple-alt"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_nut">Nutrition</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the Nutrition module: files, nut_ tables and migrations, the Nutrition service (18) and the nutrition products.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/nutrition_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
          <section class="hz-set-card" aria-labelledby="hzSetDep_asrh">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-users"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_asrh">ASRH</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date the ASRH registers: files, asrh_ tables and migrations (IEC group sessions, individual counselling) and the ASRH service (19).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/asrh_deployment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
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
          <section class="hz-set-card" aria-labelledby="hzSetDep_cancer">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-ribbon"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_cancer">Cancer Screening</h3>
            </div>
            <p class="hz-set-card-desc">Check and keep up to date Breast &amp; Cervical Cancer Screening: files, cancer_ tables, service 21, consult acts and the selftest.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/cancer_deployment.php">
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
          <section class="hz-set-card" aria-labelledby="hzSetDep_mat">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-baby"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_mat">Maternity Follow-up</h3>
            </div>
            <p class="hz-set-card-desc">Check Maternity Follow-up (expected deliveries and postnatal checks due): files, wiring, the ANC and ward tables it reads, and the register answer. Read only, nothing to create.</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/maternity_deployment.php">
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
          <section class="hz-set-card" aria-labelledby="hzSetDep_ai">
            <div class="hz-set-card-head">
              <span class="hz-set-icon"><i class="fas fa-key"></i></span>
              <h3 class="hz-set-card-title" id="hzSetDep_ai">Auto Increment / Primary Keys</h3>
            </div>
            <p class="hz-set-card-desc">Preview tables missing a primary key, then restore <code>AUTO_INCREMENT</code> + <code>PRIMARY KEY</code> on the first integer column with one click (uses the facility DB from link2.php).</p>
            <div class="hz-set-card-foot">
              <a class="hz-btn hz-btn-primary hz-btn-sm" href="settings/auto_increment.php">
                <i class="fas fa-arrow-right"></i> Open
              </a>
            </div>
          </section>
        </div>
      </main>
    </div>
  </div>
</body>
</html>
