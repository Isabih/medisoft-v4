<?php
require_once __DIR__ . '/../config/vendor_assets.php'; // 8 Dec 2026: local copies of Bootstrap/jQuery/SweetAlert2/Tom Select
/**
 * transfert/referral_embed.php?client_id=&date=&service= or ?edit_id= - the OPD e-transfer form.
 *
 * The form is transfert/referral.php with transfert/js/referral.js, exactly what the OPD / consultation pages include
 * (complaint and diagnostic requirement, the dated fields, the facility, reason and transport lists, the save to
 * transfert/api/insert_referral.php). HEARTS360 (NCDs) had a trimmed copy of it that showed "Patient: Unknown" and lacked
 * the complaint / diagnostic step; it now shows this page in a frame instead, so both modules use one form.
 *
 * The page hosts the form, opens it at once, and posts closed/saved events to its parent. In edit mode it loads the
 * selected active transfer and submits its referral_id so the existing row is updated. Needs a signed-in user.
 */
session_start();
if (empty($_SESSION['valid_user'])) {
    http_response_code(401);
    exit('Your session expired. Sign in again.');
}
require_once __DIR__ . '/../link.php';
require_once __DIR__ . '/../link_base_url.php';

$editTransfer = null;
$referralEditId = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
if ($referralEditId > 0) {
    require_once __DIR__ . '/models/TransferDashboardModel.php';
    try {
        $editTransfer = (new TransferDashboardModel())->getTransferDetail($referralEditId);
    } catch (Throwable $e) {
        http_response_code(500);
        exit('Could not load this transfer for editing.');
    }
    if ($editTransfer === null) {
        http_response_code(404);
        exit('Transfer not found or no longer active.');
    }
}

$client_id = $editTransfer !== null
    ? (int) $editTransfer['client_id']
    : (isset($_GET['client_id']) ? (int) $_GET['client_id'] : 0);
$code = $client_id;
$service = isset($_GET['service']) ? (int) $_GET['service'] : 10;
$date = $editTransfer !== null
    ? date('Y-m-d', strtotime((string) $editTransfer['referral_date']))
    : ((isset($_GET['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $_GET['date'])) ? (string) $_GET['date'] : date('Y-m-d'));
$_GET['client_id'] = (string) $client_id; $_GET['service'] = (string) $service; $_GET['date'] = $date;   // what referral.php reads

$name = '';
$serviceName = '';
if ($client_id > 0 && isset($dbh) && $dbh instanceof PDO) {
    try {
        $st = $dbh->prepare('SELECT beneficiary FROM patients WHERE patient_id = ? LIMIT 1');
        $st->execute([$client_id]);
        $name = (string) $st->fetchColumn();
        $sv = $dbh->prepare('SELECT service FROM services WHERE id = ?');
        $sv->execute([$service]);
        $serviceName = (string) $sv->fetchColumn();
    } catch (Throwable $e) { /* the heading just shows less */ }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E-transfer</title>
    <!-- the same assets as the OPD page (opd/opd-adult.php): Bootstrap CSS from this server, Bootstrap 5 scripts from the CDN -->
    <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
    <link href="../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <script src="<?= ms_vendor('bootstrap-js') ?>"></script>
    <script src="<?= ms_vendor('jquery') ?>"></script>
    <script src="<?= ms_vendor('sweetalert2') ?>"></script>
    <link rel="stylesheet" href="../care/css/hearts.css?v=135">   <!-- the stylesheet that gives the OPD care window its referral look -->
    <script>const base_url = "<?= BASE_URL ?>";</script>
    <style>html, body { background: rgba(15, 23, 42, .55); height: 100%; margin: 0; } body > #referralModal.hz-ref .modal-content { height: min(92vh, 980px); }</style>
</head>
<body>
<?php if ($client_id <= 0): ?>
    <div class="alert alert-danger m-3">The patient is not known (no client_id), so the e-transfer cannot be opened.</div>
<?php else: ?>
    <?php include __DIR__ . '/referral.php'; ?>
    <script>
        window.REFERRAL_EDIT_DATA = <?= json_encode($editTransfer, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="js/referral.js"></script>
    <script>
    (function () {
        /* the OPD "Referral / transfer" look: the same grouping and heading as care-modal.js's hzReferralPolish(), applied here
           so the e-transfer opened from HEARTS360 reads exactly like the one in the OPD care window */
        var INFO = <?= json_encode(['name' => $name, 'code' => $client_id, 'service' => $serviceName ?: ('Service ' . $service), 'date' => $date], JSON_UNESCAPED_UNICODE) ?>;
        function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]; }); }
        function polish() {
            var m = document.getElementById('referralModal'); if (!m || m.classList.contains('hz-ref')) return;
            m.classList.add('hz-ref');
            var head = m.querySelector('.modal-header'), t = head && head.querySelector('.modal-title');
            if (t) t.innerHTML = '<span class="hz-ref-kicker">Referral / transfer</span>' + esc(INFO.name) +
                '<span class="hz-ref-meta">Code <b>' + esc(INFO.code) + '</b> \u00b7 ' + esc(INFO.service) + ' \u00b7 ' + esc(INFO.date) + '</span>';
            var form = m.querySelector('#referralForm'); if (!form) return;
            var groups = [
                ['Where and why', ['referral_type', 'receiving_facility_id', 'rhie_transfer_type']],
                ['Transport', ['transport_type', 'provider_facility_id', 'private_provider_name', 'transport_required', 'transport_comments']],
                ['Status and insurance', ['referral_status']],
                ['Timing', ['ambulance_call_time']],
                ['Receiving clinician', ['receiving_clinician_name', 'receiving_clinician_title']],
                ['Referring clinician', ['caregiver_id', 'caregiverRhiePreview']]
            ];
            var rows = Array.prototype.slice.call(form.querySelectorAll(':scope > .row'));
            var byId = {}; rows.forEach(function (r) { r.querySelectorAll('[id]').forEach(function (el) { byId[el.id] = r; }); });
            var placed = new Set();
            groups.forEach(function (g) {
                var sec = null;
                g[1].forEach(function (id) {
                    var r = byId[id]; if (!r || placed.has(r)) return;
                    if (!sec) { sec = document.createElement('div'); sec.className = 'hz-ref-sec'; sec.innerHTML = '<div class="hz-ref-sec-t">' + g[0] + '</div>'; form.insertBefore(sec, r); }
                    sec.appendChild(r); placed.add(r);
                });
            });
            var lg = form.querySelector('.referral-form-legend'); if (lg) form.appendChild(lg);
            ['referralPlainteGate', 'referralDiagnosticGate', 'referralSavedComplaintsWrap', 'referralSavedDiagnosticsWrap'].forEach(function (id) { var el = document.getElementById(id); if (el) el.classList.add('hz-ref-gate'); });
            var save = m.querySelector('#saveReferralBtn'); if (save) save.innerHTML = '<i class="fas fa-paper-plane"></i> ' + (window.REFERRAL_EDIT_DATA ? 'Update referral' : 'Save referral');
            var cancel = m.querySelector('#referralModalCancelBtn'); if (cancel) cancel.textContent = 'Close';
        }
        document.addEventListener('DOMContentLoaded', function () { setTimeout(polish, 0); });   // after referral.js has moved the modal into <body>
        window.__hzRefPolish = polish;
    })();
    </script>
    <script>
    (function () {
        function tell(what) { try { window.parent.postMessage({ hzReferral: what }, '*'); } catch (e) { /* standalone */ } }
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById('referralModal');
            if (!el || typeof bootstrap === 'undefined') return;
            el.addEventListener('hidden.bs.modal', function () { tell('closed'); });
            // the form's own success message; a saved referral is announced to the window around the frame
            var box = document.getElementById('referralAlert');
            if (box && window.MutationObserver) {
                new MutationObserver(function () { if (/alert-success/.test(box.className) && !box.classList.contains('d-none')) tell('saved'); })
                    .observe(box, { attributes: true, attributeFilter: ['class'] });
            }
            setTimeout(function () { if (window.__hzRefPolish) window.__hzRefPolish(); bootstrap.Modal.getOrCreateInstance(el, { backdrop: 'static', keyboard: false }).show(); }, 150);
        });
    })();
    </script>
<?php endif; ?>
</body>
</html>
