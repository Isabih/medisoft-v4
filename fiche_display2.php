<?php include('link.php'); //include('head.php');
error_reporting(E_ERROR | E_PARSE); ?>
<!DOCTYPE html>
<html dir="ltr" lang="en">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="img/icon.jpg" type="image/x-icon" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <!-- <link rel="stylesheet" href="css/medisoft.css"> -->
    <title>.::FICHE::.</title>
    <style>
    .section1 {
        width: 30%;
        display: inline-block;
        float: left;

    }

    .second {
        margin-top: 20px;
        width: 50%;

        float: left;
    }

    .third {
        margin-top: 11%;
        width: 20%;

        float: left;

    }

    @page {
        size: 25cm 27.7cm;
        margin: 25mm 35mm 25mm 35mm;
    }
    </style>
</head>

<body style="background-color:#777;">
    <div class="container" style="background-color:#FFF;">
        <div style="position:relative;width:95%;left:20px;">
            <div class="section1">

                <?php
        // require_once __DIR__ . '/sections/patient.php';

        $med1 = "SELECT *  FROM address ";
        $retvalmed1 = mysqli_query($link, $med1);
        if (!$retvalmed1) {
          die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
          $ds = $rowmed1['district'];
          $hc = $rowmed1['hc'];
        }

        echo '<br /><br />
                  <strong>
                  REPUBLIC OF RWANDA <br />
                  <img src="img/header.JPG" /><br />
                  MINISTRY OF HEALTH<br />';
        echo strtoupper($ds) . '&nbsp;DISTRICT<br />';
        echo strtoupper($hc) . '&nbsp;HC<br />';
        // <font-size:>CLINIC DUTABARANE';
        // echo'<br /><img src="img/bill2.PNG" width="100" height="73" />'; 
        // echo'<br />GIKONDO SEJEM IRUHANDE'; 
        // echo'<br />RWA ADEPR';
        // echo'<br />Tel:0788 539 875 / 0781 838 110';
        // echo'<br />TIN: 103438696<br />
        echo '</strong>
           </div>
                  <div class="second">';

        if (isset($_GET['client_id'])) {
          $code = $_GET['client_id'];
          $defper = "SELECT DISTINCT patient_id, i.insurance, insurance_code, beneficiary,age 

          FROM patients p
        LEFT JOIN insurance_patients ip ON p.insurance_id = ip.id
        LEFT JOIN insurances i ON ip.insu_id = i.id
          WHERE patient_id='$code' ";
          $retvalper = mysqli_query($link, $defper);
          if (!$retvalper) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
            $id = $defrowper['patient_id'];

            echo "<br><h3><u>FICHE DU PATIENT </u><font color='blue'>/" . $id . "</font></h3><br>";
            $sql = "SELECT * FROM patients WHERE patient_id = ?";
            if ($stmt = mysqli_prepare($link, $sql)) {
              // Bind the integer parameter
              mysqli_stmt_bind_param($stmt, "i", $id);
              mysqli_stmt_execute($stmt);
              $result = mysqli_stmt_get_result($stmt);

              while ($row = mysqli_fetch_assoc($result)) {
                $district = $row['district'];

                // Check and handle 'chef' value
                if ($row['chef'] == '0') {
                  $row['chef'] = 'N/A';
                }

                $sector = $row['sector'];
                $village = $row['village'];
                $cellule = $row['cellule'];

                // Fetch sector name
                $address1 = "SELECT sector FROM sectors_client WHERE sector_id = ?";
                if ($stmt1 = mysqli_prepare($link, $address1)) {
                  mysqli_stmt_bind_param($stmt1, "s", $sector);
                  mysqli_stmt_execute($stmt1);
                  $result_add = mysqli_stmt_get_result($stmt1);
                  if ($row_add = mysqli_fetch_assoc($result_add)) {
                    $section = $row_add['sector'];
                  } else {
                    $section = 'Unknown';
                  }
                }
                // Fetch District name
                $address1 = "SELECT district FROM districts_client WHERE district_id = ?";
                if ($stmt1 = mysqli_prepare($link, $address1)) {
                  mysqli_stmt_bind_param($stmt1, "s", $district);
                  mysqli_stmt_execute($stmt1);
                  $result_add = mysqli_stmt_get_result($stmt1);
                  if ($row_add = mysqli_fetch_assoc($result_add)) {
                    $dist = $row_add['district'];
                  } else {
                    $dist = 'Unknown';
                  }
                }

                // Fetch village name

                /*
                    $address2 = "SELECT village FROM villages WHERE village_id = ?";
                    if ($stmt2 = mysqli_prepare($link, $address2)) {
                        mysqli_stmt_bind_param($stmt2, "s", $village);
                        mysqli_stmt_execute($stmt2);
                        $result_village = mysqli_stmt_get_result($stmt2);
                        if ($row_village = mysqli_fetch_assoc($result_village)) {
                            $village_name = $row_village['village'];
                        } else {
                            $village_name = 'Unknown'; // Handle case where village is not found
                        }
                    }
                    */

                // Fetch cell name
                $address3 = "SELECT cell FROM cells_client WHERE cell_id = ?";
                if ($stmt3 = mysqli_prepare($link, $address3)) {
                  mysqli_stmt_bind_param($stmt3, "s", $cellule);
                  mysqli_stmt_execute($stmt3);
                  $result_cellule = mysqli_stmt_get_result($stmt3);
                  if ($row_cellule = mysqli_fetch_assoc($result_cellule)) {
                    $cellule = $row_cellule['cell'];
                  } else {
                    $cellule = 'Unknown'; // Handle case where cell is not found
                  }

                  mysqli_stmt_close($stmt);
                }
                // if($row['father']=='0'){$row['father']=' N/A';}
                //if($row['sex']=='0'){$row['sex']=' N/A';}  

        ?>

                <table style=" border-collapse: collapse;" width="90%" border="0" bordercolor="#999999" cellspacing="0"
                    cellpadding="0">
                    <tr>
                        <td width="">
                            <table style=" border-collapse: collapse;" width="" border="0" bordercolor="#999999"
                                cellspacing="0" cellpadding="0">
                                <tr>
                                    <td><strong>&nbsp;</strong></td>
                                    <td><strong>&nbsp;</strong></td>
                                </tr>
                                <tr>
                                    <td><strong>&nbsp;</strong></td>
                                    <td><strong>&nbsp;</strong></td>
                                </tr>
                            </table>
                        </td>
                        <td>
                            <table style="font-size:15px; border-collapse: collapse;" width="90%" border="0"
                                bordercolor="#999999" cellspacing="0" cellpadding="0">
                                <tr>
                                    <td width="120"><strong>Nom et prenom :</strong></td>
                                    <td width="200"><strong><?php echo $row['beneficiary']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Chef de famille :</strong></td>
                                    <td><strong><?php echo $row['chef']; ?></strong></td>
                                </tr>

                                <tr>
                                    <td><strong>No :</strong></td>
                                    <td><strong><?php echo $row['tel']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td><strong>Age :</strong></td>
                                    <td><strong><?php echo $row['age']; ?></strong></td>
                                </tr>
                                <tr>
                                    <td width="20"><strong>Sex :</strong></td>
                                    <td width="100"><strong><?php
                                                  if ($row['sex'] == '0') {
                                                    echo 'Female';
                                                  } else {
                                                    echo 'Male';
                                                  } ?></strong></td>
                                </tr>
                            </table>
                </table>
            </div>
            <div class="third">
                <table>
                    <table>
                        <tr>
                            <td><strong>District :</strong></td>
                            <td><strong><?php echo $dist; ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Sector :</strong></td>
                            <td><strong><?php echo $section; ?></strong></td>

                        </tr>
                        <tr>
                            <td><strong>Cellule :</strong></td>
                            <td><strong><?php echo $cellule; ?></strong></td>
                        </tr>
                    </table>
                    </td>
                    </tr>
                </table>

            </div>

            <br>
            <?php
              }
            }
          }
        }

        echo '<center><table width="90%" style="overflow:auto;" class="table table-striped table-hover table-sm table-bordered text-dark" cellspacing="0" cellpadding="0">
        <thead bgcolor="#000" style="color:#FFF;">
        <th>Date<br>Lab Tech<br>User</th>
        <th>Interrogatoire + Diagnostic<br>&nbsp;</th>	
        <th>Examens complemantaires<br>&nbsp;</th>	
        <th>Traitment<br>&nbsp;</th>					
                    
        </thead>';
        $sqlh1 = mysqli_query($link, "SELECT DISTINCT date FROM orders WHERE client_id='$id' ORDER BY date DESC");
        while ($row = mysqli_fetch_assoc($sqlh1)) {
          $date = $row['date'];
          // }
          // $sqlh= mysqli_query($link,"SELECT date FROM evaluations WHERE client_id='$id' UNION SELECT date FROM diag_client WHERE client_id='$id'  ORDER BY date DESC");                                                           
          // while($row = mysqli_fetch_assoc($sqlh)){
          // $datez=$row['date'];                                                            
          echo "<tr>";
          echo "<td style='text-align:center;'>
          <div style='border-bottom:1px solid rgb(222,226,230);'>" . $date . "</div>";
          $products = "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$id AND lab_results.date='$date' LIMIT 1";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $labid = $row['lab_tech'];
            $qry = mysqli_query($link, "SELECT fullname FROM users WHERE id=$labid");
            if (!$qry) {
              die('Error 162: ' . mysqli_error($link));
            }
            $row = mysqli_fetch_assoc($qry);
            $labtech = $row['fullname'];
            echo "<div style='border-bottom:1px solid rgb(222,226,230);'>" . $labtech . "</div>";
          }
          $products = "SELECT DISTINCT user FROM products, orders WHERE products.prod_id = orders.item AND orders.client_id = '$id' AND orders.date='$date' LIMIT 1";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $usrid = $row['user'];
            $qry = mysqli_query($link, "SELECT fullname FROM users WHERE id=$usrid");
            if (!$qry) {
              die('Error 162: ' . mysqli_error($link));
            }
            $row = mysqli_fetch_assoc($qry);
            $user = $row['fullname'];
            echo $user;
          }
          echo "</td>";
          echo "<td>";
          $sqlw = mysqli_query($link, "SELECT diags.english FROM diags,diag_client WHERE diag_client.diag_id = diags.id AND diag_client.client_id='$id' AND diag_client.date='$date'");
          if (!$sqlw) {
            die('Error: ' . mysqli_error($link));
          }
          while ($rowa = mysqli_fetch_array($sqlw)) {
            if ($rowa['english'] == '')
              echo 'NOT Diags';
            else
              echo "-" . $rowa['english'] . '<br>';
          }
          echo "</td>";
          echo "<td>";
          $products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'";
          $retval = mysqli_query($link, $products);
          if (!$retval) {
            die('Could not get data: ' . mysqli_error($link));
          }
          while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
            $actid = $row['act_id'];
            echo '-' . $row['act'] . '( <b>Result:</b> '; //.$row ['comment'].')<br>';
            $com = "SELECT * FROM acts,lab_results WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$id AND lab_results.date='$date' AND lab_results.exam_id=$actid";
            $com_run = mysqli_query($link, $com);
            if (!$com_run) {
              die('Could not get data:' . mysqli_error($link));
            }
            while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
              $result = $rws['pos_neg_result'];
              $comment = $rws['comment'];
              if ($result == '3') {
                echo '<font color="#006600">(Negatif)</font>';
              } elseif ($result == '1') {
                echo '<font color="#FF0000">(Positif)</font>';
              } elseif ($result == '4') {
                echo '<font color="#FF0000">Not Done</font>';
              } elseif ($result == '2') {
                echo '<font color="#0033FF">(' . $comment . ')</font>';
              } else {
                echo '<font color="#FF00FF">(' . $result . ')</font>';
              }
            }
            echo ')<br>';
          } //}
          echo "</td>";
          echo "<td>";
          $sql = "SELECT DISTINCT products.description FROM products, orders WHERE products.prod_id = orders.item AND orders.client_id = '$id' AND orders.date='$date' AND orders.type='med'";
          if ($result = mysqli_query($link, $sql)) {
            while ($row = mysqli_fetch_array($result)) {
              echo "-" . $row['description'] . "<br>";
            }
          }
          echo "</td>";
          echo "</tr>";
        }
        echo "</table>";

?>
        </div>
    </div>
</body>

</html>