<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link href="dist/css/style.min.css" rel="stylesheet">
    <title>.::MEDICAMENTS</title>
    <?php
  error_reporting(E_ERROR | E_PARSE);
  session_start();
  if (!$_SESSION['valid_user']) {
    header("Location: login.php");
    exit;
  }
  ?>
    <?php
  include('../../link.php');
  ?>
    <style>
    .coment:hover {
        box-shadow: 0px 0px 10px 0px #000;
        background-color: #C5E2E2;
    }

    .button {
        border: hidden;
        display: inline-block;
        border-radius: 4px;
        background-color: #069;
        color: #FFF;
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
        content: 'OK';
        position: absolute;
        opacity: 0;
        top: 0;
        right: -20px;
        transition: 0.5s;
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
    </style>
</head>

<body>
    <div class="row">
        <div class="col-md-5">
            <h3> Find an invoice</h3>
            <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;"
                cellspacing="0" cellpadding="0">
                <form action="d.php" method="post">
                    <tr>
                        <th>RECEIPT#</th>
                        <td><input type="text" value="" name="receipt"></td>
                        <td><button class="button"><span>OK</span></button></td>
                    </tr>
                </form>
            </table>
        </div>
        <div class="col-md-6">
            <h3> Receipt printed </h3>

            <table width="0" bgcolor="#CCCCCC" border="0"
                style="font-size:15px; border-collapse: collapse;padding: 3px;" cellspacing="0" cellpadding="0">
                <form action="" method="post">
                    <tr>
                        <th>Date :</th>
                        <td><input type="date" value="<?= date('Y-m-d') ?>" name="finder"></td>
                        <td><button class="button"><span>OK</span></button></td>
                    </tr>
                </form>
            </table>
            <div class="coment" style="padding: 5px; border-radius: 10px; box-shadow: 20px;">
                <center>
                    <table style="font-size:11px; border-collapse: collapse;" width="0" border="1" bordercolor="#999999"
                        cellspacing="0" cellpadding="0">
                        <tr bgcolor="#CCCCCC">
                            <td><strong>No</strong></td>
                            <td><strong>NAMES</strong></td>
                            <td><strong>CODE</strong></td>
                            <td><strong>REC#</strong></td>
                            <td><strong>ITEMS</strong></td>
                            <td><strong>TOT</strong></td>
                            <td><strong>DATE</strong></td>
                            <td><strong>USER</strong></td>
                        </tr>
                        <?php


            // Pagination logic
            $limit = 125; // Number of rows per page
            $offset = ($page - 1) * $limit;
            $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

            if (isset($_POST['finder']) || $_GET['finder']) {
              $today = $_POST['finder'];
              // Get the starting receipt_id for the current page
              $start_receipt_id_query = "SELECT receipt_id FROM receipts WHERE receipt_date='$today' AND active>0 ORDER BY receipt_id DESC LIMIT 1 OFFSET " . (($page - 1) * $limit);
              $start_receipt_id_result = mysqli_query($link, $start_receipt_id_query);
              $start_receipt_id_row = mysqli_fetch_array($start_receipt_id_result, MYSQLI_ASSOC);
              $start_receipt_id = $start_receipt_id_row['receipt_id'] ?? 0;

              // Modified query for pagination
              $products = "SELECT DISTINCT receipt_id FROM receipts WHERE receipt_date='$today' AND active>0 AND receipt_id <= $start_receipt_id ORDER BY receipt_id DESC LIMIT $limit";
              $retval = mysqli_query($link, $products);
              if (!$retval) {
                die('Could not get data: ' . mysqli_error($link));
              }
              $j = ($page - 1) * $limit + 1; // Adjust numbering for pagination
              while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                $date = $_POST['finder'];
                if ($j % 2 == 0) {
                  echo '<tr bgcolor="#D9FFD9">';
                } else {
                  echo '<tr>';
                }
                echo '<td>' . $j++ . '</td>';
                include('copy2.php');
              }
            }
            echo '</tr></table></center>';
            ?>

                        <!-- Pagination links -->
                        <div class="pagination my-4">
                            <center>
                                <?php
                if (isset($_POST['finder']) || $_GET['finder']) {
                  $today = $_POST['finder'];
                  // Get total number of records for pagination
                  $count_query = "SELECT COUNT(DISTINCT receipt_id) AS total FROM receipts WHERE receipt_date='$today' AND active>0";
                  $count_result = mysqli_query($link, $count_query);
                  $count_row = mysqli_fetch_array($count_result, MYSQLI_ASSOC);
                  $total_records = $count_row['total'];
                  $total_pages = ceil($total_records / $limit);

                  // Display pagination links
                  for ($i = 1; $i <= $total_pages; $i++) {
                    if ($i == $page) {
                      echo "<strong>$i</strong> ";
                    } else {
                      echo "<a href='?page=$i'&finder=$today' class='btn btn-secondary' style='text-decoration:none'>$i</a> ";
                    }
                  }
                }
                ?>
                            </center>
                        </div>
            </div>
        </div>
    </div>
</body>

</html>