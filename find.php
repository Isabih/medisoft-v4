<!DOCTYPE html
  PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>

  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #069;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 7px;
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

    input,
    select {
      border: 1px solid #069;
      height: 22px;
      padding-left: 30px;
      font-size: 16px;
    }

    tr:hover {
      border: 5px solid #F00;
    }
  </style>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
</head>

<body>

  <?php
  include(__DIR__ . '/link.php');

  ?>

  <div
    style=" width:100%; overflow:auto; box-shadow: 0px 0px 0px 0px #000; border: 0px solid #09F; position:absolute; background-color:#FFF; left: 4px; top: 35px;">

    <!--<table width="0" bgcolor="#CCCCCC" border="0" cellspacing="0" cellpadding="0">
 <form action="find.php" method="post">
  <tr>
    <td><input  type="text" placeholder="Insurance code, name," style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off" name="client" size="30" /></td>
    <td>
    </td>
    <td><button class="button" ><span>Ok </span></button></td>
  </tr>
 </form>
</table>-->
    <form action="" method="post">
      <input type="text" placeholder="Insurance code, name,"
        style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off"
        name="client" size="30" />
      <button class="button">Search</button>
    </form>
    <?php

    if (isset($_POST['client2'])) {
      include(__DIR__ . '/find_musa_refresh.php');
    }






    if (isset($_POST['client'])) {
      $code = $_POST['client'];

      $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
      $retvalper = mysqli_query($link, $defper);
      if (!$retvalper) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $id = $defrowper['patient_id'];
      }

      if (!empty($id))

        include(__DIR__ . '/find_existing.php');
      else
        include(__DIR__ . '/find_musa.php');
    }

    ?>

















    <br />
  </div>

</body>

</html>