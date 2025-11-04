<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>DATA COLLECTION TOOL ON UTMS</title>

    <?php
    error_reporting(E_ERROR | E_PARSE);
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }
    ?>

    <?php
    ini_set('memory_limit', '500M');
    ini_set('max_execution_time', 30000);
    ?>

    <style>
    table {
        width: 80%;
        border-collapse: collapse;
        margin: 20px auto;
    }

    th,
    td {
        padding: 8px;
        text-align: center;
        border: 1px solid #ddd;
        font-size: 12px;
    }

    th {
        background-color: rgb(7, 190, 120);
    }

    tr:nth-child(even) {
        background-color: rgb(7, 190, 120);
    }

    tr:hover {
        background-color: #f1f1f1;
    }

    .calendar th,
    .calendar td {
        width: 3%;
    }
    </style>
</head>

<body>
<<<<<<< HEAD
    <<<<<<< HEAD <?php require '../../../link.php'; ?>=======<?php require __dir__ . '../../../link.php'; ?>>>>>>>>
        f69b0312466f84356b08a4ac46e6f7ce7a4b0bad
=======
    <?php require '../../../link.php'; ?>
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

        <?php
        if (isset($_POST['period'])) {
            $period = $_POST['period'];
            $date = date("Y-m-d", strtotime($period));
            $date2 = date("Y-m-t", strtotime($period));
        } else {
            echo "<p>Error: No period selected.</p>";
            exit;
        }

        $med1 = "SELECT * FROM address";
        $retvalmed1 = mysqli_query($link, $med1);
        if (!$retvalmed1) {
            die('Could not get data: ' . mysqli_error($link));
        }
        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
            $ds = $rowmed1['district'];
            $hc = $rowmed1['hc'];
        }
        ?>

        <h3>REPUBLIQUE DU RWANDA</h3>
        <img src="../../../img/header.JPG" /><br />
        <h4>MINISTERE DE LA SANTE</h4>
        <h4><?php echo $ds; ?> DISTRICT</h4>
        <h4><?php echo $hc; ?> HC</h4>

        <h3>MOIS DE: <?php echo $period; ?></h3>

        <table class="calendar">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item Name</th>
                    <?php
                    $daysInMonth = date('t', strtotime($period));
                    for ($i = 1; $i <= $daysInMonth; $i++) {
                        echo "<th><center>$i</center></th>";
                    }
                    ?>
                    <th>
                        <center>Total</center>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php
                require __dir__ . 'logic.php';

                $calendarData = displayDataForMonth($link, $date, $date2);

                $grandTotalAmount = 0;
                $itemCounter = 1;

                foreach ($calendarData as $itemName => $item_data) {
                    $itemGrandTotal = $item_data['total'];

                    // Get original $item from receipt if itemName is empty
                    $originalItem = isset($item_data['original_item']) ? $item_data['original_item'] : '';

                    echo "<tr>";
                    echo "<td><center>$itemCounter</center></td>";
                    echo "<td><strong>" . (!empty($itemName) ? $itemName : $originalItem) . "</strong></td>";

                    for ($day = 1; $day <= $daysInMonth; $day++) {
                        $dayFormatted = str_pad($day, 2, '0', STR_PAD_LEFT);
                        if (isset($item_data['daily'][$dayFormatted])) {
                            $dailyTotal = $item_data['daily'][$dayFormatted]['total'];
                            echo "<td><center>$dailyTotal</center></td>";
                        } else {
                            echo "<td>0</td>";
                        }
                    }

                    $grandTotalAmount += $itemGrandTotal;
                    echo "<td><strong>$itemGrandTotal</strong></td>";
                    echo "</tr>";

                    $itemCounter++;
                }
                ?>
<<<<<<< HEAD
=======
                <th>
                    <center>Total</center>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php
            require 'logic.php';
>>>>>>> 4a77413c47ed591c1b1e674dfa619b9dcf8485bd

                <tr>
                    <td colspan="2"><strong>Grand Total</strong></td>
                    <td colspan="<?php echo $daysInMonth; ?>"></td>
                    <td><strong><?php echo $grandTotalAmount; ?></strong></td>
                </tr>
            </tbody>
        </table>
</body>

</html>