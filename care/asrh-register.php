<?php
require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select
/**
 * care/asrh-register.php — register a NEW patient from inside the ASRH page (PLANS/10-asrh, 29 Oct 2026).
 * Copy of care/nut-register.php (Nutrition, 20 Oct 2026) with ASRH in place of Nutrition:
 *
 * It is reception's own "Add New Patient" form (app/views/forms/registration.php + app/views/js/registration.js
 * + app/views/js/locations.js), rendered unchanged with the same head reception/index.php gives it, so the insurance
 * rules, the NIDA / RSSB / MMI / CBHI lookups, the duplicate-patient cards and app/controllers/PatientController.php
 * stay the single way a patient is created. Opened in an <iframe> by js/asrh-app.js.
 *
 * ASRH only adds two things, both in the small script below:
 *   - the Service field is preset to ASRH (id read by name from `services`), so the new patient is also queued to
 *     ASRH today, exactly as reception would do it;
 *   - when reception's own save answers success (PatientController.php for a new patient, add_service.php for an
 *     existing one picked from the cards), the patient id is posted to the parent page ('asrh-registered'), which
 *     closes the frame and fills the counselling form instead of going to reception's billing page.
 * Writes: none itself — reception's endpoints do. Access: logged in + an ASRH write role.
 */
error_reporting(1 | 0);
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: ../login.php');
    exit;
}
$_SESSION['timeout'] = time();
require_once __DIR__ . '/../app/models/asrh/AsrhAccess.php';
if (!AsrhAccess::canWrite()) {
    http_response_code(403);
    echo '<!doctype html><meta charset="utf-8"><body style="font:14px system-ui;padding:24px">Your role may not register patients from the ASRH page.</body>';
    exit;
}

include __DIR__ . '/../link.php';                 // $link (mysqli) and $dbh (PDO), as reception
require_once __DIR__ . '/../app/models/asrh/AsrhModel.php';

/* the variables registration.php reads, built as reception/index.php builds them */
$users    = $_SESSION['user_id'] ?? '';
$sections = $link->query("SELECT fosaid FROM address");
$section  = $sections ? ($sections->fetch_assoc() ?: []) : [];
$stations = $link->query("SELECT sector_id, sector FROM sectors_client");
$asrhId    = null;
try { $asrhId = AsrhModel::serviceId($dbh); } catch (Throwable $e) { /* no preset: the user picks the service */ }

/* base URL = the Medisoft root, computed as reception/index.php does */
$doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$dir = realpath(__DIR__ . '/..');
if ($doc && $dir && strpos($dir, $doc) === 0) {
    $rel = str_replace(DIRECTORY_SEPARATOR, '/', substr($dir, strlen($doc)));
    $PHP_BASE = rtrim($rel, '/') . '/';
    if ($PHP_BASE === '//' || $PHP_BASE === '') $PHP_BASE = '/';
} else {
    $d = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/\\');
    $PHP_BASE = ($d === '' || $d === '.') ? '/' : $d . '/';
}
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : ($_SERVER['REQUEST_SCHEME'] ?? 'http');
$ORIGIN = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$RHIP_ORIGIN = defined('RHIP_ORIGIN') ? RHIP_ORIGIN : ($_SERVER['RHIP_ORIGIN'] ?? 'http://localhost');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars($ORIGIN . $PHP_BASE) ?>">
  <title>New patient &middot; ASRH</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <script src="<?= ms_vendor('jquery') ?>"></script>
  <link rel="stylesheet" href="care/css/hearts.css">
  <link rel="stylesheet" href="reception/css/reception.css?v=<?= @filemtime(__DIR__ . '/../reception/css/reception.css') ?: '1' ?>">
  <style>body { background: #fff; margin: 0; } .asrh-reg-wrap { padding: 12px; }</style>
  <script>
    const base_url = <?= json_encode($PHP_BASE) ?>;
    (function () {
      var ROOT = <?= json_encode($ORIGIN) ?> + (base_url.charAt(0) === '/' ? base_url : '/' + base_url);
      window.API = {
        rssbLookup: ROOT + 'app/api/rssb_lookup.php', mmiLookup: ROOT + 'app/api/mmi_lookup.php',
        mmiVerify: ROOT + 'app/api/mmi_verify_otp.php', mmiReception: ROOT + 'app/api/mmi_patient_reception.php',
        getServices: ROOT + 'app/api/get_services.php', nidaLookup1: ROOT + 'app/api/nida_lookup.php',
        nidaLookup2: ROOT + 'app/api/get_one_client_info.php', nidaLookup3: ROOT + 'app/api/nida_by_nid.php',
        ROOT: ROOT, rhipOrigin: <?= json_encode($RHIP_ORIGIN) ?>
      };
      window.base_url = base_url;

      /* ASRH bridge: report reception's own successful save to the ASRH page (same origin only). */
      var ASRH_ID = <?= json_encode($asrhId) ?>;
      var realFetch = window.fetch.bind(window);
      window.fetch = function (input, init) {
        var url = typeof input === 'string' ? input : (input && input.url) || '';
        var p = realFetch(input, init);
        if (/PatientController\.php|add_service\.php/.test(url)) {
          p.then(function (r) { return r.clone().json(); }).then(function (d) {
            var id = d && (d.patient_id || d.client_id);
            if (d && (d.status === 'success' || d.status === 'updated') && id && window.parent !== window) {
              window.parent.postMessage({ type: 'asrh-registered', patient_id: Number(id), service_id: d.service_id || null,
                                          created: /PatientController/.test(url) }, window.location.origin);
            }
          }).catch(function () { /* not JSON: reception shows its own message */ });
        }
        return p;
      };
      /* preset the Service field to ASRH once reception's own script has filled it */
      if (ASRH_ID) {
        var tries = 0, t = setInterval(function () {
          var s = document.getElementById('service_id');
          var o = s && s.querySelector('option[value="' + ASRH_ID + '"]');
          if (o) { if (!s.value) s.value = String(ASRH_ID); clearInterval(t); }
          if (++tries > 40) clearInterval(t);
        }, 250);
      }
    })();
  </script>
</head>
<body>
  <div class="asrh-reg-wrap">
    <?php include __DIR__ . '/../app/views/forms/registration.php'; ?>
  </div>
  <script src="app/views/js/locations.js"></script>
  <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
</body>
</html>
