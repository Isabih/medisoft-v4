<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Facture RSSB</title>
</head>
<?php

error_reporting(0 | 1);
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 0);
?>

<?php
session_start();
if (!$_SESSION['valid_user']) {
  header("Location: login.php");
  exit;
}
?>
<?php
include(__DIR__ . '/link.php');
$period = $_GET['p'];
?>

<body>
    <!--<table width="0" border="0" cellspacing="0" cellpadding="0">
  <tr>
    <td width="222" scope="col"><b>PROVINCE/MVK</b></td>
    <th width="17" scope="col">&nbsp;</th>
    <th width="188" scope="col">&nbsp;</th>
  </tr>
  <tr>
    <td scope="row"><b>ADMINISTRATIVE DISTRICT</b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td scope="row"><b>HEALTH FACILITY<b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
  <tr>
    <td scope="row"><b>CODE/HEALTH FACILITY</b></td>
    <td>&nbsp;</td>
    <td>&nbsp;</td>
  </tr>
</table>
-->
    <br />
    <table style="font-size:13px; border-collapse: collapse;" widtd="0" border="1" cellspacing="0" cellpadding="0">
        <tr>
            <th bgcolor="#CCCCCC" colspan="21">SUMMARY OF VOUCHERS FOR RWANDA SOCIAL SECURITY BOARD (RSSB)</th>
        </tr>
        <tr bgcolor="#E5E5E5">
            <td scope="col">No</td>
            <td scope="col">DATE</td>
            <td scope="col">CODE</td>
            <td scope="col">VOUCHER IDENTIFICATION</td>
            <td scope="col">BENEFICIARY AFFILIATION NUMBER</td>
            <td scope="col">BENEFIFICIARY'S AGE</td>
            <td scope="col">BENEFICIARY'S SEX</td>
            <td scope="col">BENEFICIARY'S NAMES </td>
            <td scope="col">AFFILIATE'S NAME</td>
            <td scope="col">AFFILIATE'S AFFECTATION</td>
            <td scope="col">COST FOR CONSULTATION</td>
            <td scope="col">COST FOR LABORATORY TESTS</td>
            <td scope="col">COST FOR MEDICAL IMAGING</td>
            <td scope="col">COST FOR HOSPITALISATION</td>
            <td scope="col">COST FOR PROCEDURES AND MATERIALS</td>
            <td scope="col">COST FOR OTHER CONSUMABLES</td>
            <td scope="col">COST FOR AMBULANCE</td>
            <!-- <td  scope="col">COST FOR OTHER CONSUMABLES</td > -->
            <td scope="col">COST FOR MEDECINES</td>
            <td scope="col">TOTAL AMOUNT</td>
            <td scope="col">15% OF TOTAL AMOUNT</td>
            <td scope="col">85% OF TOTAL AMOUNT</td>
        </tr>
        <tr>
            <td scope="row">&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">100%</td>
            <td bgcolor="#EFEFEF">15%</td>
            <td bgcolor="#EFEFEF">85%</td>
        </tr>
        <?php
    $i = 0;
    $gtcons = 0;
    $gtlab = 0;
    $gtimg = 0;
    $gthosp = 0;
    $gtacts = 0;
    $gtambu = 0;
    $gtamba = 0;
    $gtconso = 0;
    $gtmed = 0;
    $ggt = 0;
    $gass = 0;
    $med = "SELECT DISTINCT date FROM orders ORDER BY date ASC "; // get the date 
    $retvalmed = mysqli_query($link, $med);
    if (!$retvalmed) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $dat = $rowmed['date'];
      $facture1 = "SELECT DISTINCT client_id, date FROM orders WHERE period='$period' AND date='$dat' AND insured=1 and deleted=0";
      $retvalfac1 = mysqli_query($link, $facture1);
      if (!$retvalfac1) {
        die('Could not get data: ' . mysqli_error($link));
      }

      while ($rowfac1 = mysqli_fetch_array($retvalfac1, MYSQLI_ASSOC)) {

        $cid   = (int)$rowfac1['client_id'];
        $odate = $rowfac1['date'];

        /* --- Patient + Insurance check --- */
        $facture2 = "
        SELECT p.*, ip.*, i.insurance
        FROM patients p
        INNER JOIN insurance_patients ip ON p.insurance_id = ip.id
        INNER JOIN insurances i ON ip.insu_id = i.id
        WHERE p.patient_id = $cid
          AND i.insurance = 'RSSB'
    ";

        $retvalfac2 = mysqli_query($link, $facture2);
        if (!$retvalfac2) {
          die('Could not get data: ' . mysqli_error($link));
        }

        while ($rowfac2 = mysqli_fetch_array($retvalfac2, MYSQLI_ASSOC)) {

          $i++;
          $code = (int)$rowfac2['patient_id'];

          echo '<td>' . $i . '</td>';
          echo '<td>' . $odate . '</td>';
          echo '<td>' . $cid . '</td>';
          echo '<td>' . $rowfac2['serie'] . '</td>';
          echo '<td>' . $rowfac2['insurance_code'] . '</td>';
          echo '<td>' . $rowfac2['age'] . '</td>';
          echo '<td>' . ($rowfac2['sex'] == 1 ? 'M' : 'F') . '</td>';
          echo '<td>' . $rowfac2['beneficiary'] . '</td>';
          echo '<td>' . $rowfac2['adherent'] . '</td>';
          echo '<td>' . $rowfac2['department_aff'] . '</td>';

          /* --- Totals init --- */
          $tcons = $tlab = $timg = $thosp = $tacts = 0;
          $tambu = $tamba = $tconso = $tmed = 0;

          /* --- Orders query --- */
          $facture = "
            SELECT o.type, o.quantity, o.unityp, o.item
            FROM orders o
            INNER JOIN patients p ON o.client_id = p.patient_id
            INNER JOIN insurance_patients ip ON p.insurance_id = ip.id
            INNER JOIN insurances i ON ip.insu_id = i.id
            WHERE o.client_id = $code
              AND o.period = '$period'
              AND o.date = '$dat'
              AND o.insured = 1
              AND o.deleted = 0
              AND i.insurance = 'RSSB' ";

          $retvalfac = mysqli_query($link, $facture);
          if (!$retvalfac) {
            die('Could not get data: ' . mysqli_error($link));
          }

          while ($rowfac = mysqli_fetch_array($retvalfac, MYSQLI_ASSOC)) {

            $amount = $rowfac['quantity'] * $rowfac['unityp'];

            switch ($rowfac['type']) {
              case 'consultation':
                $tcons += $amount;
                break;
              case 'laboratoire':
                $tlab += $amount;
                break;
              case 'img':
                $timg += $amount;
                break;
              case 'hospitalisation':
                $thosp += $amount;
                break;
              case 'soins':
                $tacts += $amount;
                break;
              case 'ambulance':
                $tambu += $amount;
                break;
              case 'consommable':
                if ($rowfac['item'] == '45') {
                  $tamba += $amount;
                } else {
                  $tconso += $amount;
                }
                break;
              case 'med':
                $tmed += $amount;
                break;
            }
          }

          $gt  = $tcons + $tlab + $timg + $thosp + $tacts + $tambu + $tconso + $tmed + $tamba;
          $ass = $gt * 0.85;

          /* --- Grand totals --- */
          $gtcons += $tcons;
          $gtlab  += $tlab;
          $gtimg  += $timg;
          $gthosp += $thosp;
          $gtacts += $tacts;
          $gtconso += $tconso;
          $gtambu += $tambu;
          $gtamba += $tamba;
          $gtmed  += $tmed;
          $ggt    += $gt;
          $gass   += $ass;

          echo '<td>' . $tcons . '</td>';
          echo '<td>' . $tlab . '</td>';
          echo '<td>' . $timg . '</td>';
          echo '<td>' . $thosp . '</td>';
          echo '<td>' . $tacts . '</td>';
          echo '<td>' . $tconso . '</td>';
          echo '<td>' . $tambu . '</td>';
          echo '<td>' . $tmed . '</td>';
          echo '<td>' . $gt . '</td>';
          echo '<td>' . ($gt * 0.15) . '</td>';
          echo '<td>' . $ass . '</td></tr>';
        }
      }
    }

    ?>
        <tr>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC"><strong>SUB-TOTAL</strong></td>
            <td><?php echo $gtcons ?></td>
            <td><?php echo $gtlab ?></td>
            <td><?php echo $gtimg ?></td>
            <td><?php echo $gthosp ?></td>
            <td><?php echo $gtacts ?></td>
            <td><?php echo $gtconso ?></td>
            <!-- <td><?php echo $gtamba ?></td> -->
            <td><?php echo $gtambu ?></td>
            <td><?php echo $gtmed ?></td>
            <td><?php echo $ggt ?></td>
            <td> <?php echo $ggt * 0.15; ?></td>
            <td> <?php echo $gass ?></td>
        </tr>
        <?php
    $grand = $gtcons + $gtlab + $gtimg + $gthosp + $gtacts + $gtconso;
    $grandmed = $gtmed;
    ?>
        <tr>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC">&nbsp;</td>
            <td bgcolor="#CCCCCC"><strong>TOTAL</strong></td>
            <td><?php echo $grand ?></td>
            <td></td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td><?php echo $grandmed ?></td>
            <td><?php echo ($grand + $grandmed) ?></td>
            <td><?php echo ($grand + $grandmed) * 15 / 100 ?></td>
            <td><?php echo ($grand + $grandmed) * 85 / 100 ?></td>
        </tr>
    </table>
</body>

</html>