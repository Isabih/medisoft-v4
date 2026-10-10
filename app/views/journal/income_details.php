<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
}

ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0);

include(__DIR__ . '../../../../link.php');

$p1 = $_GET['p1'];
$p2 = $_GET['p2'];

/* ================================
   Helper function to get item name
================================ */
function get_item_name($link, $item, $type)
{
    static $cache = [];

    if (isset($cache[$type][$item])) {
        return $cache[$type][$item];
    }

    $name = $item;

    switch ($type) {
        case 'consommable':
            $sql = "SELECT name_consommable AS name FROM consommables WHERE id = ?";
            break;

        case 'med':
            $sql = "SELECT description AS name FROM products WHERE prod_id = ?";
            break;

        case 'TM':
        case 'soins':
        case 'ambulance':
        case 'consultation':
        case 'laboratoire':
        case 'hospitalisation':
            $sql = "SELECT act AS name FROM acts WHERE act_id = ?";
            break;

        default:
            $cache[$type][$item] = $name;
            return $name;
    }

    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, "s", $item);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $fetched_name);
        if (mysqli_stmt_fetch($stmt)) {
            $name = $fetched_name;
        }
        mysqli_stmt_close($stmt);
    }

    $cache[$type][$item] = $name;
    return $name;
}

/* ================================
   Get HC and district
================================ */
$med1 = "SELECT district, hc FROM address LIMIT 1";
$res = mysqli_query($link, $med1);
$data = mysqli_fetch_assoc($res);
$district = strtoupper($data['district']);
$hc = strtoupper($data['hc']);

/* ================================
   Get paid debts
================================ */
$debt_clients = [];
$debt_query = "SELECT client_id, SUM(paid) AS paid_total 
               FROM dettes2 
               WHERE date BETWEEN '$p1' AND '$p2'
               GROUP BY client_id";

$debt_result = mysqli_query($link, $debt_query);

while ($row = mysqli_fetch_assoc($debt_result)) {
    $debt_clients[$row['client_id']] = $row['paid_total'];
}

$debt_client_ids = implode(",", array_map('intval', array_keys($debt_clients)));

/* ================================
   Query grouped orders
================================ */
$order_query = "
SELECT 
  o.item,
  o.type,
  SUM(o.quantity) AS total_qty,
  SUM(
    CASE 
      WHEN i.insurance = 'MUSA' AND o.type = 'ambulance' 
      THEN (o.quantity * o.unityp) / 10 
      ELSE (o.quantity * o.unityp)
    END
  ) AS total_cost 
FROM orders o 
JOIN receipts r ON o.order_id = r.order_id 
JOIN patients p ON o.client_id = p.patient_id 
LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id 
LEFT JOIN insurances i ON ip.insu_id = i.id 
WHERE o.date BETWEEN '$p1' AND '$p2' 
  AND r.active NOT IN (0, 2) 
  AND o.deleted = 0 
  AND r.deleted = 0 
  AND ((p.insurance_id = 62 AND o.insured = 1 OR o.insured = 0) 
       OR (p.insurance_id != 62 AND o.insured = 0))
  AND o.type NOT IN ('debts')";

if (!empty($debt_client_ids)) {
    $order_query .= " AND o.client_id NOT IN ($debt_client_ids)";
}

$order_query .= " GROUP BY o.item, o.type ORDER BY o.type, o.item ASC";

$order_result = mysqli_query($link, $order_query);

/* ================================
   HTML OUTPUT
================================ */
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Income Details</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        @media print {
            .no-print {
                display: none;
            }
        }
    </style>

</head>

<body class="bg-light">

    <div class="container mt-4 mb-5">
        <div class="card shadow-sm p-4">

            <div class="text-center mb-4">
                <!-- <img src="../../../../img/header.JPG" class="img-fluid mb-2" style="max-height:80px;"> -->
                <img src="../../../img/header.jpg" class="img-fluid mb-2" style="max-height:80px;">

                <h6 class="mb-1">REPUBLIC OF RWANDA</h6>
                <h6 class="mb-1">MINISTRY OF HEALTH</h6>
                <h6 class="mb-1"><?= $district ?> DISTRICT</h6>
                <h6 class="mb-3"><?= $hc ?> HC</h6>

                <h5 class="fw-bold">
                    INCOME DETAILS<br>
                    <small class="text-muted">
                        From <?= date('d M Y', strtotime($p1)) ?>
                        To <?= date('d M Y', strtotime($p2)) ?>
                    </small>
                </h5>
            </div>

            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th style="width:5%">#</th>
                        <th>Item</th>
                        <th style="width:15%">Qty</th>
                        <th style="width:20%">Total (RWF)</th>
                    </tr>
                </thead>
                <tbody>

                    <?php
                    $i = 0;
                    $grand_total = 0;

                    /* ==== Paid Debts ==== */
                    foreach ($debt_clients as $client_id => $paid_amount) {
                        $i++;
                        $grand_total += $paid_amount;
                    ?>
                        <tr>
                            <td class="text-center"><?= $i ?></td>
                            <td><strong>Remboursement - Dette</strong></td>
                            <td class="text-center">1</td>
                            <td class="text-end fw-bold"><?= number_format($paid_amount, 2) ?></td>
                        </tr>
                    <?php
                    }

                    /* ==== Orders ==== */
                    while ($row = mysqli_fetch_assoc($order_result)) {
                        $i++;
                        $item_name = get_item_name($link, $row['item'], $row['type']);
                        $qty = round($row['total_qty']);
                        $cost = round($row['total_cost'], 2);
                        $grand_total += $cost;
                    ?>
                        <tr>
                            <td class="text-center"><?= $i ?></td>
                            <td><?= $item_name ?></td>
                            <td class="text-center"><?= $qty ?></td>
                            <td class="text-end fw-bold"><?= number_format($cost, 2) ?></td>
                        </tr>
                    <?php } ?>

                    <tr class="table-secondary fw-bold">
                        <td colspan="2">TOTAL EN CAISSE</td>
                        <td></td>
                        <td class="text-end"><?= number_format($grand_total, 2) ?></td>
                    </tr>

                </tbody>
            </table>

            <hr class="my-5">

            <div class="row text-center mt-4">
                <div class="col-md-4">
                    <strong>Nom, prenom et Signature du caissiere</strong><br><br>
                    ___________________________
                </div>
                <div class="col-md-4">
                    <strong>Nom, prenom et Signature du Comptable
                    </strong><br><br>
                    ___________________________
                </div>
                <div class="col-md-4">
                    <strong>Nom, prenom et Signature du Directeur
                    </strong><br><br>
                    ___________________________
                </div>
            </div>

            <div class="text-center mt-4 no-print">
                <button onclick="window.print()" class="btn btn-primary">
                    Print Report
                </button>
            </div>

        </div>
    </div>

</body>

</html>