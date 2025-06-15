<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
$period = "may-2025";
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <title>DATA COLLECTION TOOL ON UTMS-AUGUST 2019</title>
    <?php
    include(__DIR__ . '/../link.php');
    include(__DIR__ . '/function.php');
    $date2 = date("Y-m-t", strtotime($period));

    ?>
</head>

<body>
    <?php
    $med1 = "SELECT *  FROM address ";
    $retvalmed1 = mysqli_query($link, $med1);
    if (! $retvalmed1) {
        die('Could not get data: ' . mysqli_error($link));
    }
    while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
        $ds = $rowmed1['district'];
        $hc = $rowmed1['hc'];
    }
    ?>
    REPUBLIC OF RWANDA <br />
    <img src="../img/header.JPG" /><br />
    MINISTRY OF HEALTH<br />
    <?php echo $ds; ?> DISTRICT<br />
    <?php echo $hc; ?> HC<br />
    <br />

    MOIS DE:<?php echo $period ?>
    <!---------------------------------------------------------------------------------------------------------------------->
    <table width="0" style="font-size:15px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="3">
        <tr bgcolor="#CCCCCC">
            <td rowspan="" width="20"><strong>NO</strong></td>
            <td><strong>INDICATION</strong></td>
            <?php
            for ($d1 = 1; $d1 <= 31; $d1++) {
                echo '<td><strong>' . $d1 . '</strong></td>';
            }
            ?>
            <td rowspan="" width="20"><strong>TOTAL</strong></td>
        </tr>
        <!---------------------------------------------------------------------------------------------------------------------->

        <?php
        columner(1, 'CARNET', $period, 322);
        columner(1, 'CARNET', $period, 292);
        columner(1, 'CARNET', $period, 70);
        columner(1, 'CARNET', $period, 290);
        ?>
    </table> <br>
</body>

</html>