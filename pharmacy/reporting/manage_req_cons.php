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
      createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <div class="row">
        <?php include(__DIR__ . '/../../link.php');  ?>
        <div style="">
          <em>New Requisition</em>
          <hr />
          <table width="200" border="0">
            <form action="cons-req-rec.php" method="post">
              <tr>
                <td>CODE:</td>
                <td bgcolor="#EEEEEE">
                  <?php
                  $code = 0;
                  $confirmed = 0;
                  $per = "SELECT req_number,confirmed  FROM req_code_consum_rec ORDER BY time DESC LIMIT 1";
                  $retvalper = mysqli_query($link, $per);
                  if (! $retvalper) {
                    die('Could not get data: 59 ' . mysqli_error($link));
                  }
                  while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
                    $confirmed = $rowper['confirmed'];
                    $code = $rowper['req_number'];
                  }
                  if ($confirmed > 0)
                    $code = $code + 1;
                  ?>
                  <?php echo $code; ?> <input type="hidden" name="code" value="<?php echo $code; ?>" /></td>
              </tr>
              <tr>
                <td>Date:</td>
                <td><input type="date" name="date" value="<?php echo date('Y-m-d') ?>" /></td>
              </tr>
              <tr>
                <td>Comment</td>
                <td><textarea name="comment" rows="1" cols="29"></textarea></td>
              </tr>
              <tr>
                <td></td>
                <td><button class="button"><span>Add</span></button></td>
              </tr>
            </form>
          </table>
        </div>
        <iframe src="cons-req_view_rec.php" class="test" style="border:0px solid #CCC;width:100%;height:100%;"></iframe>
</body>
<!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
</div>

</div>
</div>
</body>

</html>