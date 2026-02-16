<?php include(__DIR__ . '/head.php'); ?>
<title>.::RECORDS::.</title>

<style>
body {
    background-color: #f4f6f9;
    font-family: 'Segoe UI', sans-serif;
}

/* Card */
.card-custom {
    background: #ffffff;
    border-radius: 16px;
    padding: 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.05);
}

/* Title */
.page-title {
    font-size: 24px;
    font-weight: 600;
    color: #1f2937;
    margin-bottom: 20px;
}

/* Buttons */
.btn-modern {
    border-radius: 8px;
    padding: 8px 16px;
    font-size: 14px;
    transition: 0.3s;
margin-right: 10px;
}

.btn-primary-modern {
    background-color: #069;
    color: white;
    border: none;
}

.btn-success-modern {
    background-color: #069;
    color: white;
    border: none;
    margin-right: 10px;
}

.btn-success-modern:hover {
    background-color: #069;
}

.btn-danger-modern {
    background-color: #ef4444;
    color: white;
    border: none;
}

.btn-danger-modern:hover {
    background-color: #dc2626;
}

/* Table */
.table-modern {
    border-radius: 12px;
    overflow: hidden;
}

.table-modern thead {
    background-color: #f1f5f9;
}

.table-modern th {
    font-weight: 600;
    color: #374151;
}

.table-modern tbody tr:hover {
    background-color: #f9fafb;
}

/* Patient Header */
.patient-box {
    background: #eef2ff;
    padding: 20px;
    border-radius: 12px;
    margin-bottom: 20px;
}

/* Alert */
.alert-custom {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 15px;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}
</style>
<?php include(__DIR__ . '/navbar.php'); ?>

<div class="container mt-5">
    <div class="card-custom">

        <div class="page-title">Clients Records</div>

        <!-- SEARCH FORM -->
        <form action="clientsx.php" method="post" class="d-flex gap-2 mb-4">
            <input type="text" name="client" class="form-control"
                   placeholder="Enter Patient ID or Insurance Code" required>
            <button type="submit" class="btn-modern btn-success-modern">
                OK
            </button>
        </form>

        <hr>

<?php
          if (isset($_POST["order"])) {
            $deletet = $_POST['order'];
            $code = $_POST['client2'];
            if ($_SESSION['post'] == 'accountant') {
              mysqli_query($link, "DELETE FROM orders WHERE order_id=$deletet");
              echo  '<h2 style="background-color:#F00;" > Suprimé!<h2/>';
            } else {
              echo  '<h2 style="background-color:#F00;" > Pas autorisé à faire cette operation!<h2/>';
            }
          }

          if (isset($_POST['client'])) {
            $code = $_POST['client'];
           $defper = "SELECT DISTINCT patient_id, insurance_id, insurance_code, beneficiary 
           FROM patients 
           WHERE insurance_code='$code' OR patient_id='$code'";

            $retvalper = mysqli_query($link, $defper);
            if (! $retvalper) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
           $id = $defrowper['patient_id'];

              echo '<b style="text-transform:uppercase;color:#000;"><center>' . $defrowper['beneficiary'] . ' - ' . $defrowper['insurance_code'] . ' - [' . $defrowper['insurance'] . '] - #' . $id . '&nbsp;&nbsp;&nbsp;';
              
   echo '<a href="fiche_display_client.php?client=' . $id . '" 
                 class="btn-modern btn-primary-modern" target="_blank">PRINT FICHE DU PATIENT</a></b>';
  echo '<a href="nu1.php?client_id2=' . $id . '" 
                 class="btn-modern btn-success-modern">UPDATE</a>';
                 
              

              echo '<hr>';
              echo '<center><table width="98%" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
                                            <thead bgcolor="#000" style="color:#FFF;">
                                            <th>Designation</th>
                                            <th>Qtté</th>						
                                            <th>Prix U</th>
                                            <th colspan="0">Total</th>
                                            <th colspan="">Date de consomation</th>
                                            <th colspan="2">Temps de saisie</th>
                                            </thead>';
              $defper = "SELECT * FROM orders WHERE client_id=$id ORDER BY time DESC ";
              $retvalper = mysqli_query($link, $defper);
              if (! $retvalper) {
                die('Could not get data: ' . mysqli_error($link));
              }
              while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                $typ = $defrowper['type'];
                $it = $defrowper['item'];
                $oid = $defrowper['order_id'];
                echo '<form action="clients.php" method="post">';
                if ($typ == 'consommable') {
                  $defpe = "SELECT name_consommable,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                  $retvalpe = mysqli_query($link, $defpe);
                  if (! $retvalpe) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . $defrowpe['name_consommable'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                    $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                    echo '<td class="cent">' . $t . '</td>';
                    echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                    echo '<input type="hidden" name="client2" value="' . $id . '">';
                    echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                    echo '</form>';
                    echo '</tr>';
                  }
                }

                if ($typ == 'med') {
                  $defpe = "SELECT description,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                  $retvalpe = mysqli_query($link, $defpe);
                  if (! $retvalpe) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . $defrowpe['description'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                    $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                    echo '<td class="cent">' . $t . '</td>';
                    echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                    echo '<input type="hidden" name="client2" value="' . $id . '">';
                    echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                    echo '</form>';
                    echo '</tr>';
                  }
                }

                if ($typ == 'soins' || $typ == 'ambulance' || $typ == 'consultation' || $typ == 'laboratoire' || $typ == 'hospitalisation') {
                  $defpe = "SELECT act,orders.quantity,orders.unityp,order_id,orders.date,orders.time FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.item='$it' AND orders.order_id='$oid' ORDER BY orders.time DESC ";
                  $retvalpe = mysqli_query($link, $defpe);
                  if (! $retvalpe) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . $defrowpe['act'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                    $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                    echo '<td class="cent">' . $t . '</td>';
                    echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                    echo '<input type="hidden" name="client2" value="' . $id . '">';
                    echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                    echo '</form>';
                    echo '</tr>';
                  }
                }

                if ($typ == 'TM') {
                  $defpe = "SELECT * FROM orders WHERE client_id=$id AND item='$it' AND order_id='$oid' ORDER BY time DESC ";
                  $retvalpe = mysqli_query($link, $defpe);
                  if (! $retvalpe) {
                    die('Could not get data: ' . mysqli_error($link));
                  }
                  while ($defrowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                    echo '<tr>';
                    echo '<td>' . $defrowpe['item'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['quantity'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['unityp'] . '</td>';
                    $t = $defrowpe['quantity'] * $defrowpe['unityp'];
                    echo '<td class="cent">' . $t . '</td>';
                    echo '<input type="hidden" name="order" value="' . $defrowpe['order_id'] . '">';
                    echo '<input type="hidden" name="client2" value="' . $id . '">';
                    echo '<td class="cent">' . $defrowpe['date'] . '</td>';
                    echo '<td class="cent">' . $defrowpe['time'] . '</td>';
                    echo '</form>';
                    echo '</tr>';
                  }
                }
              }
              echo '</table></center>';
            }
          }
          ?>
          <br />
        </div>
      </div>
    </div>
  </div>
</div>
<?php include(__DIR__ . '/foot.php'); ?>