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
$hosp_sql = "
    SELECT o.*, a.act
    FROM orders o
    LEFT JOIN acts a 
        ON CAST(o.item AS UNSIGNED) = a.act_id
    WHERE o.client_id = '$client_esc'
      AND o.deleted = 0
      AND TRIM(LOWER(o.type)) = 'hospitalisation'
      $date_condition
";

$hosp_q = mysqli_query($link, $hosp_sql);

if (!$hosp_q) {
    die('Hospitalisation Query Error: ' . mysqli_error($link));
}

while ($row = mysqli_fetch_assoc($hosp_q)) {

    $quantity   = (float)$row['quantity'];
    $unit_price = (float)$row['unityp'];
    $cost       = $quantity * $unit_price;

    $desc = !empty($row['act']) ? $row['act'] : $row['item'];

    $services['Hospitalisation'][] = [
        'desc'       => $desc,
        'cost'       => $cost,
        'qty'        => (int)$quantity,
        'unit_price' => $unit_price,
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
    JOIN users u ON u.fullname = d.user
    WHERE d.client_id = '" . mysqli_real_escape_string($link, $client_id) . "'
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
<title>RSSB Health Invoice</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body{
    background:#f2f2f2;
    font-family: Arial, Helvetica, sans-serif;
}
.a4{
    width:220mm;
    min-height:297mm;
    margin:auto;
    background:#fff;
    padding:20mm;
    border:1px solid #000;
}
.title-center{
    text-align:center;
    font-weight:bold;
}
.dotted{
    border-bottom:1px dotted #000;
    display:inline-block;
    width:100%;
    height:18px;
}
.dotted-inline{
    border-bottom:1px dotted #000;
    display:inline-block;
    min-width:200px;
    height:18px;
}
.small-dotted{
    border-bottom:1px dotted #000;
    display:inline-block;
    min-width:120px;
    height:18px;
}
.checkbox-box{
    width:18px;
    height:18px;
    border:1px solid #000;
    display:inline-block;
}
.table-rssb{
    width:100%;
    border-collapse:collapse;
}
.table-rssb th,
.table-rssb td{
    border:1px solid #000;
    padding:8px;
    vertical-align:top;
}
.table-rssb th{
    text-align:center;
}
.lines{
    border-bottom:1px dotted #000;
    height:18px;
    margin-bottom:4px;
}
.signature-area{
    margin-top:40px;
}
.fetched-data {
    color: #1E90FF; /* Light blue color for database data */
    font-weight: bold;
}
</style>
</head>

<body>
<div class="a4">

<!-- HEADER -->
<div class="row">
    <div class="col-6">
        <strong>RWANDA SOCIAL SECURITY BOARD</strong><br>
        (RSSB)<br>
        Tel: +250 252 598400<br>
        Fax: +250 252 584445
    </div>

    <div class="col-6 text-end">
        Série: N° <strong><?= $client['serie'] ?? '1016729' ?></strong> &nbsp;&nbsp; TP 04<br><br>
        Code Médecin: <span class="small-dotted fetched-data"><?= $medic_info['code'] ?? '' ?></span>
    </div>
</div>

<br>

   <div class="invoice-number" style="text-align:center;">
            <h3>FACTURE POUR SOINS DE SANTE N°  <?php echo $client_id; ?> <span class="line"></span></h3>
        </div>
<br>

<!-- REGION + CHECKBOX SIDE -->
<div class="row">
    <div class="col-7">
        REGION SANITAIRE : <span class="dotted fetched-data"><?= $address['province'] ?? '' ?></span>
        DISTRICT DE SANTE : <span class="dotted fetched-data"><?= $address['district'] ?? '' ?></span>
        FORMATION SANITAIRE : <span class="dotted fetched-data"><?= $address['hc'] ?? '' ?></span>
    </div>

    <div class="col-5">
        <div class="d-flex justify-content-between">
            MALADIE NATURELLE <span class="checkbox-box"><?php echo '&nbsp;<b>&#10004;</b>'; ?></span>
        </div>
        <div class="d-flex justify-content-between">
            MALADIE PROFESSIONNELLE <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>
        </div>
        <div class="d-flex justify-content-between">
            ACCIDENT DE TRAVAIL <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>
        </div>
        <div class="d-flex justify-content-between">
            ACCIDENT DE CIRCULATION <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>
        </div>
        <div class="d-flex justify-content-between">
            AUTRES <span class="checkbox-box"><?= $client['autres'] ? '&#10004;' : '' ?></span>
        </div>
    </div>
</div>

<br>

<!-- CLIENT INFO -->
N° d’Affiliation : <span class="dotted-inline fetched-data"><?= $client['insurance_code'] ?? '' ?></span>
/ Tél. de l’affilié(e) : <span class="dotted-inline fetched-data"><?= $client['tel'] ?? '' ?></span><br>

N° Matricule : <span class="dotted fetched-data"><?= $client['serie'] ?? '' ?></span><br>
Nom et Prénom de l’Adhérent : <span class="dotted fetched-data"><?= $client['adherent'] ?? '' ?></span><br>
N° DE CARTE d’Identité : <span class="dotted fetched-data"><?= $client['nida'] ?? '' ?></span><br>
Département Affectataire : <span class="dotted fetched-data"><?= $client['department_aff'] ?? '' ?></span><br>
Lieu d’affectation : <span class="dotted fetched-data"><?= $client['famille'] ?? '' ?></span><br>

<br>

<!-- BENEFICIARY -->
Nom du Bénéficiaire des soins :  
Adhérent lui-même <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>
Conjoint <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>
Enfant <span class="checkbox-box"><?php echo '&nbsp;'; ?></span>

<br><br>

Nom et Prénom : <span class="dotted fetched-data"><?= $client['beneficiary'] ?? '' ?></span><br>
Age : <span class="small-dotted fetched-data"><?= $client['age'] ?? '' ?></span> / Sexe: M <span class="small-dotted fetched-data"><?= $client['sex'] == 1 ? '✔' : '' ?></span> F <span class="small-dotted fetched-data"><?= $client['sex'] == 0 ? '✔' : '' ?></span>

<br><br>

<div class="title-center">
    DETAILS DES SOINS REÇUS
</div>

<br>

<table class="table-rssb">
<tr>
    <th style="width:15%">DATE</th>
    <th style="width:55%">Libellé (actes)</th>
    <th style="width:30%">Coût (en chiffre)</th>
</tr>

<?php 
$service_categories = ['Consultation','Examen','Médicaments','Hospitalisation','Autres'];
foreach ($service_categories as $category):
?>
<tr>
<td></td>
<td>
<strong><?= $category ?></strong><br>
<?php 
if (!empty($services[$category])): 
    $count = 1;
    foreach ($services[$category] as $item):
?>
<div class="fetched-data">
<?= $count ?>. <?= htmlspecialchars($item['desc']) ?> (Unit: <?= number_format($item['unit_price'],2) ?> Rwf x <?= $item['qty'] ?>) 
<span class="fetched-data"><?= number_format($item['cost'],2) ?> RWF</span>
</div>
<?php 
    $count++;
    endforeach;
else: 
    echo '<span class="fetched-data">' . str_repeat('.', 50) . '</span>';
endif; 
?>
</td>
<td class="fetched-data">
<?= !empty($services[$category]) ? number_format(array_sum(array_column($services[$category],'cost')),2) : str_repeat('.',15) ?>
</td>
</tr>
<?php endforeach; ?>

<tr>
<td colspan="2" class="text-end">
TOTAL 100% : <span class="fetched-data"><?= number_format($total_cost,2) ?></span><br>
ADHERENT 15% : <span class="fetched-data"><?= number_format($total_cost*0.15,2) ?></span><br>
RSSB 85% : <span class="fetched-data"><?= number_format($total_cost*0.85,2) ?></span>
</td>
<td></td>
</tr>
</table>

<br>

Date : <span class="dotted-inline fetched-data"><?= $date ?? date('d/m/Y') ?></span>

<div class="row signature-area">
    <div class="col-6">
        Nom, Prénom, Signature et Cachet du Médecin<br>
         <strong><?= $medic_info['fullname'] ?? '' ?></strong><br>
            <?php if (!empty($medic_signature_img)): ?>
              <img src="<?= $medic_signature_img ?>" alt="Médecin Signature" style="height: 60px;">
            <?php endif; ?>
    </div>
    <div class="col-6 text-end">
        Nom, Prénom et Signature du Bénéficiaire<br>
      <span class="value"><?= $client['beneficiary'] ?? '' ?></span><br>
            <!-- <span class="value"><?= $client['beneficiary'] ?? '' ?></span> -->
            <?php if (!empty($beneficiary_signature_img)): ?>
              <img src="<?= $beneficiary_signature_img ?>" alt="Bénéficiaire Signature" style="height: 60px;">
            <?php endif; ?>
    </div>
</div>

<br><br>

<div class="row">
    <div class="col-6">
        Approbation du titulaire de la FOSA<br>
           <span class="label">Titulaire:</span><br>
            <strong><?= $titulaire_info['fullname'] ?? '' ?></strong><br>
            <?php if (!empty($titulaire_signature_img)): ?>
              <img src="<?= $titulaire_signature_img ?>" alt="Titulaire Signature" style="height: 60px;">
            <?php endif; ?>
    </div>
    <div class="col-6 text-end">
        Approbation du District
    </div>
</div>

</div>
</body>
</html>
<script type="text/javascript">
window.print();
</script>