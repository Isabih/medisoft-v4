<?php
// appointments/hf-appointment.php
// session_start();
// include '../../link.php';  // adjust path if needed

// Determine the date to filter by (today if none provided)
$filterDate = $_GET['filter_date'] ?? date('Y-m-d');

// Fetch distinct heart-failure patients with appointments on that date
$stmt = mysqli_prepare($link, "SELECT DISTINCT a.client_id,
           c.beneficiary,
           a.app_date,
           'Heart Failure' AS type
      FROM appointement a
      JOIN patients    c ON a.client_id = c.patient_id
     WHERE a.status       = 1
       AND a.deleted      = 0
       AND a.diagnosis  = 3
       AND a.app_date     = ?
     ORDER BY c.beneficiary
");
mysqli_stmt_bind_param($stmt, 's', $filterDate);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cid, $name, $appDate, $type);
// Check for errors
if (mysqli_stmt_errno($stmt)) {
  echo "<p class='text-danger'>Error fetching heart failure appointments: " . mysqli_stmt_error($stmt) . "</p>";
  exit;  // Stop further execution if there's an error
}

$rows = [];
while (mysqli_stmt_fetch($stmt)) {
  $rows[] = [
    'name'    => $name,
    'type'    => $type,
    'date'    => $appDate
  ];
}
mysqli_stmt_close($stmt);
?>
<div class="d-flex mb-3 align-items-center">
  <label for="hfDate" class="me-2 fw-bold">Select Date:</label>
  <input type="date" id="hfDate" class="form-control w-auto"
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
    <tbody id="hfAptBody">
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
            No heart failure appointments for <?= htmlspecialchars($filterDate) ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
  // Live filter by date without full reload
  (function() {
    const inp = document.getElementById('hfDate');
    const body = document.getElementById('hfAptBody');
    inp.addEventListener('change', () => {
      const d = inp.value;
      fetch(`./appointments/hf-appointment.php?filter_date=${d}`)
        .then(res => res.text())
        .then(html => {
          const doc = new DOMParser().parseFromString(html, 'text/html');
          body.innerHTML = doc.getElementById('hfAptBody').innerHTML;
        })
        .catch(console.error);
    });
  })();
</script>