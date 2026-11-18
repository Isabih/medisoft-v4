<?php
// batch_transfer.php

include_once __DIR__ . '/../../link2.php';

$db = new Database();
$conn = $db->connect();

// Limit per batch
define('BATCH_LIMIT', 100);

// Prepared statements outside loop
$stmtGetRecords = $conn->prepare(
  "
    SELECT * FROM clients_with_insurance_mapping 
    WHERE transfered = 0 
    LIMIT " . BATCH_LIMIT
);
$stmtCheckClient = $conn->prepare("SELECT * FROM patients WHERE client_id = :client_id");
$stmtCheckNida = $conn->prepare("SELECT * FROM patients WHERE nida = :nida");
$stmtCheckSerie = $conn->prepare("SELECT * FROM patients WHERE serie = :serie");
$stmtInsert = $conn->prepare("INSERT INTO patients (
    client_id, district, section, sector, cellule, village, nida, famille,
    insurance_code, insurance_id, department_aff, beneficiary, chef,
    age, sex, tel, num_affiliation, serie, adherent, disability, prisoner
) VALUES (
    :client_id, :district, :section, :sector, :cellule, :village, :nida, :famille,
    :insurance_code, :insurance_id, :department_aff, :beneficiary, :chef,
    :age, :sex, :tel, :num_affiliation, :serie, :adherent, :disability, :prisoner
)");
$stmtUpdateTransfer = $conn->prepare("UPDATE clients SET transfered = 1 WHERE client_id = :client_id");

// Fetch batch
$stmtGetRecords->execute();
$records = $stmtGetRecords->fetchAll(PDO::FETCH_ASSOC);

// Result containers
$inserted = [];
$skipped = [];

function generateTempNida($conn): string
{
  $datetimePart = date("ymdHi");
  $stmtMax = $conn->query("SELECT MAX(patient_id) AS last_id FROM patients");
  $lastId = ($stmtMax->fetch(PDO::FETCH_ASSOC)['last_id'] ?? 0) + 1;
  $idPart = str_pad($lastId, 4, "0", STR_PAD_LEFT);
  return "TP{$datetimePart}{$idPart}";
}

$conn->beginTransaction();

try {
  foreach ($records as $row) {
    $client_id = $row['client_id'];

    // Check if already exists
    $stmtCheckClient->execute([':client_id' => $client_id]);
    $existing = $stmtCheckClient->fetch(PDO::FETCH_ASSOC);

    $isSame = $existing && (
      $existing['beneficiary'] == $row['beneficiary'] &&
      $existing['chef'] == $row['chef'] &&
      $existing['age'] == $row['age'] &&
      $existing['sex'] == ($row['sex'] === 'M' ? 1 : 2) &&
      $existing['tel'] == $row['tel'] &&
      $existing['nida'] == $row['nida']
    );

    // Prepare NIDA
    $nida = trim($row['nida']);
    if ($nida === '0' || $nida === '') {
      $nida = generateTempNida($conn);
    } elseif (strlen($nida) >= 16) {
      $stmtCheckNida->execute([':nida' => $nida]);
      if ($stmtCheckNida->rowCount() > 0) {
        $skipped[] = ['reason' => 'Duplicate NIDA', 'client' => $row];
        continue;
      }
    }

    // Check Serie
    if (!empty($row['serie'])) {
      $stmtCheckSerie->execute([':serie' => $row['serie']]);
      if ($stmtCheckSerie->rowCount() > 0) {
        $skipped[] = ['reason' => 'Duplicate Serie', 'client' => $row];
        continue;
      }
    }

    if ($isSame) {
      $skipped[] = ['reason' => 'Same data', 'client' => $row];
      continue;
    }

    // Insert
    $stmtInsert->execute([
      ':client_id' => $client_id,
      ':district' => (int)$row['district'],
      ':section' => 0,
      ':sector' => (int)$row['sector'],
      ':cellule' => 0,
      ':village' => 0,
      ':nida' => $nida,
      ':famille' => $row['famille'],
      ':insurance_code' => ($row['insurance'] !== 'MUSA' ? $row['insurance_code'] : null),
      ':insurance_id' => $row['insurance_patient_id'],
      ':department_aff' => $row['department_aff'],
      ':beneficiary' => $row['beneficiary'],
      ':chef' => $row['chef'],
      ':age' => $row['age'],
      ':sex' => ($row['sex'] === 'M' ? 1 : 2),
      ':tel' => $row['tel'],
      ':num_affiliation' => $row['num_affiliation'],
      ':serie' => $row['serie'],
      ':adherent' => $row['adherent'],
      ':disability' => (int)$row['disability'],
      ':prisoner' => (int)$row['prisoner'],
    ]);

    $stmtUpdateTransfer->execute([':client_id' => $client_id]);
    $inserted[] = $client_id;
  }

  $conn->commit();
} catch (Exception $e) {
  $conn->rollBack();
  die("❌ Batch failed: " . $e->getMessage());
}

// Summary (CLI or Web)
$isCli = php_sapi_name() === 'cli';

if ($isCli) {
  echo "✅ Inserted: " . count($inserted) . PHP_EOL;
  echo "⚠️  Skipped: " . count($skipped) . PHP_EOL;
  foreach ($skipped as $s) {
    echo "- Client ID {$s['client']['client_id']}: {$s['reason']}" . PHP_EOL;
  }
} else {
?>
  <!DOCTYPE html>
  <html lang="en">

  <head>
    <meta charset="UTF-8">
    <title>Batch Transfer Summary</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>

  <body class="container py-4">
    <h2>✅ Batch Transfer Summary</h2>
    <div class="alert alert-success">Inserted: <?= count($inserted) ?></div>
    <div class="alert alert-warning">Skipped: <?= count($skipped) ?></div>

    <?php if (!empty($skipped)): ?>
      <table class="table table-bordered">
        <thead>
          <tr>
            <th>Client ID</th>
            <th>Reason</th>
            <th>NIDA</th>
            <th>Beneficiary</th>
            <th>Insurance</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($skipped as $skip): ?>
            <tr>
              <td><?= $skip['client']['client_id'] ?></td>
              <td><?= $skip['reason'] ?></td>
              <td><?= $skip['client']['nida'] ?></td>
              <td><?= $skip['client']['beneficiary'] ?></td>
              <td><?= $skip['client']['insurance'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </body>

  </html>
<?php } ?>