<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
session_start();

if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
}

include(__DIR__ . '/link.php');

$period = $_GET['p'] ?? '';
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Facture MMI</title>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
</head>

<body>

    <br>

    <table style="font-size:13px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="4">

        <tr>
            <th colspan="18" bgcolor="#CCCCCC">
                RELEVE DE FACTURES A L'ASSURANCE MALADIE DES MILITAIRES (MMI)
            </th>
        </tr>

        <tr bgcolor="#E5E5E5">
            <th>No</th>
            <th>CODE</th>
            <th>DATE</th>
            <th>FICHE</th>
            <th>AFFILIATION</th>
            <th>ADHERENT</th>
            <th>BENEFICIARY</th>
            <th>CONSULTATION</th>
            <th>LAB</th>
            <th>IMAGING</th>
            <th>HOSPITAL</th>
            <th>ACTS</th>
            <th>AMBULANCE</th>
            <th>CONSUMABLES</th>
            <th>MEDICINES</th>
            <th>TOTAL</th>
            <th>15%</th>
            <th>85%</th>
        </tr>

        <?php

        $query = "
SELECT 
    o.client_id,
    o.date,

    p.patient_id,
    ip.categorie,
    p.serie,
    p.insurance_code,
    p.adherent,
    p.beneficiary,

    SUM(CASE WHEN o.type='consultation' THEN o.quantity*o.unityp ELSE 0 END) AS consultation,
    SUM(CASE WHEN o.type='laboratoire' THEN o.quantity*o.unityp ELSE 0 END) AS lab,
    SUM(CASE WHEN o.type='img' THEN o.quantity*o.unityp ELSE 0 END) AS img,
    SUM(CASE WHEN o.type='hospitalisation' THEN o.quantity*o.unityp ELSE 0 END) AS hosp,
    SUM(CASE WHEN o.type='soins' THEN o.quantity*o.unityp ELSE 0 END) AS acts,
    SUM(CASE WHEN o.type='ambulance' THEN o.quantity*o.unityp ELSE 0 END) AS ambu,
    SUM(CASE WHEN o.type='consommable' THEN o.quantity*o.unityp ELSE 0 END) AS conso,
    SUM(CASE WHEN o.type='med' THEN o.quantity*o.unityp ELSE 0 END) AS med

FROM orders o
JOIN patients p ON o.client_id = p.patient_id
JOIN insurance_patients ip ON p.insurance_id = ip.id
JOIN insurances i ON ip.insu_id = i.id

WHERE 
    o.period = ?
    AND o.insured = 1
    AND o.deleted = 0
    AND i.insurance = 'MMI'

GROUP BY o.client_id, o.date
ORDER BY o.date ASC
";

        $stmt = $link->prepare($query);
        $stmt->bind_param("s", $period);
        $stmt->execute();
        $result = $stmt->get_result();

        /* TOTALS */
        $i = 0;
        $gtcons = $gtlab = $gtimg = $gthosp = 0;
        $gtacts = $gtambu = $gtconso = $gtmed = 0;
        $ggt = $gass = $gass1 = 0;

        while ($row = $result->fetch_assoc()) {

            $i++;

            $tcons = $row['consultation'];
            $tlab  = $row['lab'];
            $timg  = $row['img'];
            $thosp = $row['hosp'];
            $tacts = $row['acts'];
            $tambu = $row['ambu'];
            $tconso = $row['conso'];
            $tmed  = $row['med'];

            $gt = $tcons + $tlab + $timg + $thosp + $tacts + $tambu + $tconso + $tmed;

            $ass1 = $gt * 15 / 100;
            $ass = $gt * 85 / 100;

            if ($row['categorie'] > 0) {
                $assurance = 100 - $row['categorie'];
                $ass = $gt * $assurance / 100;
            }

            /* accumulate totals */
            $gtcons += $tcons;
            $gtlab  += $tlab;
            $gtimg  += $timg;
            $gthosp += $thosp;
            $gtacts += $tacts;
            $gtambu += $tambu;
            $gtconso += $tconso;
            $gtmed  += $tmed;
            $ggt    += $gt;
            $gass   += $ass;
            $gass1  += $ass1;

            echo "<tr>
    <td>$i</td>
    <td>{$row['client_id']}</td>
    <td>{$row['date']}</td>
    <td>{$row['serie']}</td>
    <td>{$row['insurance_code']}</td>
    <td>{$row['adherent']}</td>
    <td>{$row['beneficiary']}</td>

    <td>" . number_format($tcons, 2) . "</td>
    <td>" . number_format($tlab, 2) . "</td>
    <td>" . number_format($timg, 2) . "</td>
    <td>" . number_format($thosp, 2) . "</td>
    <td>" . number_format($tacts, 2) . "</td>
    <td>" . number_format($tambu, 2) . "</td>
    <td>" . number_format($tconso, 2) . "</td>
    <td>" . number_format($tmed, 2) . "</td>

    <td><strong>" . number_format($gt, 2) . "</strong></td>
    <td>" . number_format($ass1, 2) . "</td>
    <td>" . number_format($ass, 2) . "</td>
</tr>";
        }
        ?>

        <tr bgcolor="#CCCCCC">
            <td><strong>TOTAL</strong></td>
            <td colspan="6"></td>

            <td><?= number_format($gtcons, 2) ?></td>
            <td><?= number_format($gtlab, 2) ?></td>
            <td><?= number_format($gtimg, 2) ?></td>
            <td><?= number_format($gthosp, 2) ?></td>
            <td><?= number_format($gtacts, 2) ?></td>
            <td><?= number_format($gtambu, 2) ?></td>
            <td><?= number_format($gtconso, 2) ?></td>
            <td><?= number_format($gtmed, 2) ?></td>

            <td><strong><?= number_format($ggt, 2) ?></strong></td>
            <td><?= number_format($gass1, 2) ?></td>
            <td><?= number_format($gass, 2) ?></td>
        </tr>

    </table>

</body>

</html>