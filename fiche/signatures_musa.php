<?php
/* =============================================================================
   fiche/signatures_musa.php - patient signatures for a day's forms (2026-09-30)
   -----------------------------------------------------------------------------
   Opened from the MUSA FORMS sidebar ("Signatures", under RSSB DATA).

   Lists every MUSA patient who has insured, non-deleted orders on the chosen
   date (the patients who get a MUSA form that day), with a
   Signed / Not signed status, and lets the user capture the patient's
   signature on a pad (mouse, finger or stylus) and save it.

   Storage: the existing `signatures` table (client_id, signature, date) -
   the same table and format the printed MUSA form (fishe-musa.php) already
   reads: `signature` holds a PNG data URL, `date` holds the visit day at
   00:00:00 (fishe-musa.php looks it up with date = 'YYYY-MM-DD'). A second
   signature for the same patient + day REPLACES the first (no duplicates).

   Insurance label: patients.insurance_id -> insurance_patients.id -> .insu_id
   -> insurances.id (NOT a direct join - see the module skill, section 2).
   MUSA is matched by NAME (insurances.insurance = 'MUSA'), not by id, so it
   stays right at a centre whose insurances table is numbered differently.
   ============================================================================= */
session_start();
if (empty($_SESSION['name'])) {
    header('Location: ../login.php');
    exit;
}
include(__DIR__ . '/../link.php');
mysqli_set_charset($link, 'utf8mb4');

const SIG_MAX_LEN = 60000;
const SIG_INSURANCE = 'MUSA';   /* only patients on this insurance are listed / can sign */   /* `signature` is TEXT (65,535 bytes) - keep a margin */

function sig_json($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function sig_valid_date($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* Does the signatures table exist? (a centre that never used signatures may not have it) */
function sig_table_ready($link)
{
    $r = mysqli_query($link, "SELECT COUNT(*) FROM information_schema.TABLES
                               WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'signatures'");
    if ((int) mysqli_fetch_row($r)[0] > 0) return true;
    /* Same shape as the existing table at other centres */
    return (bool) mysqli_query($link, "CREATE TABLE IF NOT EXISTS `signatures` (
        `id` int NOT NULL AUTO_INCREMENT,
        `client_id` int NOT NULL,
        `signature` text NOT NULL,
        `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
}

/* ---------------------------------------------------------------- SAVE (AJAX) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save') {
    $client = (int) ($_POST['client_id'] ?? 0);
    $date   = (string) ($_POST['date'] ?? '');
    $sig    = (string) ($_POST['signature'] ?? '');

    if ($client <= 0 || !sig_valid_date($date)) {
        sig_json(['ok' => false, 'error' => 'Missing patient or date.'], 400);
    }
    if (strpos($sig, 'data:image/png;base64,') !== 0
        || base64_decode(substr($sig, 22), true) === false) {
        sig_json(['ok' => false, 'error' => 'The signature image is not valid. Please sign again.'], 400);
    }
    if (strlen($sig) > SIG_MAX_LEN) {
        sig_json(['ok' => false, 'error' => 'The signature is too large to save. Clear the pad and sign a little smaller.'], 400);
    }
    if (!sig_table_ready($link)) {
        sig_json(['ok' => false, 'error' => 'The signatures table could not be created: ' . mysqli_error($link)], 500);
    }

    /* Only a patient who actually has insured orders that day */
    $chk = mysqli_prepare($link, "SELECT 1 FROM orders o
                                     JOIN patients p ON p.patient_id = o.client_id
                                     JOIN insurance_patients ip ON ip.id = p.insurance_id
                                     JOIN insurances i ON i.id = ip.insu_id
                                    WHERE o.client_id = ? AND o.date = ? AND o.deleted = 0 AND o.insured = 1
                                      AND UPPER(TRIM(i.insurance)) = ? LIMIT 1");
    $cs = (string) $client;
    $ins = SIG_INSURANCE;
    mysqli_stmt_bind_param($chk, 'sss', $cs, $date, $ins);
    mysqli_stmt_execute($chk);
    mysqli_stmt_store_result($chk);
    $has_visit = mysqli_stmt_num_rows($chk) > 0;
    mysqli_stmt_close($chk);
    if (!$has_visit) {
        sig_json(['ok' => false, 'error' => 'This patient has no MUSA visit on ' . $date . '.'], 400);
    }

    /* Replace an existing signature for that patient + day, otherwise insert */
    $find = mysqli_prepare($link, "SELECT id FROM signatures WHERE client_id = ? AND DATE(`date`) = ? ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($find, 'is', $client, $date);
    mysqli_stmt_execute($find);
    mysqli_stmt_bind_result($find, $existing_id);
    $found = mysqli_stmt_fetch($find);
    mysqli_stmt_close($find);

    $day = $date . ' 00:00:00';   /* what fishe-musa.php matches with date = 'YYYY-MM-DD' */
    if ($found) {
        $st = mysqli_prepare($link, "UPDATE signatures SET signature = ?, `date` = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, 'ssi', $sig, $day, $existing_id);
    } else {
        $st = mysqli_prepare($link, "INSERT INTO signatures (client_id, signature, `date`) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($st, 'iss', $client, $sig, $day);
    }
    $ok = mysqli_stmt_execute($st);
    $err = mysqli_stmt_error($st);
    mysqli_stmt_close($st);

    if (!$ok) sig_json(['ok' => false, 'error' => 'Could not save: ' . $err], 500);
    sig_json(['ok' => true, 'replaced' => (bool) $found]);
}

/* ------------------------------------------------------- SHOW ONE (AJAX) */
if (isset($_GET['view'])) {
    $client = (int) $_GET['view'];
    $date   = (string) ($_GET['date'] ?? '');
    if ($client <= 0 || !sig_valid_date($date)) sig_json(['ok' => false], 400);
    $st = mysqli_prepare($link, "SELECT signature FROM signatures WHERE client_id = ? AND DATE(`date`) = ? ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($st, 'is', $client, $date);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $img);
    $got = mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
    /* only hand back an image data URL - never arbitrary stored text */
    if (!$got || strpos((string) $img, 'data:image/') !== 0) sig_json(['ok' => false]);
    sig_json(['ok' => true, 'image' => $img]);
}

/* ------------------------------------------------------------------ LIST */
$date = (string) ($_GET['date'] ?? date('Y-m-d'));
if (!sig_valid_date($date)) $date = date('Y-m-d');
$filter = in_array($_GET['status'] ?? '', ['signed', 'unsigned'], true) ? $_GET['status'] : 'all';

$table_ok = sig_table_ready($link);
$rows = [];
$list_error = '';

$sql = "SELECT p.patient_id,
               COALESCE(NULLIF(TRIM(p.beneficiary), ''), NULLIF(TRIM(CONCAT(IFNULL(p.given_name,''), ' ', IFNULL(p.family_name,''))), ''), CONCAT('Patient #', p.patient_id)) AS name,
               p.insurance_code,
               i.insurance AS insurance,
               MAX(o.voucher_no) AS voucher_no,
               MAX(o.voucher_rssb) AS voucher_rssb,
               " . ($table_ok ? "(SELECT COUNT(*) FROM signatures s WHERE s.client_id = p.patient_id AND DATE(s.`date`) = ?)" : "0") . " AS signed
          FROM orders o
          JOIN patients p            ON p.patient_id = o.client_id
          JOIN insurance_patients ip ON ip.id = p.insurance_id
          JOIN insurances i     ON i.id = ip.insu_id
         WHERE o.date = ? AND o.deleted = 0 AND o.insured = 1
           AND UPPER(TRIM(i.insurance)) = ?
         GROUP BY p.patient_id, name, p.insurance_code, i.insurance
         ORDER BY name";
try {
    $st = mysqli_prepare($link, $sql);
    $ins = SIG_INSURANCE;
    if ($table_ok) mysqli_stmt_bind_param($st, 'sss', $date, $date, $ins);
    else           mysqli_stmt_bind_param($st, 'ss', $date, $ins);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
        $r['signed'] = (int) $r['signed'] > 0;
        $rows[] = $r;
    }
    mysqli_stmt_close($st);
} catch (Throwable $e) {
    $list_error = $e->getMessage();
}
if (!$rows && !$list_error && mysqli_errno($link)) $list_error = mysqli_error($link);

$n_total  = count($rows);
$n_signed = count(array_filter($rows, function ($r) { return $r['signed']; }));
$n_unsigned = $n_total - $n_signed;
$shown = array_values(array_filter($rows, function ($r) use ($filter) {
    return $filter === 'all' || ($filter === 'signed') === $r['signed'];
}));
$h = function ($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); };
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Patient signatures</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
<style>
    body { background: #f4f6f9; font-size: 14px; padding: 20px; }
    .card-modern { border: none; border-radius: 14px; box-shadow: 0 6px 18px rgba(0,0,0,.08); padding: 20px; background: #fff; margin-bottom: 18px; }
    .btn-darkblue { background: #0b3d91; color: #fff; }
    .btn-darkblue:hover { background: #082c6c; color: #fff; }
    .chip { border: 1px solid #dee2e6; border-radius: 999px; padding: 4px 12px; text-decoration: none; color: #334; background: #fff; font-size: 13px; }
    .chip.active { background: #0b3d91; color: #fff; border-color: #0b3d91; }
    .chip b { margin-left: 4px; }
    .badge-signed { background: #e6f5eb; color: #1b7a38; }
    .badge-unsigned { background: #fdecec; color: #b42318; }
    .sig-thumb { height: 34px; max-width: 110px; border: 1px solid #eee; border-radius: 4px; background: #fff; cursor: zoom-in; }
    #sigPad { width: 100%; height: 200px; border: 2px dashed #adb5bd; border-radius: 10px; background: #fff; touch-action: none; cursor: crosshair; }
    .pad-hint { position: absolute; left: 0; right: 0; top: 50%; transform: translateY(-50%); text-align: center; color: #adb5bd; pointer-events: none; }
</style>
</head>
<body>

<div class="card-modern">
    <h5 class="mb-3"><i class="bi bi-pen"></i> Patient signatures <span class="badge bg-light text-dark border ms-1">MUSA patients</span></h5>
    <form class="row g-2 align-items-end" method="GET">
        <div class="col-auto">
            <label class="form-label mb-1" for="date">Visit date</label>
            <input type="date" class="form-control" id="date" name="date" value="<?= $h($date) ?>" max="<?= date('Y-m-d') ?>">
        </div>
        <input type="hidden" name="status" value="<?= $h($filter) ?>">
        <div class="col-auto"><button class="btn btn-darkblue px-4">Show</button></div>
        <div class="col-md-4 ms-auto">
            <input type="text" class="form-control" id="q" placeholder="Filter by name or client ID">
        </div>
    </form>
</div>

<div class="card-modern">
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <b class="me-2">Results for <?= $h(date('d/m/Y', strtotime($date))) ?></b>
        <?php foreach (['all' => ['All', $n_total], 'unsigned' => ['Not signed', $n_unsigned], 'signed' => ['Signed', $n_signed]] as $k => $v): ?>
            <a class="chip <?= $filter === $k ? 'active' : '' ?>" href="?date=<?= $h($date) ?>&status=<?= $k ?>"><?= $v[0] ?><b><?= $v[1] ?></b></a>
        <?php endforeach; ?>
    </div>

    <?php if ($list_error): ?>
        <div class="alert alert-danger">Could not load the list: <?= $h($list_error) ?></div>
    <?php elseif (!$table_ok): ?>
        <div class="alert alert-warning">The signatures table is missing and could not be created. Signing is disabled.</div>
    <?php endif; ?>

    <div class="table-responsive">
    <table class="table table-hover align-middle" id="sigTable">
        <thead class="table-light">
            <tr><th>No</th><th>Client ID</th><th>Name</th><th>Insurance</th><th>Voucher #</th><th>Status</th><th>Signature</th><th></th></tr>
        </thead>
        <tbody>
        <?php if (!$shown): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">
                <?= $n_total ? 'No patients with this status.' : 'No MUSA patients with orders on this date.' ?>
            </td></tr>
        <?php endif; ?>
        <?php foreach ($shown as $i => $r):
            $voucher = (int) $r['voucher_rssb'] ?: (int) $r['voucher_no']; ?>
            <tr data-search="<?= $h(strtolower($r['name'] . ' ' . $r['patient_id'])) ?>">
                <td><?= $i + 1 ?></td>
                <td><?= $h($r['patient_id']) ?></td>
                <td><?= $h($r['name']) ?></td>
                <td><?= $r['insurance'] !== null ? $h($r['insurance']) : '<span class="text-muted">–</span>' ?></td>
                <td><?= $voucher ? $h($voucher) : '<span class="text-muted">–</span>' ?></td>
                <td>
                    <?php if ($r['signed']): ?>
                        <span class="badge badge-signed"><i class="bi bi-check-circle"></i> Signed</span>
                    <?php else: ?>
                        <span class="badge badge-unsigned"><i class="bi bi-x-circle"></i> Not signed</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($r['signed']): ?>
                        <img class="sig-thumb" alt="Signature" data-client="<?= (int) $r['patient_id'] ?>" src="data:image/gif;base64,R0lGODlhAQABAAAAACw=">
                    <?php endif; ?>
                </td>
                <td class="text-end">
                    <?php if ($table_ok): ?>
                    <button type="button" class="btn btn-sm <?= $r['signed'] ? 'btn-outline-secondary' : 'btn-darkblue' ?> sign-btn"
                            data-client="<?= (int) $r['patient_id'] ?>" data-name="<?= $h($r['name']) ?>" data-signed="<?= $r['signed'] ? 1 : 0 ?>">
                        <i class="bi bi-pen"></i> <?= $r['signed'] ? 'Re-sign' : 'Sign' ?>
                    </button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- Signature pad -->
<div class="modal fade" id="sigModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title">Signature - <span id="sigName"></span> <small class="text-muted">(<?= $h(date('d/m/Y', strtotime($date))) ?>)</small></h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="sigReplaceNote" class="alert alert-warning py-2 d-none">This patient already signed for this day. Saving replaces the old signature.</div>
        <div class="position-relative">
            <canvas id="sigPad"></canvas>
            <div class="pad-hint" id="padHint">Ask the patient to sign here</div>
        </div>
        <div id="sigError" class="text-danger small mt-2"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" id="sigClear"><i class="bi bi-eraser"></i> Clear</button>
        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="sigSave" disabled><i class="bi bi-check-lg"></i> Save signature</button>
      </div>
    </div>
  </div>
</div>

<!-- Zoom -->
<div class="modal fade" id="zoomModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content p-3 text-center">
    <img id="zoomImg" alt="Signature" style="max-width:100%;">
  </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    'use strict';
    var DATE = <?= json_encode($date) ?>;

    /* filter box */
    document.getElementById('q').addEventListener('input', function () {
        var v = this.value.trim().toLowerCase();
        document.querySelectorAll('#sigTable tbody tr[data-search]').forEach(function (tr) {
            tr.style.display = !v || tr.dataset.search.indexOf(v) !== -1 ? '' : 'none';
        });
    });

    /* thumbnails load one by one (a day's images inline would make the page heavy) */
    document.querySelectorAll('.sig-thumb').forEach(function (img) {
        fetch('?view=' + img.dataset.client + '&date=' + DATE)
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d.ok) img.src = d.image; else img.remove(); })
            .catch(function () { img.remove(); });
        img.addEventListener('click', function () {
            document.getElementById('zoomImg').src = img.src;
            bootstrap.Modal.getOrCreateInstance(document.getElementById('zoomModal')).show();
        });
    });

    /* ---- signature pad (mouse, finger, stylus) ---- */
    var canvas = document.getElementById('sigPad'), ctx = canvas.getContext('2d');
    var drawing = false, dirty = false, last = null, current = null;
    var saveBtn = document.getElementById('sigSave'), errBox = document.getElementById('sigError');
    var modalEl = document.getElementById('sigModal'), modal = bootstrap.Modal.getOrCreateInstance(modalEl);

    function resetPad() {
        var r = canvas.getBoundingClientRect(), ratio = window.devicePixelRatio || 1;
        canvas.width = Math.round(r.width * ratio);
        canvas.height = Math.round(r.height * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111';
        dirty = false; saveBtn.disabled = true; errBox.textContent = '';
        document.getElementById('padHint').style.display = '';
    }
    function pos(e) { var r = canvas.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; }
    canvas.addEventListener('pointerdown', function (e) {
        drawing = true; last = pos(e); canvas.setPointerCapture(e.pointerId);
        ctx.beginPath(); ctx.arc(last.x, last.y, 1, 0, Math.PI * 2); ctx.fillStyle = '#111'; ctx.fill();
    });
    canvas.addEventListener('pointermove', function (e) {
        if (!drawing) return;
        var p = pos(e);
        ctx.beginPath(); ctx.moveTo(last.x, last.y); ctx.lineTo(p.x, p.y); ctx.stroke();
        last = p;
        if (!dirty) { dirty = true; saveBtn.disabled = false; document.getElementById('padHint').style.display = 'none'; }
    });
    ['pointerup', 'pointercancel', 'pointerleave'].forEach(function (ev) {
        canvas.addEventListener(ev, function () { drawing = false; });
    });
    document.getElementById('sigClear').addEventListener('click', resetPad);

    /* Export at a fixed small size (like the existing signatures, ~400x200)
       so the PNG stays well under the TEXT column's limit. */
    function exportPng() {
        var out = document.createElement('canvas');
        out.width = 400; out.height = 200;
        var o = out.getContext('2d');
        o.fillStyle = '#fff'; o.fillRect(0, 0, out.width, out.height);
        o.drawImage(canvas, 0, 0, out.width, out.height);
        return out.toDataURL('image/png');
    }

    document.querySelectorAll('.sign-btn').forEach(function (b) {
        b.addEventListener('click', function () {
            current = b;
            document.getElementById('sigName').textContent = b.dataset.name;
            document.getElementById('sigReplaceNote').classList.toggle('d-none', b.dataset.signed !== '1');
            modal.show();
        });
    });
    modalEl.addEventListener('shown.bs.modal', resetPad);   /* size the canvas once it is visible */

    saveBtn.addEventListener('click', function () {
        if (!dirty || !current) return;
        saveBtn.disabled = true; errBox.textContent = '';
        var body = new URLSearchParams();
        body.set('action', 'save');
        body.set('client_id', current.dataset.client);
        body.set('date', DATE);
        body.set('signature', exportPng());
        fetch(location.pathname, { method: 'POST', body: body, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (!d.ok) { errBox.textContent = d.error || 'Could not save the signature.'; saveBtn.disabled = false; return; }
                location.reload();   /* status, counts and thumbnail come from the server */
            })
            .catch(function () { errBox.textContent = 'Could not reach the server. Check the connection and try again.'; saveBtn.disabled = false; });
    });
})();
</script>
</body>
</html>
