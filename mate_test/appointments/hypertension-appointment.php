<?php
// appointments/hypertension-appointment.php
session_start();
include __DIR__ . '/../../link.php';  // adjust path as needed

// Use today or passed filter_date
$filterDate = $_GET['filter_date'] ?? date('Y-m-d');

// Fetch distinct hypertensive patients with appointments on that date
$stmt = mysqli_prepare($link, "
    SELECT DISTINCT a.client_id,
           c.beneficiary,
           a.app_date,
           'Hypertension' AS type
      FROM appointement a
      JOIN patients    p ON a.client_id = p.patient_id
     WHERE a.status       = 1
       AND a.deleted      = 0
       AND a.comorbidity  = 4
       AND a.app_date     = ?
     ORDER BY c.beneficiary
");
mysqli_stmt_bind_param($stmt, 's', $filterDate);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cid, $name, $appDate, $type);

$rows = [];
while (mysqli_stmt_fetch($stmt)) {
  $rows[] = ['name' => $name, 'type' => $type, 'date' => $appDate];
}
mysqli_stmt_close($stmt);
?>
<div class="d-flex mb-3 align-items-center">
  <label for="hypDate" class="me-2 fw-bold">Select Date:</label>
  <input type="date" id="hypDate" class="form-control w-auto" value="<?= htmlspecialchars($filterDate) ?>">
</div>
<div class="table-responsive">
  <table class="table table-bordered">
    <thead class="table-light">
      <tr>
        <th>Name</th>
        <th>Type</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody id="hypAptBody">
      <?php if ($rows): foreach ($rows as $r): ?>
          <tr>
            <td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['type']) ?></td>
            <td><?= htmlspecialchars($r['date']) ?></td>
          </tr>
        <?php endforeach;
      else: ?>
        <tr>
          <td colspan="3" class="text-center text-muted">
            No hypertension appointments for <?= htmlspecialchars($filterDate) ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  // Live filter by date without reload
  (function() {
    const inp = document.getElementById('hypDate');
    const body = document.getElementById('hypAptBody');
    inp.addEventListener('change', () => {
      const d = inp.value;
      fetch(`./appointments/hypertension-appointment.php?filter_date=${d}`)
        .then(res => res.text())
        .then(html => {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          body.innerHTML = doc.getElementById('hypAptBody').innerHTML;
        })
        .catch(console.error);
    });
  })();
</script>