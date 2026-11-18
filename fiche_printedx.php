<?php
/* =============================================================================
   fiche_printedx.php - Printed MUSA Forms (12 Nov 2026)
   -----------------------------------------------------------------------------
   Opened from the MUSA FORMS sidebar ("Printed MUSA Forms", fiche/tabs-fichex.php loads ../fiche_printedx.php).
   That link pointed at a file that was never on this machine, so the sidebar answered "Not Found".

   Lists the MUSA forms already printed (orders.printed = 1, which fiche/fishe-musa.php sets when a form is printed)
   between two dates: one row per patient and day, with a Reprint link to the same form copy the Form Finder opens
   (form_copy.php?date=&client_id=&vn=). Read only: opening the page and searching change nothing.
   MUSA = patients.insurance_id 1, 2, 3 (the three MUSA categories, as on the Kwivuza pages).
   ============================================================================= */
error_reporting(E_ERROR | E_PARSE);
session_start();
if (empty($_SESSION['valid_user'])) {
    header('Location: login.php');
    exit;
}
include(__DIR__ . '/link.php');
mysqli_set_charset($link, 'utf8mb4');

function pf_valid_date($d)
{
    $dt = DateTime::createFromFormat('Y-m-d', (string) $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

$today = date('Y-m-d');
$from  = isset($_GET['from']) && pf_valid_date($_GET['from']) ? $_GET['from'] : $today;
$to    = isset($_GET['to'])   && pf_valid_date($_GET['to'])   ? $_GET['to']   : $today;
if ($from > $to) { $t = $from; $from = $to; $to = $t; }

$rows = [];
$st = mysqli_prepare($link, "SELECT MAX(o.voucher_no) AS voucher_no, o.client_id, o.`date` AS d,
           COALESCE(NULLIF(TRIM(p.beneficiary), ''), CONCAT('Patient ', o.client_id)) AS name
      FROM orders o
      JOIN patients p ON p.patient_id = o.client_id
     WHERE o.`date` BETWEEN ? AND ? AND o.printed = 1 AND o.deleted = 0
       AND p.insurance_id IN (1, 2, 3)
     GROUP BY o.client_id, o.`date`, name
     ORDER BY d DESC, voucher_no DESC
     LIMIT 1000");
mysqli_stmt_bind_param($st, 'ss', $from, $to);
mysqli_stmt_execute($st);
$res = mysqli_stmt_get_result($st);
while ($r = mysqli_fetch_assoc($res)) $rows[] = $r;
mysqli_stmt_close($st);

$h = fn($s) => htmlspecialchars((string) $s, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Printed MUSA Forms</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; font-family: Arial, sans-serif; }
        .card-box { background: #fff; border-radius: 16px; padding: 20px 24px; box-shadow: 0 4px 16px rgba(0,0,0,.08); margin: 20px; }
        .card-box h5 { color: #1B3B6F; font-weight: 700; margin-bottom: 14px; }
        .btn-navy { background: #1B3B6F; color: #fff; border: 0; }
        .btn-navy:hover { background: #122C56; color: #fff; }
        table th { color: #1B3B6F; white-space: nowrap; }
        .badge-printed { background: #d1fae5; color: #065f46; }
        .count { color: #64748b; font-size: 13px; }
    </style>
</head>
<body>

<div class="card-box">
    <h5>Printed MUSA Forms</h5>
    <form method="get" class="row g-2 align-items-end">
        <div class="col-auto">
            <label class="form-label small mb-1" for="from">From</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= $h($from) ?>" max="<?= $h($today) ?>">
        </div>
        <div class="col-auto">
            <label class="form-label small mb-1" for="to">To</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= $h($to) ?>" max="<?= $h($today) ?>">
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-navy">Display</button>
        </div>
        <div class="col">
            <input type="search" id="filter" class="form-control" placeholder="Filter the list (patient id, name, voucher)..." autocomplete="off">
        </div>
    </form>
</div>

<div class="card-box">
    <div class="count mb-2"><?= count($rows) ?> printed form(s) from <?= $h($from) ?> to <?= $h($to) ?><?= count($rows) >= 1000 ? ' (first 1000 shown)' : '' ?></div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="tbl">
            <thead>
                <tr><th>#</th><th>Date</th><th>Client ID</th><th>Voucher #</th><th>Name</th><th>Status</th><th>Print</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No printed MUSA form in this period.</td></tr>
            <?php else: foreach ($rows as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= $h($r['d']) ?></td>
                    <td><?= $h($r['client_id']) ?></td>
                    <td><?= $h($r['voucher_no']) ?></td>
                    <td><?= $h(strtoupper($r['name'])) ?></td>
                    <td><span class="badge badge-printed">Printed</span></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener"
                           href="form_copy.php?date=<?= urlencode($r['d']) ?>&client_id=<?= urlencode($r['client_id']) ?>&vn=<?= urlencode($r['voucher_no']) ?>">Reprint</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    var f = document.getElementById('filter');
    f.addEventListener('input', function () {
        var q = f.value.trim().toLowerCase();
        document.querySelectorAll('#tbl tbody tr').forEach(function (tr) {
            tr.hidden = !!q && tr.textContent.toLowerCase().indexOf(q) < 0;
        });
    });
})();
</script>
</body>
</html>
