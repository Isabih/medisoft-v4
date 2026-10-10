<?php
ini_set('memory_limit', '500M');
ini_set('max_execution_time', 30000);
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <style>
        tr:hover {
            border: 2px solid #BFF;
        }

        td:hover {
            border: 2px solid #F00;
        }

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
    <title>DATA COLLECTION TOOL ON UTMS-AUGUST 2019</title>
    <?php
    // error_reporting(1|0);
    include(__DIR__ . '/../link.php');
    if (isset($_POST['period'])) {
        $period = $_POST['period'];
    }
    ?>
</head>

<body>
    <?php
    echo '<form action="journal3.php" method="POST" target="_blank">
          <table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
          <tr>
          <td>MONTH:&nbsp;&nbsp;&nbsp;</td>';
    echo "<td><select name='period' >";
    $med = "SELECT DISTINCT period FROM orders ORDER BY date DESC"; // get the date 
    $retval = mysqli_query($link, $med);
    if (!$retval) {
        die('Could not get data1: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
    }

    /*if(isset($_POST['period']))
            {  $period=$_POST['period'];  }*/

    echo '</select></td>
          <td><button class="button" ><span>Go </span></button></form>&nbsp;&nbsp;</td>
          </tr></table><hr />';
    ?>
    <!-- </td>
    </tr>
    </table> -->
    <?php
    $da = date("t", strtotime($period));
    $col = $da + 3;
    ?>
    <table width="0" style="font-size:15px; border-collapse: collapse;" border="1" cellspacing="0" cellpadding="3">
        <tr bgcolor="#BDF">
            <td colspan="<?php echo $col; ?>"><strong>
                    <center><?php echo 'MONTH: ' . strtoupper($period); ?></center>
                </strong></td>
        </tr>
        <tr bgcolor="#CCCCCC">
            <td rowspan="" width="20"><strong>NO</strong></td>
            <td><strong>INDICATION</strong></td>
            <?php
            for ($d1 = 1; $d1 <= $da; $d1++) {
                echo '<td><strong>' . $d1 . '</strong></td>';
            }
            ?>
            <td><strong>TOTAL</strong></td>
        </tr>
        <?php
        $date = date("Y-m-d", strtotime($period));
        $date2 = date("Y-m-t", strtotime($period));
        while ($date <= $date2) {
            $i = 0;
            //$medx="SELECT DISTINCT item,description FROM orders,products WHERE orders.item=products.prod_id AND orders.date='$date' AND orders.type='med' ORDER BY description";
            $medx = "SELECT DISTINCT item,name_consommable FROM orders,consommables WHERE orders.item=consommables.id AND orders.period='$period' AND orders.type='med' ORDER BY name_consommable";
            $query = $dbh->prepare($medx);
            $query->execute();
            $results = $query->fetchAll(PDO::FETCH_OBJ);
            if ($query->rowCount() > 0) {
                foreach ($results as $result) {
                    $mex = $result->item;
                    $podx = $result->name_consommable;

                    $i++;
                    if ($i % 2 == 0)
                        echo '<tr bgcolor="#D9FFD9">';
                    else
                        echo '<tr>';
                    echo '<td>' . $i . '</td>';
                    echo '<td>' . $podx . '</td>';
                    $datee = date("Y-m-d", strtotime($period));
                    $datee2 = date("Y-m-t", strtotime($period));
                    while ($datee <= $datee2) {
                        $med1 = "SELECT SUM(orders.quantity) AS sum, orders.unityp,consommables.id, consommables.qtty  FROM orders, consommables WHERE orders.type='med' AND orders.item='$mex' AND orders.date ='$datee' AND consommables.name_consommable='$podx'";
                        $qry = $dbh->prepare($med1);
                        $qry->execute();
                        $resultz = $qry->fetchAll(PDO::FETCH_OBJ);
                        if ($qry->rowCount() > 0) {
                            foreach ($resultz as $res) {
                                $pro_id = $res->id;
                                $conso = $res->sum;
                                $medcost = $res->sum * $res->unityp;
                                echo '<td><strong>' . $res->sum . '</strong></td>';
                            }
                        }
                        $datee++;
                    }
                    $summ = "SELECT item,name_consommable,SUM(quantity) AS tot FROM orders,consommables WHERE orders.item=consommables.id AND orders.period='$period' AND orders.type='med' AND orders.item='$mex' ORDER BY name_consommable";
                    $qr = $dbh->prepare($summ);
                    $qr->execute();
                    $resulz = $qr->fetchAll(PDO::FETCH_OBJ);
                    if ($qr->rowCount() > 0) {
                        foreach ($resulz as $resu) {

                            echo '<td align="right"><font color="#FF0000"><strong>' . $resu->tot . '</strong></font></td>';
                        }
                    }
                    echo '</tr>';
                    $date++;
                }
                echo '</table>';
            }
            break;
        }
        ?>
</body>