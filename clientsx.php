<?php include(__DIR__ . '/head.php'); ?>
<title>.::RECORDS::.</title>
<style>
body { background-color: #f4f6f9; font-family: 'Segoe UI', sans-serif; }

/* Card */
.card-custom { background: #ffffff; border-radius: 16px; padding: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); }
/* Title */
.page-title { font-size: 24px; font-weight: 600; color: #1f2937; margin-bottom: 20px; }
/* Buttons */
.btn-modern { border-radius: 8px; padding: 8px 16px; font-size: 14px; transition: 0.3s; margin-right: 10px; }
.btn-primary-modern { background-color: #069; color: white; border: none; }
.btn-success-modern { background-color: #069; color: white; border: none; margin-right: 10px; }
.btn-success-modern:hover { background-color: #069; }
.btn-danger-modern { background-color: #ef4444; color: white; border: none; }
.btn-danger-modern:hover { background-color: #dc2626; }
/* Table */
.table-modern { border-radius: 12px; overflow: hidden; }
.table-modern thead { background-color: #f1f5f9; }
.table-modern th { font-weight: 600; color: #374151; }
.table-modern tbody tr:hover { background-color: #f9fafb; }
/* Patient Header */
.patient-box { background: #eef2ff; padding: 20px; border-radius: 12px; margin-bottom: 20px; }
/* Alert */
.alert-custom { padding: 12px; border-radius: 8px; margin-bottom: 15px; }
.alert-danger { background: #fee2e2; color: #991b1b; }
.alert-success { background: #dcfce7; color: #166534; }
</style>

<?php include(__DIR__ . '/navbar.php'); ?>

<div class="container mt-5">
<div class="card-custom">

<div class="page-title">Clients Records</div>

<form action="clientsx.php" method="post" class="d-flex gap-2 mb-4">
    <input type="text" name="client" class="form-control"
           placeholder="Enter Patient ID or Insurance Code" required>
    <button type="submit" class="btn-modern btn-success-modern">OK</button>
</form>

<hr>

<?php
if (isset($_POST["order"])) {
    $deletet = $_POST['order'];
    $code = $_POST['client2'];
    if ($_SESSION['post'] == 'accountant') {
        mysqli_query($link, "DELETE FROM orders WHERE order_id=$deletet");
        echo '<h2 style="background-color:#F00;">Suprimé!</h2>';
    } else {
        echo '<h2 style="background-color:#F00;">Pas autorisé!</h2>';
    }
}

if (isset($_POST['client'])) {

    $code = $_POST['client'];

    $defper = "SELECT DISTINCT patient_id, insurance_id, insurance_code, beneficiary 
               FROM patients 
               WHERE insurance_code='$code' OR patient_id='$code'";

    $retvalper = mysqli_query($link, $defper);
    if (!$retvalper) die(mysqli_error($link));

    while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {

        $id = $defrowper['patient_id'];

       
 echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - #' . $id . '&nbsp;&nbsp;&nbsp;';
        echo '<a href="fiche_display_client.php?client=' . $id . '" class="btn-modern btn-primary-modern" target="_blank">PRINT FICHE DU PATIENT</a></b>';
        echo '<a href="nu1.php?client_id2=' . $id . '" class="btn-modern btn-success-modern">UPDATE</a>';

echo '<hr>';
        echo '<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
              <thead bgcolor="#000" style="color:#FFF;">
                  <th>Designation</th>
                  <th>Qtté</th>						
                  <th>Prix U</th>
                  <th>Total</th>
                  <th>Date de consomation</th>
                  <th>Temps de saisie</th>
                  <th>User</th>
              </thead>';


               // API  calling to get the history of the client
        $apiUrl = "api/clientsx_api.php?client=$id";
        $opts = ["http" => ["method" => "GET", "header" => "Accept: application/json\r\n"]];
        $context = stream_context_create($opts);
        $apiResponse = @file_get_contents($apiUrl, false, $context);
        if ($apiResponse !== FALSE) {
            $apiData = json_decode($apiResponse, true);
            // You can now use $apiData['data'] if you want
        }

        // ✅ DUPLICATION FIX HERE
        $ordersQuery = "SELECT 
                            orders.*,
                            (
                                SELECT dc.user 
                                FROM diag_client dc 
                                WHERE dc.client_id = orders.client_id 
                                LIMIT 1
                            ) AS username
                        FROM orders
                        WHERE orders.client_id='$id'
                        ORDER BY orders.time DESC";

        $retvalOrders = mysqli_query($link, $ordersQuery);
        if (!$retvalOrders) die(mysqli_error($link));

        while ($defrowper = mysqli_fetch_array($retvalOrders, MYSQLI_ASSOC)) {

            $typ = $defrowper['type'];
            $it = $defrowper['item'];
            $oid = $defrowper['order_id'];
            $username = $defrowper['username'];

            if ($typ == 'consommable') {
                $defpe = "SELECT consommables.name_consommable AS designation,
                                 orders.quantity, orders.unityp,
                                 orders.date, orders.time
                          FROM orders
                          JOIN consommables ON orders.item=consommables.id
                          WHERE orders.order_id='$oid'";
            } elseif ($typ == 'med') {
                $defpe = "SELECT products.description AS designation,
                                 orders.quantity, orders.unityp,
                                 orders.date, orders.time
                          FROM orders
                          JOIN products ON orders.item=products.prod_id
                          WHERE orders.order_id='$oid'";
            } elseif (in_array($typ, ['soins','ambulance','consultation','laboratoire','hospitalisation'])) {
                $defpe = "SELECT acts.act AS designation,
                                 orders.quantity, orders.unityp,
                                 orders.date, orders.time
                          FROM orders
                          JOIN acts ON orders.item=acts.act_id
                          WHERE orders.order_id='$oid'";
            } else {
                $defpe = "SELECT orders.item AS designation,
                                 orders.quantity, orders.unityp,
                                 orders.date, orders.time
                          FROM orders
                          WHERE orders.order_id='$oid'";
            }

            $retvalpe = mysqli_query($link, $defpe);
            if (!$retvalpe) die(mysqli_error($link));

            while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {

                $t = $defrowpe['quantity'] * $defrowpe['unityp'];

                echo '<tr>';
                echo '<td>' . $defrowpe['designation'] . '</td>';
                echo '<td>' . $defrowpe['quantity'] . '</td>';
                echo '<td>' . $defrowpe['unityp'] . '</td>';
                echo '<td>' . $t . '</td>';
                echo '<td>' . $defrowpe['date'] . '</td>';
                echo '<td>' . $defrowpe['time'] . '</td>';
                echo '<td>' . htmlspecialchars($username) . '</td>';
                echo '</tr>';
            }
        }

        echo '</table>';
    }
}
?>

</div>
</div>

<?php include(__DIR__ . '/foot.php'); ?>