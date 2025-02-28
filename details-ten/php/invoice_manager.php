<?php



function consultation($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $cons;
  $cons = 0;
  $tot = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='consultation' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $cons += $row['unityp'];
      if ($echo == 'invoice') {

        echo '<div style=" border-bottom:1px solid #000;">' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
  }
}

function examin($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $lab;
  $lab = 0;
  $lab_not = 0; //lab not covered by the insurance 
  $i = 0;
  $total = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='laboratoire' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      //   $i++;
      $actid = $row['act_id'];

      if ($row['insured'] == '1')
        $lab += $row['unityp']; //calculation for insured services 
      else
        $lab_not += $row['unityp']; //calculation for not insured services 				  
      if ($actid == 10 || $actid == 11 || $actid == 12 || $actid == 113 || $actid == 114 || $actid == 115 || $actid == 110 || $actid == 111 || $actid == 112 || $actid == 127 || $actid == 125 || $actid == 124 || $actid == 126 || $actid == 133 || $actid == 130 || $actid == 131 || $actid == 132) {
        if ($echo == 'invoice')
          echo '<div style=" border-bottom:1px solid #000;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-&nbsp;' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
      } else {
        $i++;
        if ($echo == 'invoice')
          echo '<div style=" border-bottom:1px solid #000;"><b>' . $i . ')</b>' . $row['act'] . '<b>(' . $row['unityp'] . 'Frw)</b><br>';
      }
      if ($echo == 'invoice')
        echo '</div>';
    }
    $total += $lab;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

function radio($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $rad;
  $rad = 0;
  $rad_not = 0; // rad not covered by the insurance 
  $i = 0;
  $total = 0;

  if (!empty($id)) {
    $products = "SELECT * FROM orders,radio WHERE orders.client_id=$id AND orders.item=radio.id AND orders.type='radio' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $tot = $row['quantity'] * $row['unityp'];
      $radio_id = $row['id'];
      if ($row['insured'] == '1')
        $rad += $tot;
      else
        $rad_not += $tot;
      $i++;
      if ($echo == 'invoice') {

        echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['item'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
    // $com_run = mysqli_query($link, "SELECT * FROM radio, x_ray_results WHERE radio.id = x_ray_results.radio_id AND x_ray_results.client_id = $id AND x_ray_results.date = '$date' AND x_ray_results.radio_id = $radio_id");

    //       if (!$com_run) {
    //           die('Could not get data: ' . mysqli_error($link));
    //       }

    //       if (mysqli_num_rows($com_run) > 0) {
    //           while ($rws = mysqli_fetch_array($com_run, MYSQLI_ASSOC)) {
    //               $result = $rws['description'];
    //               echo '<font color="#FF00FF">(' . htmlspecialchars($result) . ')</font>';
    //           }
    //       }
    $total += $rad;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

// comm

// comm

function medecine($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $med;
  $i = 0;
  $tot = 0;
  $med = 0;
  $med_not = 0; //not insured medecines 
  $total = 0;
  $a = 0;
  $b = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,products WHERE orders.client_id=$id AND orders.item=products.prod_id AND orders.type='med' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $tot = $row['quantity'] * $row['unityp'];
      if ($row['insured'] == '1')
        $med += $tot;
      else
        $med_not += $tot;
      $i++;
      if ($echo == 'invoice') {

        echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['description'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
    $total += $med;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

function consommable($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $conso;
  global $conso_not;
  $i = 0;
  $tot = 0;
  $conso = 0;
  $conso_not = 0;
  $total = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,consommables WHERE orders.client_id=$id AND orders.item=consommables.id AND orders.type='consommable' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $tot = $row['quantity'] * $row['unityp'];
      if ($row['insured'] == '1')
        $conso += $tot;
      else
        $conso_not += $tot;
      $i++;
      if ($echo == 'invoice') {
        echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['name_consommable'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
    $total += $conso;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

function actes($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $soins;
  $i = 0;
  $tot = 0;
  $soins = 0;
  $soins_not = 0;
  $total = 0;
  $acc = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='soins' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $accou = $row['item'];
      $tot = $row['quantity'] * $row['unityp'];
      if ($row['insured'] == '1')
        $soins += $tot;
      else
        $soins_not += $tot;
      $i++;
      if ($echo == 'invoice') {
        echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
    $total += $soins;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

function hospitalization($echo, $id, $date)
{
  include('../link.php');
  global $total;
  global $hosp;
  $i = 0;
  $tot = 0;
  $hosp = 0;
  $hosp_not = 0;
  $total = 0;
  if (!empty($id)) {
    $products = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='hospitalisation' AND orders.date='$date'";
    $retval = mysqli_query($link, $products);
    if (!$retval) {
      die('Could not get data: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
      $tot = $row['quantity'] * $row['unityp'];
      if ($row['insured'] == '1')
        $hosp += $tot;
      else
        $hosp_not += $tot;
      $i++;
      if ($echo == 'invoice') {
        echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row['act'] . '<b>(' . $row['quantity'] . '*' . $row['unityp'] . 'Frw=' . $row['unityp'] * $row['quantity'] . 'Frw)</b><br>';
        echo '</div>';
      }
    }
    $total += $hosp;
  }
  if ($echo == 'invoice')
    echo '<strong>TOTAL:' . $total . '</strong>';
}

function ambulance($echo, $id, $date)
{
  include("../link.php");
  global $amb;
  global $amb_not;
  $ambulance = "SELECT * FROM orders,acts WHERE orders.client_id=$id AND orders.item=acts.act_id AND orders.type='ambulance' AND orders.date='$date'";
  $retval_ambu = mysqli_query($link, $ambulance);
  if (!$retval_ambu) {
    die('Could not get data: ' . mysqli_error($link));
  }
  while ($row_ambu = mysqli_fetch_array($retval_ambu, MYSQLI_ASSOC)) {
    $tot = $row_ambu['quantity'] * $row_ambu['unityp'];
    if ($row_ambu['insured'] == '1')
      $amb += $tot;
    else
      $amb_not += $tot;
    $i++;

    if ($row_ambu['insured'] == '1')
      $ambula = $amb;
    else
      $ambula = $amb_not;

    // echo '<div style=" border-bottom:1px solid #000;">' . $i . '-' . $row_ambu['act'] . '<b>(' . $row_ambu['quantity'] . '*' . $row_ambu['unityp'] . 'Frw=' . $row_ambu['unityp'] * $row_ambu['quantity'] . 'Frw)</b><br>';
    // echo '</div>';
  }
  return $ambula ;
}

function gt_invoice()
{

}
