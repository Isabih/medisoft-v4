<?php
// appointments/all-appointment.php
// session_start();
// include '../../link.php';  // adjust path to your mysqli connection

// Determine the date to filter by (today if none passed)
$filterDate = $_GET['filter_date'] ?? date('Y-m-d');

// Fetch all appointments for that date, joined to client name, collapsed to unique patients
$stmt = mysqli_prepare($link,
  "SELECT DISTINCT a.client_id, c.beneficiary, a.app_date,
          CASE a.diagnosis
            WHEN 2 THEN 'Diabetes'
            WHEN 4 THEN 'Hypertension'
            WHEN 1 THEN 'Asthma'
            WHEN 3 THEN 'Heart Failure'
            ELSE 'Other'
          END AS type
     FROM appointement a
     JOIN patients    c ON a.client_id = c.patient_id
    WHERE a.status = 1
      AND a.deleted = 0
      AND a.app_date = ?
    ORDER BY a.app_date, c.beneficiary
  "
);
mysqli_stmt_bind_param($stmt, 's', $filterDate);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cid, $name, $appDate, $type);

// Check for errors
if (mysqli_stmt_errno($stmt)) {
  echo "<p class='text-danger'>Error fetching appointments: " . mysqli_stmt_error($stmt) . "</p>";
  exit;  // Stop further execution if there's an error
}

$rows = [];
while (mysqli_stmt_fetch($stmt)) {
    $rows[] = [
      'name'    => $name,
      'type'    => $type,
      'appDate' => $appDate
    ];
}
mysqli_stmt_close($stmt);
?>
<div class="d-flex mb-3 align-items-center">
  <label for="allDate" class="me-2 fw-bold">Select Date:</label>
  <input type="date" id="allDate" class="form-control w-auto" value="<?= htmlspecialchars($filterDate) ?>">
</div>
<div class="table-responsive">
  <table class="table table-bordered">
    <thead class="table-light">
      <tr><th>Name</th><th>Type</th><th>Date</th></tr>
    </thead>
    <tbody id="allAptBody">
      <?php if ($rows): foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['type']) ?></td>
          <td><?= htmlspecialchars($r['appDate']) ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr>
          <td colspan="3" class="text-center text-muted">
            No appointments for <?= htmlspecialchars($filterDate) ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// Live-reload the table when the date input changes
(function(){
  const inp = document.getElementById('allDate');
  const body = document.getElementById('allAptBody');

  inp.addEventListener('change', () => {
    const d = inp.value;
    fetch(`appointments/all-appointment.php?filter_date=${d}`)
      .then(r => r.text())
      .then(html => {
        // Parse returned HTML and swap in new <tbody> contents
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        const newBody = doc.getElementById('allAptBody');
        body.innerHTML = newBody.innerHTML;
      })
      .catch(console.error);
  });
})();
</script>
