<?php
error_reporting(1|0);
// ini_set('display_errors', 1);
include('../link.php');

// -------------------- INPUTS --------------------
$client_id = $_GET['client_id'] ?? null;
$date      = $_GET['date']      ?? null;
$insurance = 'RSSB'; // unchanged

if ($client_id === '') {
  die('Missing client_id');
}

// -------------------- PATIENT / DISTRICT --------------------
// Use new `patients` table (client_id is present there)
$client = mysqli_fetch_assoc(mysqli_query(
  $link,
  "SELECT * FROM patients WHERE patient_id = '" . mysqli_real_escape_string($link, $client_id) . "' LIMIT 1"
));


$district_name = '';
if ($client && isset($client['district'])) {
  $district_q = sprintf(
    "SELECT distrname FROM district WHERE distrcode = '%s' LIMIT 1",
    mysqli_real_escape_string($link, $client['district'])
  );
  $district_result = mysqli_fetch_assoc(mysqli_query($link, $district_q));
  $district_name   = $district_result['distrname'] ?? '';
}

// -------------------- FORM NUMBER --------------------
$formNumber = str_pad($client_id, 6, '0', STR_PAD_LEFT);

// -------------------- BUCKETS / TOTALS --------------------
$services   = [
  'Consultation'     => [],
  'Examen'           => [],
  'Médicaments'      => [],
  'Hospitalisation'  => [],
  'Autres'           => [],
];
$total_cost = 0;

// -------------------- DATE CONDITION --------------------
$date_condition = '';
if (!empty($date)) {
  $date_esc      = mysqli_real_escape_string($link, $date);
  $date_condition = " AND DATE(o.date) = '$date_esc'";
}

// -------------------- ADDRESS --------------------
$address = mysqli_fetch_assoc(mysqli_query($link, "SELECT * FROM address LIMIT 1"));

// Common filter for orders
$client_esc = mysqli_real_escape_string($link, $client_id);
$base_where = "o.client_id = '$client_esc' AND o.insured = 1 AND o.deleted = 0";

// -------------------- CONSULTATION --------------------
// Join `acts` by casting because orders.item is varchar, acts.act_id is int
$consult_sql = "SELECT o.*, a.act
  FROM orders o
  LEFT JOIN acts a ON CAST(o.item AS UNSIGNED) = a.act_id
  WHERE $base_where AND o.type = 'Consultation' $date_condition
";
// echo $consult_sql;
$consult_q = mysqli_query($link, $consult_sql);
while ($row = mysqli_fetch_assoc($consult_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['act'] ?? $row['item'];
  $services['Consultation'][] = [
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// -------------------- EXAMEN (Laboratoire) --------------------
$exam_sql = " SELECT o.*, a.act
  FROM orders o
  LEFT JOIN acts a ON CAST(o.item AS UNSIGNED) = a.act_id
  WHERE $base_where AND o.type = 'laboratoire' $date_condition
";
$exam_q = mysqli_query($link, $exam_sql);
while ($row = mysqli_fetch_assoc($exam_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['act'] ?? $row['item'];
  $services['Examen'][] = [
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// -------------------- MÉDICAMENTS --------------------
// Join `products` by casting to match orders.item (varchar) -> products.prod_id (int)
$med_sql = " SELECT o.*, p.description, p.prod_id
    FROM orders o
    LEFT JOIN products p ON CAST(o.item AS UNSIGNED) = p.prod_id
    WHERE $base_where AND o.type = 'med' $date_condition
";
$med_q = mysqli_query($link, $med_sql);
while ($row = mysqli_fetch_assoc($med_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['description'] ?? $row['item'];
  $pid = $row['prod_id'];
  $services['Médicaments'][] = [
    'pid'         => $pid,
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// Get posologie for the specific order_id
							// $pos = "SELECT posologie,deleted FROM posologies WHERE order_id = $order_id AND deleted=0 LIMIT 1";							

// -------------------- HOSPITALISATION --------------------
$hosp_sql = " SELECT o.*, a.act
    FROM orders o
    LEFT JOIN acts a ON CAST(o.item AS UNSIGNED) = a.act_id
    WHERE $base_where AND o.type = 'hospitalisation' $date_condition
";
$hosp_q = mysqli_query($link, $hosp_sql);
while ($row = mysqli_fetch_assoc($hosp_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['act'] ?? $row['item'];
  $services['Hospitalisation'][] = [
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// -------------------- AUTRES -> SOINS (acts) --------------------
$soins_sql = " SELECT o.*, a.act
    FROM orders o
    LEFT JOIN acts a ON CAST(o.item AS UNSIGNED) = a.act_id
    WHERE $base_where AND o.type = 'soins' $date_condition
";
$soins_q = mysqli_query($link, $soins_sql);
while ($row = mysqli_fetch_assoc($soins_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['act'] ?? $row['item'];
  $services['Autres'][] = [
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// -------------------- AUTRES -> CONSOMMABLE (consommables) --------------------
$cons_sql = " SELECT o.*, c.name_consommable
    FROM orders o
    LEFT JOIN consommables c ON CAST(o.item AS UNSIGNED) = c.id
    WHERE $base_where AND o.type = 'consommable' $date_condition
";
$cons_q = mysqli_query($link, $cons_sql);
while ($row = mysqli_fetch_assoc($cons_q)) {
  $cost = ((float)$row['quantity']) * ((float)$row['unityp']);
  $desc = $row['name_consommable'] ?? $row['item'];
  $services['Autres'][] = [
    'desc'        => $desc,
    'cost'        => $cost,
    'qty'         => (int)$row['quantity'],
    'unit_price'  => (float)$row['unityp'],
  ];
  $total_cost += $cost;
}

// -------------------- OPTIONAL: POSOLOGIES FOR MÉDICAMENTS --------------------
// If you want to attach dosage info to meds lines (same date/client), uncomment this block.
/*
$poso_sql = "
    SELECT p.*
    FROM posologies p
    WHERE p.client_id = '".mysqli_real_escape_string($link, $client_id)."'
      AND p.deleted = 0
" . (!empty($date) ? " AND DATE(p.date) = '".mysqli_real_escape_string($link, $date)."'" : "") . "
";
$poso_q = mysqli_query($link, $poso_sql);
$posologies_by_item = [];
while ($pos = mysqli_fetch_assoc($poso_q)) {
    $key = (string)$pos['item']; // posologies.item = orders.item (varchar)
    $posologies_by_item[$key][] = [
        'posologie' => $pos['posologie'],
        'duration'  => $pos['duration'],
    ];
}
// You can then loop $services['Médicaments'] and append posology info by matching 'desc' or item id.
*/

// -------------------- MEDIC / SIGNATURES --------------------
$medic_info = mysqli_fetch_assoc(mysqli_query($link, " SELECT u.fullname, u.signature
    FROM diag_client d
    JOIN users u ON u.id = d.user
    WHERE d.client_id = $client_id AND d.date = '$date'
    LIMIT 1
"));

$beneficiary_signature = '';
$beneficiary_result = mysqli_fetch_assoc(mysqli_query(
  $link,
  "SELECT signature FROM signatures WHERE client_id = '" . mysqli_real_escape_string($link, $client_id) . "' LIMIT 1"
));
if ($beneficiary_result && isset($beneficiary_result['signature'])) {
  $beneficiary_signature = $beneficiary_result['signature'];
}

$titulaire_signature = '';
$titulaire_info = mysqli_fetch_assoc(mysqli_query(
  $link,
  "SELECT fullname, signature FROM users WHERE post = 'titulaire' LIMIT 1"
));
if ($titulaire_info && isset($titulaire_info['signature'])) {
  $titulaire_signature = $titulaire_info['signature'];
}

function extract_base64_signature($raw_signature)
{
  if (!empty($raw_signature)) {
    $parts = explode('=', $raw_signature);
    $data  = $parts[1] ?? '';
    $data  = explode('&', $data)[0] ?? '';
    return $data;
  }
  return '';
}

$signature_raw             = $medic_info['signature'] ?? '';
$medic_signature_img       = extract_base64_signature($signature_raw);
$beneficiary_signature_img = extract_base64_signature($beneficiary_signature);
$titulaire_signature_img   = extract_base64_signature($titulaire_signature);

// -------------------- SHARES (default 85/15; try insurance if available) --------------------
$adherent_share = 0.15 * $total_cost;
$rssb_share     = 0.85 * $total_cost;

// If you store coverage % in insurance_patients by insu_id & some patient category,
// you can auto-derive it here when available.
if (!empty($client['insurance_id'])) {
  $insu_id_esc = 2;//(int)$client['insurance_id'];
  // If you have a category on patient, use it; otherwise pick the max percentage for that insurer.
  $cov_q = mysqli_query($link, " SELECT percentage
        FROM insurance_patients
        WHERE insu_id = $insu_id_esc
        ORDER BY percentage DESC
        LIMIT 1
    ");
  if ($cov = mysqli_fetch_assoc($cov_q)) {
    $pct = max(0, min(100, (int)$cov['percentage']));
    $insurer_share = ($pct / 100.0) * $total_cost;
    $patient_share = $total_cost - $insurer_share;
    $rssb_share    = $insurer_share;
    $adherent_share = $patient_share;
  }
}

// -------------------- READY FOR RENDER --------------------
// $services     -> buckets with lines
// $total_cost   -> total
// $adherent_share, $rssb_share
// $address, $formNumber, $district_name, $client (from patients)

?>


<!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <title>RSSB Invoice</title>
  <link rel="stylesheet" href="rssb.css">
	<link rel="shortcut icon" href="img//favicon.ico" type="image/x-icon" />
</head>

<body>

  <div class="invoice-container">
    <div class="header">
      <h1>RWANDA SOCIAL SECURITY BOARD (RSSB)</h1>
      <div class="contact-info">
        Tel: +250 252 598400 | Fax: +250 252 584445
      </div>
      <div class="invoice-number">
       <h1> FACTURE POUR SOINS DE SANTÉ N°: <?php echo $client_id; ?> </h1>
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
          <span class="value"><?= $client['insurance_code'] ?? '' ?></span>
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
          <!-- <span class="value"><?= $client['department_aff'] ?? '' ?></span> -->
        </div>
      </div>
    </div>

    <div class="compact-row">
      <span class="label">Lieu d'Affectation:</span>
      <span class="value"><?= $client['famille'] ?? '' ?></span>
      <!-- <span class="value"><?= $district_name ?></span> -->
    <!-- </div> -->
     
     <!-- MALADIE NATURELLE -->
<th class="align-right"> MALADIE N.:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;<b>&#10004;</b>'; ?> </th>
							</tr>
						</table>

            <!-- MALADIE PROFFESSIONNELLE -->
            <th class="align-right"> &nbsp;&nbsp;MALADIE P.:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

            <!-- ACCIDENT DE TRAVAIL -->
<th class="align-right"> &nbsp;&nbsp;ACCIDENT DE T.:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

            <!-- ACCIDENT DE CIRCULATION -->
<th class="align-right"> &nbsp;&nbsp;ACCIDENT DE C.:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

            <!-- AUTRE -->
<th class="align-right">&nbsp;&nbsp; AUTRE:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

</div>
    <div class="beneficiary-row">
      <div class="compact-row">
        <span class="label">Nom du Bénéficiaire:</span>
        <span class="value"><?= $client['beneficiary'] ?? '' ?></span>

        <!-- Adhérent lui-même -->
<th class="align-right">&nbsp;&nbsp; Adhérent lui-même:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

            <!-- Conjoint -->
<th class="align-right">&nbsp;&nbsp; Conjoint:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

            <!-- Enfant -->
<th class="align-right">&nbsp;&nbsp; Enfant:</th>
    <table class="mt-1 ml-1" style="border-collapse: collapse; border: 1px solid black;"">
							<tr>
								<th style="width:15px;"> <?php echo '&nbsp;'; ?> </th>
							</tr>
						</table>

      </div>
      <div style="display: flex; gap: 20px; margin-top: 5px;">
        <div class="compact-row" style="flex: 1;">
          <span class="label">Age:</span>
          <span class="value"><?= $client['age'] ?? '' ?></span>
        </div>
        <div class="compact-row" style="flex: 1;">
          <span class="label">Sexe:</span>
          <span class="value"><?= $sex = $client['sex'] == 1 ? 'MALE' : 'FEMALE' ?></span>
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
              echo '(Unit: '. number_format($item['unit_price'],2) .'Rwf x' .$item['qty'].')';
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
              
              echo '(Unit: '. number_format($item['unit_price'],2) .'Rwf x' .$item['qty'].')';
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
              $pidd = $item['pid'];
              echo '<div class="service-item">';
              echo '<span class="item-count">' . $count . '.</span>';
              echo htmlspecialchars($item['desc']);
              // Output medicine and its posologie
							// echo '<b>&nbsp;' . '-' . htmlspecialchars($itm) . '</b>';
							// echo '(<font color="green">' . htmlspecialchars($posol) . '</font>)</b>';
							echo '(<font color="green">';
                $pos = "SELECT posologies.posologie,orders.order_id FROM posologies,orders WHERE orders.order_id = posologies.order_id AND orders.deleted=0 AND orders.client_id=$client_id AND orders.item=$pidd";
                $retval1 = mysqli_query($link, $pos);
                $posol = '';

                if ($retval1 && mysqli_num_rows($retval1) > 0) {
                  $rowp = mysqli_fetch_assoc($retval1);
                  echo $posol = $rowp['posologie'];
                }
              echo '</font>)</b>';
					
              echo '&nbsp;(Unit: '. number_format($item['unit_price'],2) .'Rwf x' .$item['qty'].')';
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
              
              echo '(Unit: '. number_format($item['unit_price'],2) .'Rwf x' .$item['qty'].')';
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
              
              echo '(Unit: '. number_format($item['unit_price'],2) .'Rwf x' .$item['qty'].')';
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
        <td class="cost-cell"><?= number_format($total_cost * 0.15, 2) ?></td>
      </tr>
      <tr class="rssb-row">
        <td colspan="2"><strong>RSSB (85%)</strong></td>
        <td class="cost-cell"><?= number_format($total_cost * 0.85, 2) ?></td>
      </tr>
    </table>

    <div style="display: flex; gap: 15px; margin-top: 10px; flex-wrap: wrap;">
      <div class="signature-section">
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
          <div class="compact-row" style="flex: 1; min-width: 200px;">
            <span class="label">Date:</span>
            <span class="value"><?= $date ?: date('d/m/Y') ?></span>
          </div>
        </div>

        <div style="display: flex; gap: 15px; margin-top: 20px; flex-wrap: wrap;">

        <!-- Beneficiary Signature -->
          <div class="signature-section" style="flex: 1; min-width: 180px;">
            <span class="label">Bénéficiaire:</span><br>
            <span class="value"><?= $client['beneficiary'] ?? '' ?></span><br>
            <!-- <span class="value"><?= $client['beneficiary'] ?? '' ?></span> -->
            <?php if (!empty($beneficiary_signature_img)): ?>
              <img src="<?= $beneficiary_signature_img ?>" alt="Bénéficiaire Signature" style="height: 60px;">
            <?php endif; ?>
          </div>

          <!-- Doctor Signature -->
          <div class="signature-section" style="flex: 1; min-width: 150px;">
            <span class="label">Médecin:</span><br>
            <strong><?= $medic_info['fullname'] ?? '' ?></strong><br>
            <?php if (!empty($medic_signature_img)): ?>
              <img src="<?= $medic_signature_img ?>" alt="Médecin Signature" style="height: 60px;">
            <?php endif; ?>

          </div>

          <!-- Titulaire Signature -->
          <div class="signature-section" style="flex: 1; min-width: 160px;">
            <span class="label">Titulaire:</span><br>
            <strong><?= $titulaire_info['fullname'] ?? '' ?></strong><br>
            <?php if (!empty($titulaire_signature_img)): ?>
              <img src="<?= $titulaire_signature_img ?>" alt="Titulaire Signature" style="height: 60px;">
            <?php endif; ?>
          </div>

          <!-- Approbation du district -->
          <div class="signature-section" style="flex: 1; min-width: 160px;">
            <span class="label">Approbation du district:</span><br>
            
          </div>

     </div>
      </div>
    </div>

</body>

</html>
<script type="text/javascript">
window.print();
</script>