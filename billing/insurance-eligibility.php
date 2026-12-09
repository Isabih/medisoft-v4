<?php
require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select

/**
 * billing/insurance-eligibility.php
 *
 * Presentation-only relocation of the "Insurance Eligibility" content that
 * used to be a tab-pane inside reception/index.php's Billing section
 * (RSSB/RAMA/CBHI/MMI eligibility checks via renderInsuranceTab()). Same
 * session/auth guard, same data reads, same insurance_component.php /
 * insurance_modals_component.php functions, same window.API contract - only
 * now a real page under the Billing module's own shell/sidebar instead of a
 * tab inside Reception. Nothing about the eligibility check logic itself
 * changed.
 */

error_reporting(1 | 0);

if (session_status() !== PHP_SESSION_ACTIVE) {
  session_start();
}
require_once __DIR__ . '/../cbhi/cbhi_role_guard.php';
cbhi_restrict_medisoft_access();

include __DIR__ . '/../link_base_url.php';
include __DIR__ . '/../link.php';

if (empty($_SESSION['name'])) {
  header("Location: ../login.php");
  exit;
}

$idletime = 900;
if (isset($_SESSION['timeout'])) {
  $session_life = time() - $_SESSION['timeout'];
  if ($session_life > $idletime) {
    header("Location: ../logout.php");
    exit;
  }
}
$_SESSION['timeout'] = time();

$sections = $link->query("SELECT fosaid FROM address");
$section  = $sections ? ($sections->fetch_assoc() ?: []) : [];

include __DIR__ . '/../app/views/components/insurance_component.php';
include __DIR__ . '/../app/views/components/insurance_modals_component.php';

$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__ . '/..');
if ($doc && $dir && strpos($dir, $doc) === 0) {
  $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
  $PHP_BASE = rtrim($rel, '/') . '/';
  if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
  $dirFromScript = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
  $PHP_BASE = ($dirFromScript === '' || $dirFromScript === '.') ? '/' : $dirFromScript . '/';
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$ORIGIN = $scheme . '://' . $host;
$hz_billing_page = 'insurance-eligibility';
$hz_b_root = '';      // this page's <base> is the app root - sections/sidebar.php
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars($ORIGIN . $PHP_BASE) ?>">
  <title>Insurance Eligibility &middot; Medisoft Billing</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="<?= ms_vendor('jquery') ?>"></script>
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="billing/css/billing.css?v=29">

  <script>
    (function () {
      const ORIGIN = <?= json_encode($ORIGIN) ?>;
      const BASE = <?= json_encode($PHP_BASE) ?>;
      const ROOT = ORIGIN + (BASE.startsWith('/') ? BASE : ('/' + BASE));
      window.API = {
        insuranceEligibility: ROOT + 'app/api/insurance_eligibility.php',
        ROOT
      };
      window.base_url = BASE;
    })();
  </script>

  <!-- Modal centering fix (unchanged from reception/index.php / homex.php) -->
  <style id="force-modal-center-homex">
    #insuranceEligibilityModal,
    #mmiOtpModal {
      position: fixed !important;
      inset: 0 !important;
      width: 100% !important;
      height: 100% !important;
      padding: 1rem !important;
      overflow-y: auto !important;
      z-index: 20000 !important;
    }

    #insuranceEligibilityModal.modal.show,
    #mmiOtpModal.modal.show {
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    #insuranceEligibilityModal .modal-dialog,
    #mmiOtpModal .modal-dialog {
      margin: 0 !important;
      width: min(95vw, 900px) !important;
      max-width: 900px !important;
    }

    #mmiOtpModal .modal-dialog {
      width: min(95vw, 520px) !important;
      max-width: 520px !important;
    }

    #insuranceEligibilityModal .modal-content,
    #mmiOtpModal .modal-content {
      max-height: 90vh !important;
    }

    #insuranceEligibilityModal .modal-body {
      max-height: 70vh !important;
      overflow: auto !important;
    }

    .modal-backdrop {
      position: fixed !important;
      inset: 0 !important;
      z-index: 19999 !important;
    }

    @media (max-width: 576px) {
      #insuranceEligibilityModal,
      #mmiOtpModal {
        padding: 0.75rem !important;
      }
    }
  </style>
</head>
<body class="hz-body">
  <div class="hz-app">
    <?php include __DIR__ . '/sections/sidebar.php'; ?>

    <div class="hz-main">
      <?php include __DIR__ . '/sections/topbar.php'; ?>

      <div class="hz-content">
        <!-- page header: the same .hz-wl-head as Rapid Entry (§3.5) -->
        <div class="hz-wl-head">
          <div>
            <h1 class="hz-wl-h1">Insurance Eligibility</h1>
            <div class="hz-wl-sub">Billing &middot; check a patient's RSSB / RAMA / CBHI or MMI coverage</div>
          </div>
        </div>
        <div class="hz-billing-panel hz-bl-elig">
          <?php
          if (function_exists('renderInsuranceTab')) {
            renderInsuranceTab($section);
          } else {
            echo '<div class="hz-billing-error">Insurance component not loaded.</div>';
          }
          ?>
        </div>
      </div>
    </div>
  </div>

  <?php
  if (function_exists('renderInsuranceOverlaysAndScripts')) {
    renderInsuranceOverlaysAndScripts();
  }
  ?>

  <script>
    window.addEventListener("load", function () {
      ["insuranceEligibilityModal", "mmiOtpModal"].forEach(function (id) {
        const el = document.getElementById(id);
        if (!el) return;
        if (el.parentElement !== document.body) {
          document.body.appendChild(el);
        }
      });
    });
  </script>

  <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
  <script src="reception/js/reception-nav.js"></script> <!-- sidebar drawer below 992px, shared with Reception -->
</body>
</html>
