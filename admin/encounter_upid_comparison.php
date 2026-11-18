<?php
include __DIR__ . '/../link.php';

if (!$link) {
  die("❌ Database connection failed: " . mysqli_connect_error());
}

$query = "SELECT DiSTINCT 
            e.client_id AS encounter_client_id, 
            e.upid AS encounter_upid, 
            u.client_id AS upid_patient_client_id, 
            u.upid AS upid_patient_upid
          FROM encounters e 
          LEFT JOIN upid_patients u ON e.client_id = u.client_id";

$result = mysqli_query($link, $query);

if (!$result) {
  die("❌ Error fetching data: " . mysqli_error($link));
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>UPID Comparison</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
  <div class="container mt-4">
    <h2 class="text-center">UPID Comparison Between Encounters and UPID Patients</h2>
    <table class="table table-bordered table-striped">
      <thead class="table-dark">
        <tr>
          <th>Encounter Client ID</th>
          <th>Encounter UPID</th>
          <th>UPID Patient Client ID</th>
          <th>UPID Patient UPID</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)): ?>
          <tr>
            <td><?php echo htmlspecialchars($row['encounter_client_id']); ?></td>
            <td><?php echo htmlspecialchars($row['encounter_upid']); ?></td>
            <td><?php echo htmlspecialchars($row['upid_patient_client_id']); ?></td>
            <td><?php echo htmlspecialchars($row['upid_patient_upid']); ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</body>

</html>

<?php
mysqli_close($link);
?>