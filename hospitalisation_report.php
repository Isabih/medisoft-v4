<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>.::HOSPITALISATION::.</title>
    <?php
    error_reporting(E_ERROR | E_PARSE);
    ini_set('max_execution_time', 300000);
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }
    ?>

    <?php
    include('link.php');
    $tdue = 0;
    function gaby($insu, $code, $date, $cat)
    {
        include('link1.php');
        $tottm = 0;
        global $tot_insured;
        $tot_insured = 0;
        global $tot_not_insured;
        $tot_not_insured = 0;
        $tot = 0;
        global $due;
        $due = 0;
        $histo = "SELECT * FROM orders WHERE client_id=$code AND date='$date'"; // get the date 						  
        $retval1 = mysqli_query($con, $histo);
        if (!$retval1) {
            die('Could not get data: ' . mysqli_error($con));
        }
        while ($row1 = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
            $verified = $row1['verified'];
            $item = $row1['item'];
            $type = $row1['type'];
            $qtty = $row1['quantity'];
            $order = $row1['order_id'];
            $unitp = $row1['unityp'];
            $tot += $row1['unityp'] * $qtty;
            if ($cat == 1 && $insu == 'MUSA' && $type == 'ambulance') {
            } elseif ($cat !== 1 && $insu == 'MUSA' && $type == 'ambulance') {
                $produc = "SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-TM Ambulance(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')x10%=' . ($rw['quantity'] * $rw['unityp']) * 0.1 . '<br>';
                }
            } elseif ($insu !== 'MUSA' && $type == 'ambulance') {
                $produc = "SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '<br>';
                }
            }

            if ($type == 'soins' || $type == 'consultation' || $type == 'laboratoire' || $type == 'hospitalisation') {
                $produc = "SELECT acts.act,orders.quantity,orders.unityp FROM orders,acts WHERE orders.item=acts.act_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-' . $rw['act'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '<br>';
                }
            }

            if ($type == 'med') {
                $produc = "SELECT products.description,orders.quantity,orders.unityp FROM orders,products WHERE orders.item=products.prod_id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-' . $rw['description'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '<br>';
                }
            }
            if ($type == 'consommable') {
                $produc = "SELECT consommables.name_consommable,orders.quantity,orders.unityp FROM orders,consommables WHERE orders.item=consommables.id AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date' AND orders.order_id='$order'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-' . $rw['name_consommable'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '<br>';
                }
            }
            if ($type == 'TM') {
                $produc = "SELECT orders.item,orders.quantity,orders.unityp FROM orders WHERE orders.type='TM' AND orders.item='$item' AND orders.client_id='$code' AND orders.date='$date'";
                $retv = mysqli_query($con, $produc);
                if (!$retv) {
                    die('Could not get data:' . mysqli_error($con));
                }
                while ($rw = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    echo '-' . $rw['item'] . '(' . $rw['quantity'] . 'x' . $rw['unityp'] . ')=' . $rw['quantity'] * $rw['unityp'] . '<br>';
                }
            }
        }
    }
    ?>
    <style>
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
            content: 'OK';
            position: absolute;
            opacity: 0;
            top: 0;
            right: -20px;
            transition: 0.5s;
        }

        .button:hover span {
            /* padding-right: 25px; */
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

        .cl {
            padding: 5px;
            position: absolute;
            left: 5px;
            top: 100px;
        }

        .cl1 {
            box-shadow: 0px 0px 10px 0px #000;
            background-color: #C5E2E2;
            padding: 5px;
            border-radius: 10px;
            box-shadow: 20px;
            position: absolute;
            left: 400px;
            top: 120px;
        }

        .cl2 {
            box-shadow: 0px 0px 10px 0px #000;
            background-color: #C5E2E2;
            padding: 5px;
            border-radius: 10px;
            box-shadow: 20px;
            position: absolute;
            left: 200px;
            top: 120px;
        }

        .style1 {
            font-size: 16px;
            font-weight: bold;
        }
    </style>
</head>

<body bgcolor="">
    <center>
        <h3> HOSPITALISATION REPORT</h3>
        <table width="0" bgcolor="#CCCCCC" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
            cellpadding="0">
            <form action="hospitalisation_report.php" method="post">
                <tr>
                    <td>PERIOD:&nbsp;&nbsp;&nbsp;</td>
                    <td>
                        <select name='p1'>
                            <?php
                            $retval = mysqli_query($link, "SELECT DISTINCT period FROM orders ORDER BY period DESC");
                            if (!$retval) {
                                die('Could not get data1: ' . mysqli_error($link));
                            }
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
                            }
                            ?>
                        </select>
                    </td>
                    <td><button class="button"><span>OK</span></button></td>
                </tr>
            </form>
        </table>
        <table width="100%" bgcolor="" border="1" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
            cellpadding="0">
            <tr bgcolor="#CCCCCC">
                <td style="text-align:center;"><strong>No</strong></td>
                <td style="text-align:center;"><strong>CODE</strong></td>
                <td><strong>BENEFICIARY</strong></td>
                <td style="text-align:center;"><strong>INSURANCE</strong></td>
                <td><strong>D.O.B</strong></td>
                <td><strong>AGE</strong></td>
                <td><strong>PLAINTES</strong></td>
                <td><strong>DIAGNOSTICS</strong></td>
                <td><strong>AMBULANCE</strong></td>
                <td><strong>DATES</strong></td>
                <td><strong>ITEMS</strong></td>
            </tr>

            <?php
            if (isset($_POST['p1'])) {
                $p1 = $_POST['p1'];
            } else {
                $p1 = date('Y-m-d');
            }

            $i = 0;
            $analy = "SELECT  DISTINCT clients.client_id,clients.categorie, clients.beneficiary,clients.insurance,clients.age, orders.date, orders.time FROM clients, orders WHERE clients.client_id=orders.client_id AND orders.period='September-2024' AND orders.type='hospitalisation' ORDER BY orders.time, clients.client_id, clients.categorie, clients.beneficiary, clients.insurance, clients.age, orders.date DESC";
            $retvalanaly = mysqli_query($link, $analy);
            if (!$retvalanaly) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($rowanaly = mysqli_fetch_array($retvalanaly, MYSQLI_ASSOC)) {
                $code = $rowanaly['client_id'];
                $insu = $rowanaly['insurance'];
                $date = $rowanaly['date'];
                $cat = $rowanaly['categorie'];
                $agedate = $rowanaly['age'];
                $age = strtotime($agedate);
                $today = date('Y-m-d');
                $years = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30 / 12, 0);
                $months = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24 / 30, 0);
                $days = round((strtotime($today) - strtotime($agedate)) / 60 / 60 / 24, 0);
                $i++;
                if ($i % 2 == 0) {
                    echo '<tr bgcolor="#D9FFD9">';
                } else {
                    echo '<tr bgcolor="">';
                }
                echo '<td style="text-align:center;">' . $i . '</td>';
                echo '<td style="text-align:center;">' . $rowanaly['client_id'] . '</td>';
                echo '<td>' . strtoupper($rowanaly['beneficiary']) . '</td>';
                echo '<td style="text-align:center;">' . $rowanaly['insurance'] . '</td>';
                echo '<td style="text-align:center;">' . $years . '-' . $months . '-' . $days . '</td>';
                echo '<td style="text-align:center;">' . $years . 'years</td>';
                echo '<td style="padding-left:5px;">';

                if ($days <= 7) {
                    $retv = mysqli_query($link, "SELECT comment FROM evaluations_yellow WHERE pcmid=309 AND client_id=$code AND date='$date'");
                }

                if ($days >= 7 && $months < 2) {
                    $retv = mysqli_query($link, "SELECT comment FROM evaluations_red WHERE pcmid=222 AND client_id=$code AND date='$date'");
                }

                if ($months >= 2 && $years < 5) {
                    $retv = mysqli_query($link, "SELECT comment FROM evaluations WHERE pcmid=215 AND client_id=$code AND date='$date'");
                }

                if ($years >= 5) {
                    $retv = mysqli_query($link, "SELECT comment FROM evaluations_old WHERE indicator_id=9 AND client_id=$code AND date='$date'");
                }
                if (!$retv) {
                    die('Could not get data: ' . mysqli_error($con));
                }
                while ($ro = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    $plaintes = $ro['comment'];
                    echo $plaintes;
                }
                echo '</td>';
                echo '<td style="padding-left:5px;">';
                $retv = mysqli_query($link, "SELECT diagnostic FROM diag_client,diagnostic WHERE diagnostic.id=diag_client.diag_id AND client_id=$code AND date='$date'");
                if (!$retv) {
                    die('Could not get data: ' . mysqli_error($con));
                }
                while ($ro = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    $diag = $ro['diagnostic'];
                    echo $diag;
                }
                echo '</td>';
                echo '<td>';
                $retv = mysqli_query($link, "SELECT act FROM acts,orders WHERE acts.act_id=orders.item AND orders.date='$date' AND client_id=$code AND orders.type='ambulance'");
                if (!$retv) {
                    die('Could not get data: ' . mysqli_error($con));
                }
                while ($ro = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    $amb = $ro['act'];
                    echo $amb;
                }
                echo '</td>';
                echo '<td style="width:140px;">';
                $retv = mysqli_query($link, "SELECT DISTINCT entry_date,exit_date FROM hospital WHERE client_id=$code AND date='$date'");
                if (!$retv) {
                    die('Could not get data: ' . mysqli_error($con));
                }
                while ($ro = mysqli_fetch_array($retv, MYSQLI_ASSOC)) {
                    $entry = $ro['entry_date'];
                    $exit = $ro['exit_date'];
                    echo 'Entry date:&nbsp;' . $entry . '<br>';
                    echo 'Exit date:&nbsp;' . $exit . '<br>';
                }
                echo '</td>';
                echo '<td>'; //items				
                gaby($insu, $code, $date, $cat);
                echo '</td>';
            }
            echo '</tr>';
            ?>
        </table>
    </center>
    <script type="text/javascript" src="js/jquery.js"></script>
    <script type="text/javascript" src="js/bootstrap.js"></script>
    <script>
        $(document).ready(function () {
            $('#brand').change(function () {
                var brand_id = $(this).val();
                $.ajax({
                    url: "load_data.php",
                    method: "POST",
                    data: {
                        brand_id: brand_id
                    },
                    success: function (data) {
                        $('#show_product').html(data);
                    }
                });
            });
        });
    </script>
</body>

</html>