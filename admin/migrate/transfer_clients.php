<?php
include_once __DIR__.'/../../link2.php';

$db = new Database();
$conn = $db->connect();

// Get records from the view with transfered = 0
$sql = "SELECT * FROM clients_with_insurance_mapping WHERE transfered = 0";
$stmt = $conn->prepare($sql);
$stmt->execute();
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$inserted = [];
$skipped = [];

foreach ($records as $row) {
    $client_id = $row['client_id'];

    // Check if this client_id already exists
    $stmtCheck = $conn->prepare("SELECT * FROM patients WHERE client_id = :client_id");
    $stmtCheck->execute([':client_id' => $client_id]);
    $existing = $stmtCheck->fetch(PDO::FETCH_ASSOC);

    $isSame = $existing && (
        $existing['beneficiary'] == $row['beneficiary'] &&
        $existing['chef'] == $row['chef'] &&
        $existing['age'] == $row['age'] &&
        $existing['sex'] == ($row['sex'] === 'M' ? 1 : 2) &&
        $existing['tel'] == $row['tel'] &&
        $existing['nida'] == $row['nida']
    );

    // Generate temporary NIDA if it's '0' or empty
    $nida = trim($row['nida']);
    if ($nida === '0' || $nida === '') {
        $datetimePart = date("ymdHi");
        $stmtMax = $conn->query("SELECT MAX(patient_id) AS last_id FROM patients");
        $lastRow = $stmtMax->fetch(PDO::FETCH_ASSOC);
        $lastId = $lastRow['last_id'] ?? 0;
        $nextId = $lastId + 1;
        $idPart = str_pad($nextId, 4, "0", STR_PAD_LEFT);
        $nida = "TP" . $datetimePart . $idPart;
    } else {
        // Check for duplicates using NIDA if longer than 16
        if (strlen($nida) >= 16) {
            $stmtNida = $conn->prepare("SELECT * FROM patients WHERE nida = :nida");
            $stmtNida->execute([':nida' => $nida]);
            if ($stmtNida->rowCount() > 0) {
                $skipped[] = ["reason" => "Duplicate NIDA", "client" => $row];
                continue;
            }
        }
    }

    // Check if serie already exists
    if (!empty($row['serie'])) {
        $stmtSerie = $conn->prepare("SELECT * FROM patients WHERE serie = :serie");
        $stmtSerie->execute([':serie' => $row['serie']]);
        if ($stmtSerie->rowCount() > 0) {
            $skipped[] = ["reason" => "Duplicate Serie", "client" => $row];
            continue;
        }
    }

    // If same, skip
    if ($isSame) {
        $skipped[] = ["reason" => "Same data", "client" => $row];
    } else {
        // Insert into patients
        $insert = $conn->prepare("INSERT INTO patients (
            client_id, district, section, sector, cellule, village, nida, famille,
            insurance_code, insurance_id, department_aff, beneficiary, chef,
            age, sex, tel, num_affiliation, serie, adherent, disability, prisoner
        ) VALUES (
            :client_id, :district, :section, :sector, :cellule, :village, :nida, :famille,
            :insurance_code, :insurance_id, :department_aff, :beneficiary, :chef,
            :age, :sex, :tel, :num_affiliation, :serie, :adherent, :disability, :prisoner
        )");

        $insert->execute([
            ':client_id' => $client_id,
            ':district' => (int)$row['district'],
            ':section' => 0,
            ':sector' => (int)$row['sector'],
            ':cellule' => 0,
            ':village' => 0,
            ':nida' => $nida,
            ':famille' => $row['famille'],
            ':insurance_code' => ($row['insurance'] != 'MUSA' ? $row['insurance_code'] : null),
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

        $inserted[] = $row;
    }

    // Update transfered to 1
    $update = $conn->prepare("UPDATE clients SET transfered = 1 WHERE client_id = :client_id");
    $update->execute([':client_id' => $client_id]);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Patient Transfer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container py-4">
    <h2>✅ Transfer Summary</h2>
    <div class="alert alert-success">Inserted Patients: <?= count($inserted) ?></div>
    <div class="alert alert-warning">Skipped Patients: <?= count($skipped) ?></div>

    <?php if (!empty($skipped)): ?>
        <h4>🟡 Skipped Clients</h4>
        <table class="table table-bordered table-sm">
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
