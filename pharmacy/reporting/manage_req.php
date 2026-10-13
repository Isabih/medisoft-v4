<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Laboratory - Home</title>
  <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
  <script src="../../bootstrap/js/jquery.min.js"></script>
  <script src="../../bootstrap/js/bootstrap.min.js"></script>
  <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
  <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
  <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
  <link rel="stylesheet" href="../../css/sidenav-home.css">
  <link rel="stylesheet" href="../../css/home-sidenav.css">

  <style>
    body {
      margin: 0;
      padding: 0;
      background-image: url('../../img/31.jpg');
      background-size: cover;
      background-attachment: fixed;
      font-family: 'Arial', sans-serif;
    }

    tr:hover {
      border: 1px solid #F00;
    }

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
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
  <?php include "../section/sidenav-reporting.html"; ?>
  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      require "../../link.php";
      createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <!-- <div class="row"> -->
      <div class="container mt-5">
        <h2 class="mb-2"><em><b>New Requisition</b></em></h2>
        <hr>
        <form action="req.php" method="post">
            <div class="form-group row">
                <label for="code" class="col-sm-2 col-form-label">CODE:</label>
                <div class="col-sm-3 bg-light p-2">
                    <?php
                    $code = 0;
                    $confirmed = 0;
                    $per = "SELECT req_number,confirmed FROM req_code ORDER BY time DESC LIMIT 1";
                    $retvalper = mysqli_query($link, $per);
                    if (!$retvalper) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                        $confirmed = $rowper['confirmed'];
                        $code = $rowper['req_number'];
                    }
                    if ($confirmed > 0)
                        $code = $code + 1;
                    ?>
                    <b><?php echo $code; ?></b>
                    <input type="hidden" name="code" value="<?php echo $code; ?>" />
                </div>
            </div>
            <div class="form-group row">
                <label for="date" class="col-sm-2 col-form-label">Date:</label>
                <div class="col-sm-3">
                    <input type="date" id="date" name="date" class="form-control" value="<?php echo date('Y-m-d') ?>" />
                </div>
            </div>
            <div class="form-group row">
                <label for="comment" class="col-sm-2 col-form-label">Comment:</label>
                <div class="col-sm-3">
                    <textarea id="comment" name="comment" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="form-group row">
                <div class="col-sm-3 offset-sm-2">
                    <button type="submit" class="btn btn-primary">Add</button>
                </div>
            </div>
        </form>
    </div>
        <iframe src="req_view.php" class="test" style="border:0px solid #CCC;width: 100%; height: 300px;"></iframe>
        <!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
      </div>

    </div>
  <!-- </div> -->
</body>

</html>

