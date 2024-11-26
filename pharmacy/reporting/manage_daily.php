<?php
session_start();
include 'functions.php'; // Include functions file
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

    .period {
      width: 200px;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      box-sizing: border-box;
      margin: 4px 2px;
    }

    .button {
      background-color: #4CAF50;
      border: none;
      color: white;
      padding: 10px 20px;
      text-align: center;
      text-decoration: none;
      display: inline-block;
      font-size: 16px;
      margin: 4px 2px;
      cursor: pointer;
    }
  </style>
</head>

<body>
  <?php
  include "../section/sidenav-reporting.html";

  $periods = getPeriods();

  $period = isset($_POST['period']) ? $_POST['period'] : '';
  ?>

  <div class="container-fluid">
    <div class="container" style="height: 95vh; overflow: auto;">
      <!-- header section -->
      <?php
      require "../../php/header.php";
      createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
      ?>
      <!-- header section end -->

      <!-- form content -->
      <form action="" method="POST">
        <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
          <tr>
            <td>MONTH:&nbsp;&nbsp;&nbsp;</td>
            <td>
              <select name="period" class="period">
                <?php foreach ($periods as $periodOption) : ?>
                  <option value="<?php echo htmlspecialchars($periodOption); ?>" <?php echo ($period == $periodOption) ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($periodOption); ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </td>
            <td>
              <button class="btn btn-success m-1"><span>Go</span></button>
            </td>
          </tr>
        </table>
        <hr />
      </form>

      <?php if ($period) : ?>
        <?php
        $da = date("t", strtotime($period));
        $col = $da + 3;
        ?>

        <table width="0" style="font-size:15px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="3">
          <tr bgcolor="#BDF">
            <td colspan="<?php echo $col; ?>">
              <strong>
                <center><?php echo 'MONTH: ' . strtoupper($period); ?></center>
              </strong>
            </td>
          </tr>
          <tr bgcolor="#CCCCCC">
            <td width="20"><strong>NO</strong></td>
            <td><strong>INDICATION</strong></td>
            <?php for ($d1 = 1; $d1 <= $da; $d1++) : ?>
              <td><strong><?php echo $d1; ?></strong></td>
            <?php endfor; ?>
            <td><strong>TOTAL</strong></td>
          </tr>
          <?php
          $items = getItemsAndDescriptions($period); //function from functions file

          foreach ($items as $index => $item) {
            $i = $index + 1;
            echo $i % 2 == 0 ? '<tr bgcolor="#D9FFD9">' : '<tr>';
            echo '<td>' . $i . '</td>';
            echo '<td>' . htmlspecialchars($item->description) . '</td>';

            $date = date("Y-m-01", strtotime($period));
            $date2 = date("Y-m-t", strtotime($period));

            while ($date <= $date2) {
              $quantities = getQuantities($item->item, $date, $item->description); //function from functions file
              $quantity = 0;
              foreach ($quantities as $q) {
                $quantity += $q->sum;
              }
              echo '<td><strong>';
              if($quantity==0) echo '';
              else
              echo htmlspecialchars($quantity);
              echo '</strong></td>';

              $date = date("Y-m-d", strtotime($date . ' +1 day'));
            }

            $total = getTotalQuantity($item->item, $period); //function from functions file
            echo '<td align="right"><font color="#FF0000"><strong>' . htmlspecialchars($total->tot) . '</strong></font></td>';
            echo '</tr>';
          }
          ?>
        </table>
      <?php endif; ?>
    </div>
  </div>
</body>

</html>