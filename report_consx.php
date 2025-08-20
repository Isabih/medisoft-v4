<!DOCTYPE html
    PUBLIC "-//W3C//Dth XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/Dth/xhtml1-transitional.dth">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <link rel="shortcut icon" href="img/favicon.ico" type="image/x-icon" />
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="bootstrap/css/jquery.dataTables.min.css">
    <link href="bootstrap/css/jquery.dataTables.min.css">


    <marquee behavior="slide" direction="left" scrollamount="3">
        <title>.::DIAGNOSTIC/EXAM REPORT::.</title>
    </marquee>
    <link href="dist/css/style.min.css" rel="stylesheet">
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
            right: 20px;
            transition: 0.5s;
        }

        /* .button:hover span { padding-right: 25px;} */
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
    <?php
    include(__DIR__ . '/link.php');
    session_start();
    if (!$_SESSION['valid_user']) {
        header("Location: login.php");
        exit;
    }
    ?>
</head>

<body style="overflow:auto;">
    <h3> Diagnostic par utilisateur</h3>
    <table width="0" bgcolor="#CCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0"
        cellpadding="0">
        <form action="report_consx.php" method="post">
            <tr>
                <td>
                    <?php
                    $products = "SELECT DISTINCT user,fullname  FROM orders,users WHERE orders.user=users.id  ORDER BY orders.user ASC  ";
                    echo '<select class="form-control" style="width:200px;" name="user">';
                    $retval = mysqli_query($link, $products);
                    if (!$retval) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                        echo '<option  value="' . $row['user'] . '">' . $row['fullname'] . '</option>';
                    }
                    echo '</select>';
                    ?>
                </td>
                <td>&nbsp;Period:&nbsp;&nbsp; From&nbsp;</td>
                <td><input type="date" size="10" value="<?php echo date('Y-m-d') ?>"
                        name="p1">&nbsp;&nbsp;To&nbsp;<input type="date" size="10" value="<?php echo date('Y-m-d') ?>"
                        name="p2"></td>
                <td><button class="button"><span>OK</span></button></td>
            </tr>
        </form>
    </table>
    <hr />
    <center>
        <table width="99%" border="1" id="reportConsTable" class="display">
            <thead>
                <tr bgcolor="#AAD5FF">
                    <?php
                    error_reporting(E_ERROR | E_PARSE);
                    if (isset($_POST['p1']) && ($_POST['p2'])) {
                        $user = $_POST['user'];
                        $p1 = $_POST['p1'];
                        $p2 = $_POST['p2'];
                        echo '<th colspan="6"><center>From <i><u>' . $p1 . '</u></i>&nbsp; To &nbsp;<i><u>' . $p2 . '</u></i></center></th>';
                    }
                    ?>
                </tr>
                <tr bgcolor="#CCC">
                    <th>No</th>
                    <th>&nbsp;CLIENT ID</th>
                    <th>&nbsp;BENEFICIARY</th>
                    <th>&nbsp;EXAMS</th>
                    <th>&nbsp;RESULTS</th>
                    <th>&nbsp;DIAGNOSIS</th>
                </tr>
            </thead>
            <tbody>

                <?php
                $i = 0;
                $j = 0;
                $tot = 0;
                if (isset($_POST['p1']) && ($_POST['p2'])) {

                    $med = "SELECT DISTINCT 
    orders.client_id AS client_id,
    patients.beneficiary,
    orders.date
FROM orders
JOIN patients ON orders.client_id = patients.patient_id
WHERE orders.user = '$user'
  AND orders.date BETWEEN '$p1' AND '$p2'
ORDER BY orders.date;
";
                    $retvalmed = mysqli_query($link, $med);
                    if (!$retvalmed) {
                        die('Could not get data: ' . mysqli_error($link));
                    }
                    while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                        $i++;
                        $client = $rowmed['client_id'];
                        $ben = $rowmed['beneficiary'];
                        $datex = $rowmed['date'];
                        //echo '<tr>
                        if ($i % 2 == 0)
                            echo '<tr bgcolor="#D9FFD9">';
                        else
                            echo '<tr>';
                        echo '<td>' . $i . '</td>';
                        echo '<td>' . $client . '</td>';
                        echo '<td>' . $ben . '</td>';
                        echo '<td>';
                        $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2'";
                        $retval = mysqli_query($link, $products);
                        if (!$retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                            $j++;
                            $itm = $row['item'];
                            echo '<div style=" border-bottom:1px solid #000;"><b>&nbsp;- ' . $row['act'] . '</b>';

                            $pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$client' ";
                            $retval1 = mysqli_query($link, $pos);
                            if (!$retval1) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                $azm = $rowp['pos_neg_result'];
                                $azc = $rowp['comment'];
                            }
                            if ($azm == 1) {
                                echo '<b>(<font color="red">Positive</font>)</b></div>';
                                '</b><br>';
                            } elseif ($azm == 0) {
                                echo '<b>(<font color="green">Negative</font>)</b></div>';
                                '</b><br>';
                            } else {
                                echo '<b>(<font color="blue">' . $azc . '</font>)</b></div>';
                                '</b><br>';
                            }
                            // echo'<br>';			 				  
                        }

                        echo '</td>';
                        echo '<td>';
                        $products = "SELECT * FROM orders,acts WHERE orders.item=acts.act_id AND client_id=$client AND orders.type='laboratoire' AND orders.date BETWEEN '$p1' AND '$p2'";
                        $retval = mysqli_query($link, $products);
                        if (!$retval) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                            $j++;
                            $itm = $row['item'];
                            //echo'<div style=" border-bottom:1px solid #000;"><b>&nbsp;- '.$row['act'].'<b/>';     

                            $pos = "SELECT pos_neg_result,comment FROM lab_results WHERE exam_id='$itm' AND client_id='$client' ";
                            $retval1 = mysqli_query($link, $pos);
                            if (!$retval1) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($rowp = mysqli_fetch_array($retval1, MYSQLI_ASSOC)) {
                                $azm = $rowp['pos_neg_result'];
                                $azc = $rowp['comment'];
                            }
                            if ($azm == 1) {
                                echo '<div style=" border-bottom:1px solid #000;"><b>(<font color="red">Positive</font>)</b></div>';
                                '</b><br>';
                            } elseif ($azm == 0) {
                                echo '<div style=" border-bottom:1px solid #000;"><b>(<font color="green">Negative</font>)</b></div>';
                                '</b><br>';
                            } else {
                                echo '<div style=" border-bottom:1px solid #000;"><b>(<font color="blue">' . $azc . '</font>)</b></div>';
                                '</b><br>';
                            }
                            //echo'<br>';			 				  
                        }
                        echo '</td>';
                        echo '<td>';
                        $med1 = "SELECT diagnostic FROM diag_client,diagnostic WHERE diag_client.client_id ='$client' AND diag_client.diag_id=diagnostic.id AND diag_client.date BETWEEN '$p1' AND '$p2' ";
                        $retvalmed1 = mysqli_query($link, $med1);
                        if (!$retvalmed1) {
                            die('Could not get data: ' . mysqli_error($link));
                        }
                        while ($rowmed1 = mysqli_fetch_array($retvalmed1, MYSQLI_ASSOC)) {
                            echo '- ' . $rowmed1['diagnostic'] . '<br>';
                        }
                        echo '</td>';
                        echo '</tr>';
                    }
                }
                ?>

            </tbody>

        </table>
    </center>
    <br />
    <script src="js/jquery.dataTables.min.js"></script>
    <script src="js/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#reportConsTable').DataTable();
        });
    </script>
</body>

</html>