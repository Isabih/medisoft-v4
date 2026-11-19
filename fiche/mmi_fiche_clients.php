<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
include('../link.php');

$client_id = $_GET['client_id'];
$date = $_GET['date'];
$insurance = 'MMI';

// Get client data
$client = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM clients WHERE client_id = '$client_id'"));
$district_name = '';
if ($client && isset($client['district'])) {
    $district_result = mysqli_fetch_assoc(mysqli_query($link, "SELECT distrname FROM district WHERE distrcode = '{$client['district']}'"));
    $district_name = $district_result['distrname'] ?? '';
}

// Generate form number based on client_id and date
$formNumber = str_pad($client_id, 6, '0', STR_PAD_LEFT);

$services = ['Consultation' => [], 'Examen' => [], 'Médicaments' => [], 'Hospitalisation' => [], 'Autres' => []];
$total_cost = 0;

// Build date condition
$date_condition = '';
if ($date) {
    $date_condition = " AND DATE(o.date) = '$date'";
}

$address = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM address LIMIT 1"));

// CONSULTATION
$consult_q = mysqli_query($link, "SELECT o.*, a.act FROM orders o 
    LEFT JOIN acts a ON o.item = a.act_id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'Consultation'$date_condition");
while ($row = mysqli_fetch_assoc($consult_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $services['Consultation'][] = ['desc' => $row['act'] ?? $row['item'], 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

// EXAMEN
$exam_q = mysqli_query($link, "SELECT o.*, a.act FROM orders o 
    LEFT JOIN acts a ON o.item = a.act_id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'laboratoire'$date_condition");
while ($row = mysqli_fetch_assoc($exam_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $services['Examen'][] = ['desc' => $row['act'] ?? $row['item'], 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

// MÉDICAMENTS
$med_q = mysqli_query($link, "SELECT o.*, p.description FROM orders o 
    LEFT JOIN products p ON o.item = p.prod_id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'med'$date_condition");
while ($row = mysqli_fetch_assoc($med_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $services['Médicaments'][] = ['desc' => $row['description'] ?? $row['item'], 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

// HOSPITALISATION
$hosp_q = mysqli_query($link, "SELECT o.*, a.act FROM orders o 
    LEFT JOIN acts a ON o.item = a.act_id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'hospitalisation'$date_condition");
while ($row = mysqli_fetch_assoc($hosp_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $services['Hospitalisation'][] = ['desc' => $row['act'] ?? $row['item'], 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

// AUTRES
// AUTRES - SOINS
$soins_q = mysqli_query($link, "SELECT o.*, a.act FROM orders o 
    LEFT JOIN acts a ON o.item = a.act_id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'soins'$date_condition");
while ($row = mysqli_fetch_assoc($soins_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $desc = $row['act'] ?? $row['item'];
    $services['Autres'][] = ['desc' => $desc, 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

// AUTRES - CONSOMMABLE
$cons_q = mysqli_query($link, "SELECT o.*, c.name_consommable FROM orders o 
    LEFT JOIN consommables c ON o.item = c.id 
    WHERE o.client_id = '$client_id' AND o.insured = 1 AND o.type = 'consommable'$date_condition");
while ($row = mysqli_fetch_assoc($cons_q)) {
    $cost = $row['quantity'] * $row['unityp'];
    $desc = $row['name_consommable'] ?? $row['item'];
    $services['Autres'][] = ['desc' => $desc, 'cost' => $cost, 'qty' => $row['quantity'], 'unit_price' => $row['unityp']];
    $total_cost += $cost;
}

$medic_info = mysqli_fetch_assoc(mysqli_query($link, "
    SELECT u.fullname, u.signature 
    FROM diag_client d 
    JOIN users u ON u.fullname = d.user 
    WHERE d.client_id = '$client_id' 
    LIMIT 1
"));

// Fetch beneficiary signature from `signature` table
$beneficiary_signature = '';
$beneficiary_result = mysqli_fetch_assoc(mysqli_query($link, "SELECT signature FROM signatures WHERE client_id = '$client_id' LIMIT 1"));
if ($beneficiary_result && isset($beneficiary_result['signature'])) {
    $beneficiary_signature = $beneficiary_result['signature'];
}

// Fetch titulaire signature from `users` where post = 'titulaire'
$titulaire_signature = '';
$titulaire_info = mysqli_fetch_assoc(mysqli_query($link, "SELECT fullname, signature FROM users WHERE post = 'titulaire' LIMIT 1"));
if ($titulaire_info && isset($titulaire_info['signature'])) {
    $titulaire_signature = $titulaire_info['signature'];
}

$signature_raw = $medic_info['signature'] ?? '';
$signature_data = '';

function extract_base64_signature($raw_signature)
{
    if (!empty($raw_signature)) {
        $parts = explode('=', $raw_signature);
        $data = $parts[1] ?? '';
        $data = explode('&', $data)[0] ?? '';
        return $data;
    }
    return '';
}

// Now call the function to extract each image
$medic_signature_img = extract_base64_signature($signature_raw);
$beneficiary_signature_img = extract_base64_signature($beneficiary_signature);
$titulaire_signature_img = extract_base64_signature($titulaire_signature);



$adherent_share = $total_cost * 0.15;
$rssb_share = $total_cost * 0.85;
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>MMI Invoice</title>
    <link rel="stylesheet" href="fishe_Test2.css">
</head>

<body>

    <div class="invoice-container">
        <div class="header-container">
            <div class="logo">
                <img src="img/mmi_logo.png" alt="MMI Logo" style="height: 60px; width: 60px;">
            </div>
            <div class="header">
                <h1>MILITARY MEDICAL INSURANCE (MMI)</h1>
                <div class="contact-info">
                    B.P. 6219 Kigali, Rwanda<br>
                </div>
                <div class="invoice-number">
                    FEUILLE DE PRISE EN CHARGE N°<?php echo $formNumber; ?>
                </div>
            </div>
        </div>


        <?php if ($date): ?>
            <div class="date-filter-info">
                <strong>Filtered by Order Date:</strong> <?= htmlspecialchars($date) ?>
            </div>
        <?php endif; ?>

        <div class="patient-info">
            <div class="info-group">
                <div class="compact-row">
                    <span class="label">RÉGION SANITAIRE:</span>
                    <span class="value"><?= $address['province'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">DISTRICT DE SANTÉ:</span>
                    <span class="value"><?= $address['district'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">FORMATION SANITAIRE:</span>
                    <span class="value"><?= $address['hc'] ?? '' ?></span>
                </div>
            </div>

            <div class="info-group">
                <div class="compact-row">
                    <span class="label">N° d'Affiliation:</span>
                    <span class="value"><?= $client['num_affiliation'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">N° Matricule:</span>
                    <span class="value"><?= $client['serie'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">N° de Carte ID:</span>
                    <span class="value"><?= $client['nida'] ?? '' ?></span>
                </div>
            </div>

            <div class="info-group">
                <div class="compact-row">
                    <span class="label">Tél:</span>
                    <span class="value"><?= $client['tel'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">Nom Adhérent:</span>
                    <span class="value"><?= $client['adherent'] ?? '' ?></span>
                </div>
                <div class="compact-row">
                    <span class="label">Département:</span>
                    <span class="value"><?= $client['department_aff'] ?? '' ?></span>
                </div>
            </div>
        </div>

        <div class="compact-row">
            <span class="label">Lieu d'Affectation:</span>
            <span class="value"><?= $district_name ?></span>
        </div>

        <div class="beneficiary-row">
            <div class="compact-row">
                <span class="label">Nom du Bénéficiaire:</span>
                <span class="value"><?= $client['beneficiary'] ?? '' ?></span>
            </div>
            <div style="display: flex; gap: 20px; margin-top: 5px;">
                <div class="compact-row" style="flex: 1;">
                    <span class="label">Age:</span>
                    <span class="value"><?= $client['age'] ?? '' ?></span>
                </div>
                <div class="compact-row" style="flex: 1;">
                    <span class="label">Sexe:</span>
                    <span class="value"><?= $client['sex'] ?? '' ?></span>
                </div>
            </div>
        </div>

        <table class="services-table">
            <tr>
                <th style="width: 20%;">Date</th>
                <th style="width: 60%;">Libellé (actes)</th>
                <th style="width: 20%;">Coût (RWF)</th>
            </tr>

            <!-- Consultation -->
            <tr>
                <td><strong>Consultation</strong></td>
                <td>
                    <?php
                    if (!empty($services['Consultation'])) {
                        $count = 1;
                        foreach ($services['Consultation'] as $item) {
                            echo '<div class="service-item">';
                            echo '<span class="item-count">' . $count . '.</span>';
                            echo htmlspecialchars($item['desc']);
                            echo '<span class="item-price">(' . number_format($item['cost'], 2) . ' RWF)</span>';
                            echo '</div>';
                            $count++;
                        }
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 50) . '</span>';
                    }
                    ?>
                </td>
                <td class="cost-cell">
                    <?php
                    if (!empty($services['Consultation'])) {
                        $sum = array_sum(array_column($services['Consultation'], 'cost'));
                        echo number_format($sum, 2);
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 15) . '</span>';
                    }
                    ?>
                </td>
            </tr>

            <!-- Examen -->
            <tr>
                <td><strong>Examen</strong></td>
                <td>
                    <?php
                    if (!empty($services['Examen'])) {
                        $count = 1;
                        foreach ($services['Examen'] as $item) {
                            echo '<div class="service-item">';
                            echo '<span class="item-count">' . $count . '.</span>';
                            echo htmlspecialchars($item['desc']);
                            echo '<span class="item-price">(' . number_format($item['cost'], 2) . ' RWF)</span>';
                            echo '</div>';
                            $count++;
                        }
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 50) . '</span>';
                    }
                    ?>
                </td>
                <td class="cost-cell">
                    <?php
                    if (!empty($services['Examen'])) {
                        $sum = array_sum(array_column($services['Examen'], 'cost'));
                        echo number_format($sum, 2);
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 15) . '</span>';
                    }
                    ?>
                </td>
            </tr>

            <!-- Médicaments -->
            <tr>
                <td><strong>Médicaments</strong></td>
                <td>
                    <?php
                    if (!empty($services['Médicaments'])) {
                        $count = 1;
                        foreach ($services['Médicaments'] as $item) {
                            echo '<div class="service-item">';
                            echo '<span class="item-count">' . $count . '.</span>';
                            echo htmlspecialchars($item['desc']);
                            echo '<span class="item-price">(' . number_format($item['cost'], 2) . ' RWF)</span>';
                            echo '</div>';
                            $count++;
                        }
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 50) . '</span>';
                    }
                    ?>
                </td>
                <td class="cost-cell">
                    <?php
                    if (!empty($services['Médicaments'])) {
                        $sum = array_sum(array_column($services['Médicaments'], 'cost'));
                        echo number_format($sum, 2);
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 15) . '</span>';
                    }
                    ?>
                </td>
            </tr>

            <!-- Hospitalisation -->
            <tr>
                <td><strong>Hospitalisation<br><small>(Nombre de jours)</small></strong></td>
                <td>
                    <?php
                    if (!empty($services['Hospitalisation'])) {
                        $count = 1;
                        foreach ($services['Hospitalisation'] as $item) {
                            echo '<div class="service-item">';
                            echo '<span class="item-count">' . $count . '.</span>';
                            echo htmlspecialchars($item['desc']);
                            echo '<span class="item-price">(' . number_format($item['cost'], 2) . ' RWF)</span>';
                            echo '</div>';
                            $count++;
                        }
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 50) . '</span>';
                    }
                    ?>
                </td>
                <td class="cost-cell">
                    <?php
                    if (!empty($services['Hospitalisation'])) {
                        $sum = array_sum(array_column($services['Hospitalisation'], 'cost'));
                        echo number_format($sum, 2);
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 15) . '</span>';
                    }
                    ?>
                </td>
            </tr>

            <!-- Autres -->
            <tr>
                <td><strong>Autres<br><small>(Spécifier)</small></strong></td>
                <td>
                    <?php
                    if (!empty($services['Autres'])) {
                        $count = 1;
                        foreach ($services['Autres'] as $item) {
                            echo '<div class="service-item">';
                            echo '<span class="item-count">' . $count . '.</span>';
                            echo htmlspecialchars($item['desc']);
                            echo '<span class="item-price">(' . number_format($item['cost'], 2) . ' RWF)</span>';
                            echo '</div>';
                            $count++;
                        }
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 50) . '</span>';
                    }
                    ?>
                </td>
                <td class="cost-cell">
                    <?php
                    if (!empty($services['Autres'])) {
                        $sum = array_sum(array_column($services['Autres'], 'cost'));
                        echo number_format($sum, 2);
                    } else {
                        echo '<span class="empty-dots">' . str_repeat('.', 15) . '</span>';
                    }
                    ?>
                </td>
            </tr>

            <!-- Total rows -->
            <tr class="total-row">
                <td colspan="2"><strong>TOTAL (100%)</strong></td>
                <td class="cost-cell"><?= number_format($total_cost, 2) ?></td>
            </tr>
            <tr class="adherent-row">
                <td colspan="2"><strong>ADHERENT (15%)</strong></td>
                <td class="cost-cell"><?= number_format($adherent_share, 2) ?></td>
            </tr>
            <tr class="rssb-row">
                <td colspan="2"><strong>RSSB (85%)</strong></td>
                <td class="cost-cell"><?= number_format($rssb_share, 2) ?></td>
            </tr>
        </table>







     <div style="display: flex; gap: 15px; margin-top: 10px; flex-wrap: wrap;">
    <!-- Date Info -->
    <div class="compact-row" style="flex: 1; min-width: 200px;">
        <span class="label">Date:</span>
        <span class="value"><?= $date ?: date('d/m/Y') ?></span>
    </div>
</div>

<!-- Signature Section -->
<div class="signature-section">
    <div class="signature-box">
        <strong>Sign bénéficiaire<br>ou du donnant droit</strong><br>
        <img src="<?= $beneficiary_signature_img ?>" alt="Signature Bénéficiaire">
    </div>

    <div class="signature-box">
        <strong>Nom, Cachet Signature du prestataire</strong><br>
        <img src="<?= $medic_signature_img ?>" alt="Signature Médecin">
    </div>

    <div class="signature-box">
        <strong>Cachet de la FOSA</strong><br><br>
        <div style="text-align: right; margin-top: 30px;"><strong>VISA MMI</strong></div>
    </div>
</div>


</body>

</html>