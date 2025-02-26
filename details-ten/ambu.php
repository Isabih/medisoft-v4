<?php 
  include('../link.php');
  $id = $_GET['id'];
  $insu = $_GET['insu'];
  $date = $_GET['date'];
  $service = $_GET['service'];
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
  <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
  <title>Untitled Document</title>
  <link rel="stylesheet" href="../bootstrap/css/bootstrap.min.css">
  <script src="../search/jquery.js" type="text/javascript"></script>
  <style>
    .button {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      background-color: #096;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 10px;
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

    .button1 {
      border: hidden;
      display: inline-block;
      border-radius: 4px;
      color: #FFFFFF;
      text-align: center;
      font-size: 16px;
      padding: 3px;
      width: auto;
      transition: all 0.5s;
      cursor: pointer;
      margin: 2px;
      background-image: url(img/print-button.png);
      background-repeat: no-repeat;
    }

    .button1 span {
      cursor: pointer;
      display: inline-block;
      position: relative;
      transition: 0.5s;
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
  <!-- <center> -->
    <form action="../consultation/actesadd.php" method="POST">
      <table>
        <tr>
          <td>
            <?php
            $products = "SELECT* FROM acts WHERE type='ambulance' ORDER BY act DESC  ";
            echo '<select class="form-control border border-success" style="width:300px;" name="product">
			<option value=""></option>';
            $retval = mysqli_query($link, $products);
            if (!$retval) {
              die('Could not get data: ' . mysqli_error($link));
            }
            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
              echo '<option  value="' . $row['act_id'] . '">' . $row['act'] . '</option>';
            }
            echo '</select>';
            ?>
          </td>
          <input type="hidden" value="<?php echo $id; ?>" name="id" />
          <input type="hidden" value="<?php echo $insu; ?>" name="insu" />
          <input type="hidden" value="<?php echo $date; ?>" name="date" />
          <input type="hidden" value="<?php echo $service; ?>" name="service" />
          <td><input class="form-control border border-success" type="text" size="3" placeholder='KM' name="qtty" /></td>
          <td><button  class="btn btn-success"><span>+</span></button></td>
        </tr>
      </table>
    </form>
  <!-- </center> -->
</body>

</html>