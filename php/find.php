<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.css">
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">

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
  include(__DIR__ . '/../link.php');

  ?>

  <div style=" width:95%; overflow:auto; box-shadow: 0px 0px 0px 0px #000; border: 0px solid #09F; position:absolute; background-color:#FFF; left: 4px;">
    <div class="m-1 p-1">
      <form action="" method="post">
        <input type="text" placeholder="Insurance code, name," style="border: 1px solid #069;  height:30px; padding-left:30px;  font-size:16px;" autocomplete="off" name="client" size="30" />
        <button class="button">Search</button>
      </form>
    </div>
    <?php

    if (isset($_POST['client2'])) {
      include(__DIR__ . '/find_musa_refresh.php');
    }
    if (isset($_POST['client'])) {
      $code = $_POST['client'];
      $service = $_GET['service'];

      $defper = "SELECT * FROM patients WHERE insurance_code='$code' OR patient_id='$code' OR beneficiary LIKE'%$code%'  LIMIT 1";
      $retvalper = mysqli_query($link, $defper);
      if (!$retvalper) {
        die('Could not get data: ' . mysqli_error($link));
      }


      while ($defrowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
        $id = $defrowper['patient_id'];
      }

      if (!empty($id))

        include(__DIR__ . '/search/find_existing.php');
      else
        include(__DIR__ . '/find_musa.php');
    }

    ?>

    <br />
  </div>

</body>

</html>