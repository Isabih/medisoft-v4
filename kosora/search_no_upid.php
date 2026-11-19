<?php
require_once __DIR__ . '/../link2.php';
$db = new Database();
$conn = $db->connect();

$term = $_GET['q'] ?? '';

$sql = "
  SELECT p.*
  FROM patients p
  LEFT JOIN upid_patients u ON p.patient_id = u.patient_id
  WHERE u.patient_id IS NULL
    AND (p.beneficiary LIKE :term OR p.nida LIKE :term)
  LIMIT 50
";

$stmt = $conn->prepare($sql);
$stmt->execute([':term' => "%$term%"]);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($results as $p) {
  echo "<tr>
  <td>{$p['patient_id']}</td>
  <td>" . htmlspecialchars($p['beneficiary']) . "</td>
  <td>{$p['age']}</td>
  <td>{$p['nida']}</td>
  <td>
    <button class='btn btn-sm btn-primary' onclick='editPatient(" . json_encode($p) . ")'>Edit</button>
    <button type='button' class='btn btn-sm btn-outline-secondary' onclick='showClientPhoto(" . json_encode($p['nida']) . ", \"\")'>Photo</button>
    <button class='btn btn-sm btn-warning' onclick='generateUPID(" . json_encode($p['patient_id']) . ", " . json_encode($p['nida']) . ")'>Generate UPID</button>
  </td>
</tr>";
}
