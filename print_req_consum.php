<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Requisition</title>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #333;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
    }

    .button span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
    }

    .button span:after {
      content: '»';
      position: absolute;
      opacity: 0;
      top: 0;
      right: -20px;
      transition: 0.5s;
    }

    .button:hover span {
      padding-right: 25px;
    }

    .button:hover span:after {
      opacity: 1;
      right: 0;
    }

    .test:hover {
      background-color: #F4F4F4;
    }

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }
  </style>
</head>

<body>
  <?php
  include(__DIR__ . '/link.php');
  $req_code = $_POST['req_code'];
  $med = "SELECT *  FROM address";
  $retvalmed = mysqli_query($link, $med);
  if (! $retvalmed) {
    die('Could not get data: ' . mysql_error($link));
  }
  while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
    $district = $rowmed['district'];
    $hc = $rowmed['hc'];
  }
  ?>
  REPUBLIQUE DU RWANDA <br />
  <img src="republic.PNG" width="84" height="82" /> <br />
  MINISTERE DE LA SANTE <br />
  DISTRICT <?php echo strtoupper($district) ?> <br />
  CENTRE DE SANTE <?php echo strtoupper($hc) ?><br /><br /><br />
  <?php
  $i = 0;
  $med = "SELECT DISTINCT date FROM req_code_consum WHERE req_number=$req_code ORDER BY date ASC ";
  $retvalmed = mysqli_query($link, $med);
  if (! $retvalmed) {
    die('Could not get data: 66 ' . mysqli_error($link));
  }
  while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
    $date = $rowmed['date'];
  }
  ?>
  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong><u>REQUISITION DES CONSOMMABLES DU <?php echo date('d/m/Y', strtotime($date)); ?></u></strong> <br /><br />
  <table style="font-size:13px; border-collapse: collapse;" width="0" border="1" cellspacing="0" cellpadding="0">
    <tr bgcolor="#CCCCCC">
      <td><b>No</b></td>
      <td><b>DESIGNATION</b></td>
      <td><b>QTT PRECEDENT</b></td>
      <td colspan=""><b>QTTE COMDE</b></td>
    </tr>
    <?php
    $i = 0;
    $med = "SELECT *  FROM consommables, req_consum WHERE consommables.id=req_consum.consum_id AND req_consum.req_number=$req_code ORDER BY name_consommable ASC ";
    $retvalmed = mysqli_query($link, $med);
    if (! $retvalmed) {
      die('Could not get data: 85 ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $i++;
      if ($i % 2 == 0)
        echo '<tr bgcolor="">';
      else
        echo '<tr><form  action="request.php" method="post">';
      echo '<td width="35">' . $i . '</td>';
      echo '<td width="300">' . $rowmed['name_consommable'] . '</td>';
      echo '<td width="130" bgcolor="">' . $rowmed['prev_qtty'] . '</td>';
      echo '<td width="130" bgcolor="">' . $rowmed['order_qtty'] . '</td>';
      echo '<input type="hidden" name="req_id" value="' . $rowmed['req_id'] . '">';
      echo '</form></tr>';
    }
    echo '</table>';
    $med = "SELECT fullname  FROM users, req_code_consum WHERE req_code_consum.user_id=users.id AND req_code_consum.req_number=$req_code ";
    $retvalmed = mysqli_query($link, $med);
    if (! $retvalmed) {
      die('Could not get data: 104 ' . mysqli_error($link));
    }
    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
      $user = $rowmed['fullname'];
    }
    echo '<br><font size="+0.25"><em>Recorded by:&nbsp;' . $user . ' || Requisition Code N<sup><u>o</u></sup>: ' . $req_code . '</em></font>';
    ?>
    <br /><br />
    <strong>RESPONSABLE DU PHARMACIE DE DISTRIBUTION</strong><br />
    <em>(noms + signature)</em><br /><br />
    .........................................................................................................................<br /><br />
    <strong>RESPONSABLE DU PHARMACIE STOCK</strong><br />
    <em>(noms + signature)</em><br /><br />
    .........................................................................................................................<br /><br />
    <strong>APPROUVE PAR TITULAIRE</strong><br />
    <em>(noms + signature + cachet)</em><br /><br />
    .........................................................................................................................<br /><br />
</body>

</html>