<?php
session_start();
include __DIR__ . '/functions.php';
ini_set('display_errors', 1);
error_reporting(E_ALL);
?>
<!DOCTYPE html>
<html lang="en" dir="ltr">

<head>
  <meta charset="utf-8">
  <title>Pharmacy - Daily</title>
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
      createHeaderPharmacy('home', $_SESSION['name'], $_SESSION['post']);
      ?>

      <form action="" method="POST">
        <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
          <tr>
            <?php
            $periods = getPeriods();

            $selectedPeriod = isset($_POST['period']) ? $_POST['period'] : '';
            ?>
            <td>MONTH:&nbsp;&nbsp;&nbsp;</td>
            <td>
              <select name="period" class="period">
                <?php
                if (!empty($periods)) {
                  foreach ($periods as $periodOption) : ?>
                    <option value="<?php echo htmlspecialchars($periodOption, ENT_QUOTES, 'UTF-8'); ?>"
                      <?php echo ($selectedPeriod == $periodOption) ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($periodOption, ENT_QUOTES, 'UTF-8'); ?>
                    </option>
                <?php endforeach;
                } else {
                  echo '<option disabled>No periods available</option>';
                }
                ?>
              </select>
            </td>
            <td>
              <button class="btn btn-success m-1"><span>Go</span></button>
            </td>
          </tr>
        </table>
        <hr />
      </form>

      <?php
      if ($selectedPeriod) :
        $da = date("t", strtotime($selectedPeriod));
        $col = $da + 3;
      ?>

        <table width="0" style="font-size:15px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="3">
          <tr bgcolor="#BDF">
            <td colspan="<?php echo $col; ?>">
              <strong>
                <center><?php echo 'MONTH: ' . strtoupper($selectedPeriod); ?></center>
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
          $items = getItemsAndDescriptions($selectedPeriod); //function from functions file

          foreach ($items as $index => $item) {
            $i = $index + 1; // Incremental row index
            $rowBgColor = $i % 2 == 0 ? '#D9FFD9' : '#FFFFFF';
            echo '<tr bgcolor="' . $rowBgColor . '">';

            echo '<td>' . $i . '</td>';
            echo '<td>' . htmlspecialchars($item['description'] ?? '') . '</td>';  // Fixed line

            $startDate = date("Y-m-01", strtotime($selectedPeriod)); // First day of the month
            $endDate = date("Y-m-t", strtotime($selectedPeriod)); // Last day of the month

            $totalQuantity = 0;

            while ($startDate <= $endDate) {
              $quantities = getQuantities($item['item'], $startDate, $item['description']); // Fixed line

              $quantity = 0;
              foreach ($quantities as $q) {
                $quantity += $q['sum'];  // Fixed line for array access
              }

              echo '<td><strong>';
              echo ($quantity == 0) ? '' : htmlspecialchars($quantity);
              echo '</strong></td>';

              // Move to the next day
              $startDate = date("Y-m-d", strtotime($startDate . ' +1 day'));
            }

            $total = getTotalQuantity($item['item'], $selectedPeriod); // Fixed line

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