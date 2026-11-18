<!DOCTYPE html PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="refresh" content="">
  <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
  <script type="text/javascript" src="highslide/highslide-with-html.js"></script>
  <link rel="stylesheet" type="text/css" href="highslide/highslide.css" />
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <link href="dist/css/style.min.css" rel="stylesheet">
  <link href="../css/medisoft.css" rel="stylesheet" type="text/css" media="screen" />
  <title>.::MEDICAMENTS</title>

  <?php
  error_reporting(E_ERROR | E_PARSE);
  include(__DIR__ . '/link.php');
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>

</head>

<body>
  <div class="row">
    <div class="col-lg-6">
      <h3> Create Views</h3>
      <table bgcolor="#CCC">
        <form action="musa_form1.php" method="post">
          <tr>
            <th>Create Views:</th>
            <td><input type="text" placeholder="Create views" name=""></td>
            <td><button class="button"><span>OK</span></button></td>
          </tr>
          <tr>
            <th>Period :</th>
            <td><select class="form-select" id="" name="">
                <option>January</option>
                <option>February</option>
                <option>March</option>
                <option>April</option>
                <option>May</option>
                <option>June</option>
                <option>July</option>
                <option>August</option>
                <option>September</option>
                <option>October</option>
                <option>November</option>
                <option>December</option>
              </select></td>
            <td><button class="button"><span>OK</span></button></td>
          </tr>
        </form>
      </table>
    </div>
  </div>
</body>

</html>