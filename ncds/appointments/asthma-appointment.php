<?php
// appointments/asthma-appointment.php
// session_start();
// include '../../link.php';  // adjust path as needed

// Use today or passed filter_date
$filterDate = $_GET['filter_date'] ?? date('Y-m-d');

// Fetch distinct asthma patients with appointments on that date
$stmt = mysqli_prepare($link, "SELECT DISTINCT a.client_id,
           c.beneficiary,
           a.app_date,
           'Asthma' AS peak_flow
      FROM appointement a
      JOIN patients    c ON a.client_id = c.patient_id
     WHERE a.status      = 1
       AND a.deleted     = 0
       AND a.diagnosis = 1
       AND a.app_date    = ?
     ORDER BY c.beneficiary
");
mysqli_stmt_bind_param($stmt, 's', $filterDate);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $cid, $name, $appDate, $peakFlow);
// die 
if (mysqli_stmt_errno($stmt));  // Check for errors
echo "<p class='text-danger'>Error fetching asthma appointments: " . mysqli_stmt_error($stmt) . "</p>";

$rows = [];
while (mysqli_stmt_fetch($stmt)) {
    $rows[] = ['name'=>$name, 'peak'=>$peakFlow, 'date'=>$appDate];
}
mysqli_stmt_close($stmt);
?>
<div class="d-flex mb-3 align-items-center">
  <label for="asmaDate" class="me-2 fw-bold">Select Date:</label>
  <input type="date" id="asmaDate" class="form-control w-auto"
         value="<?= htmlspecialchars($filterDate) ?>">
</div>
<div class="table-responsive">
  <table class="table table-bordered">
    <thead class="table-light">
      <tr>
        <th>Name</th>
        <th>Peak Flow</th>
        <th>Date</th>
      </tr>
    </thead>
    <tbody id="asmaAptBody">
      <?php if ($rows): foreach ($rows as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= htmlspecialchars($r['peak']) ?></td>
          <td><?= htmlspecialchars($r['date']) ?></td>
        </tr>
      <?php endforeach; else: ?>
        <tr>
          <td colspan="3" class="text-center text-muted">
            No asthma appointments for <?= htmlspecialchars($filterDate) ?>
          </td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<script>
// Live filter by date without reload
(function(){
  const inp = document.getElementById('asmaDate');
  const body = document.getElementById('asmaAptBody');
  inp.addEventListener('change', () => {
    const d = inp.value;
    fetch(`./appointments/asthma-appointment.php?filter_date=${d}`)
      .then(res => res.text())
      .then(html => {
        const doc = new DOMParser().parseFromString(html, 'text/html');
        body.innerHTML = doc.getElementById('asmaAptBody').innerHTML;
      })
      .catch(console.error);
  });
})();
</script>
