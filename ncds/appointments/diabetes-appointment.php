<?php
// appointments/diabetes-appointment.php
// session_start();
// include '../../link.php';  // adjust path as needed

// Use today or passed filter_date
$filterDate = $_GET['filter_date'] ?? date('Y-m-d');

// Fetch distinct diabetic patients with appointments on that date
$stmt = mysqli_prepare($link, "SELECT DISTINCT a.client_id,
           c.beneficiary,
           a.app_date,
           'Diabetes' AS type
      FROM appointement a
      JOIN patients    c ON a.client_id = c.patient_id
     WHERE a.status     = 1
       AND a.deleted    = 0
       AND a.diagnosis= 2
       AND a.app_date   = ?
     ORDER BY c.beneficiary
");
mysqli_stmt_bind_param($stmt, 's', $filterDate);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cid, $name, $appDate, $type);

// Check for errors
if (mysqli_stmt_errno($stmt)) {
  echo "<p class='text-danger'>Error fetching diabetes appointments: " . mysqli_stmt_error($stmt) . "</p>";
  exit;  // Stop further execution if there's an error
}

$rows = [];
while (mysqli_stmt_fetch($stmt)) {
  $rows[] = ['name' => $name, 'type' => $type, 'date' => $appDate];
}
mysqli_stmt_close($stmt);
?>
<div class="d-flex mb-3 align-items-center">
  <label for="diabDate" class="me-2 fw-bold">Select Date:</label>
  <input type="date" id="diabDate" class="form-control w-auto"
    value="<?= htmlspecialchars($filterDate) ?>">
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
    <tbody id="diabAptBody">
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
            No diabetes appointments for <?= htmlspecialchars($filterDate) ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  // Live filter by date without reload
  (function() {
    const inp = document.getElementById('diabDate');
    const body = document.getElementById('diabAptBody');
    inp.addEventListener('change', () => {
      const d = inp.value;
      fetch(`./appointments/diabetes-appointment.php?filter_date=${d}`)
        .then(res => res.text())
        .then(html => {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          body.innerHTML = doc.getElementById('diabAptBody').innerHTML;
        })
        .catch(console.error);
    });
  })();
</script>