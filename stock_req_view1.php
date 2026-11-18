<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <script src="jquery.js"></script>
    <script type="text/javascript">
        $('document').ready(function() {
            $('#confirm').on('click', function() {
                $('#confirm').hide();
            });
        });
    </script>
    <style>
        .button {
            border: hidden;
            display: inline-block;
            border-radius: 4px;
            background-color: #333;
            color: #FFFFFF;
            text-align: center;
            font-size: 16px;
            padding: 3px;
            width: auto;
            transition: all 0.5s;
            cursor: pointer;
            margin: 2px;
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

        input,
        select {
            border: 1px solid #069;
            height: 22px;
            padding-left: 5px;
            font-size: 16px;
            width: 50px;
        }
    </style>
</head>

<body>

    <?php
    include(__DIR__ . '/link.php');
    error_reporting(E_PARSE | E_ERROR);
    session_start();
    if (isset($_POST['conf'])) {
        $reqno = $_POST['conf'];
    } else {
        $req_code = $_POST['req_code'];
    }
    $user_id = $_POST['user_id'];
    ?>

    <?php
    if (isset($_POST['qty'])) {
        $reqid = $_POST['reqid'];
        $req_code = $_POST['req_code'];
        $qty = $_POST['qty'];
        $a = mysqli_query($link, "UPDATE req SET order_qtty=$qty WHERE prod_id=$reqid AND req_number=$req_code "); //update the distribution qtty                
        if (!$a) {
            die('Could not UPDATE data: 49 ' . mysqli_error($link));
        }
    }
    ?>

    <?php
    if (isset($_POST['conf'])) {
        $reqno = $_POST['conf'];
        $user_id = $_POST['user_id'];

        $b = mysqli_query($link, "UPDATE req SET confirmed =1 WHERE req_number=$reqno AND user_id=$user_id"); //confirms the order
        if (!$b) {
            die('Could not update data :' . mysqli_error($link));
        }

        $ba = mysqli_query($link, "UPDATE req_code SET confirmed =1 WHERE req_number=$reqno AND user_id=$user_id"); //confirms the order
        if (!$ba) {
            die('Could not update data :' . mysqli_error($link));
        }

        if ($reqno != 0) {
            $med = "SELECT * FROM products, req WHERE products.prod_id=req.prod_id AND req.req_number=$reqno AND user_id=$user_id ORDER BY req_id DESC";
            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }

            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $pid = $rowmed['prod_id'];
                $ordqtty = $rowmed['order_qtty'];
                $prevqty = $rowmed['qtty'];
                $newq = $ordqtty + $prevqty; //new qtty        
                $date = date('Y-m-d');

                $x = mysqli_query($link, "UPDATE products SET qtty ='$newq', date='$date' WHERE prod_id =$pid"); //update the stock qtty
                if (!$x) {
                    die('Could not Update data: ' . mysqli_error($link));
                }

                //////////////////////stock distribution//////////////////////////////////////////
                $qry = "SELECT * FROM stock WHERE prod_id=$pid ORDER BY stock_id DESC LIMIT 1";
                $qry_run = mysqli_query($link, $qry);
                if (!$qry_run) {
                    die("Could not Select data: " . mysqli_error($link));
                }

                while ($row = mysqli_fetch_assoc($qry_run)) {
                    $bchno = $row['batchno'];
                    $exdte = $row['expdate'];
                    $bala = $row['balance'];
                    $date3 = $row['date'];
                    $balance = $bala - $ordqtty;
                    $usr = $_SESSION['name'];

                    $select_query = "SELECT * FROM users WHERE fullname='$usr'";
                    $select_query_run = mysqli_query($link, $select_query);
                    if ($select_query_run) {
                        if (mysqli_num_rows($select_query_run) > 0) {
                            $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
                            $user = $row['id'];
                        } else {
                            die('Error in the SELECT query 154' . mysqli_error($link));
                        }
                    }

                    ///////////////////////////////////////////////////////Preventing Duplication///////////////////////////////////////////////////////////////////////////
                    $select_q = "SELECT * FROM stock WHERE prod_id=$pid AND date='$date3' AND from_to='Distribution' AND batchno='$bchno' AND expdate='$exdte' AND issued=$ordqtty AND balance=$balance AND user='$user'";
                    $select_qn = mysqli_query($link, $select_q);
                    if (!$select_qn) {
                        die('Error in the SELECT query 159' . mysqli_error($link));
                    }

                    if (mysqli_num_rows($select_qn) > 0) {
                        echo '<font color="green"><strong>Already Confirmed!!!</strong></font>';
                    } else {
                        ///////////////////////////////////////////////////////end-Preventing-Duplication/////////////////////////////////////////////////////////////////////////*/		 
                        $z = mysqli_query($link, "INSERT INTO stock(prod_id,date,from_to,batchno,expdate,issued,balance,user) VALUES ($pid,'$date','Distribution','$bchno','$exdte',$ordqtty,$balance,'$user')");
                        if (!$z) {
                            die('Could not Insert data: ' . mysqli_error($link));
                        } else {
                            // If insert successful, show "Confirmed" message
                            echo '<font color="green"><strong>Confirmed</strong></font><br />';
                            echo '<form action="print_req.php" method="post" target="_top">';
                            echo '<input type="hidden" name="req_code" value="' . $reqno . '">';
                            echo '<button class="button1"><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>';
                            echo '</form>';
                        }
                    }
                }
            }
        }
    }
    ?>

    <table style="font-size:13px; border-collapse: collapse;" width="0" border="0" cellspacing="0" cellpadding="0">
        <tr bgcolor="">
            <td colspan="7"></td>
        </tr>
        <tr bgcolor="#CCCCCC">
            <td><b>No</b></td>
            <td><b>DESIGNATION</b></td>
            <td><b>PREV QTY</b></td>
            <td colspan=""><b>ORDER QTY</b></td>
            <td></td>
            <td>
                <form action="stock_req_view.php" method="post">
                    <button class="button"><span>Back</span></button>
                </form>
            </td>
            <td>
                <form action="print_req.php" method="post" target="_top">
                    <input type="hidden" name="req_code" value="<?php echo $req_code ?>">
                    <button class="button1"><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>
                </form>
            </td>
        </tr>

        <?php
        if (isset($_POST['req_code'])) {
            $req_code = $_POST['req_code'];
            $user_id = $_POST['user_id'];
            $i = 0;
            $med = "SELECT * FROM products, req WHERE products.prod_id=req.prod_id AND req.req_number=$req_code AND req.user_id=$user_id ORDER BY req_id DESC";
            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }

            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $confir = $rowmed['confirmed'];
                $i++;
                if ($i % 2 == 0)
                    echo '<tr bgcolor="#D9FFD9">';
                else
                    echo '<tr>';
                echo '<form  action="stock_req_view1.php" method="post">';
                echo '<td width="25">' . $i . '</td>';
                echo '<td width="250">' . $rowmed['description'] . '</td>';
                echo '<td width="130" bgcolor="">' . $rowmed['prev_qtty'] . '</td>';
                echo '<td width="90" align="center">' . $rowmed['order_qtty'] . '</td>';
                if ($confir == 0) {
                    echo '<td width="100">
                <input type="text" name="qty" /><input type="hidden" name="reqid" value="' . $rowmed['prod_id'] . '"><input type="hidden" name="user_id" value="' . $user_id . '">
                <input type="hidden" name="req_code" value="' . $req_code . '"><input type="submit" value="Ok" class="button"/>
               </td>';
                }
                echo '<input type="hidden" name="req_id" value="' . $rowmed['req_id'] . '">';
                echo '<td width="" bgcolor=""></td>';
                echo '<td width="" bgcolor=""></td>';
                echo '</form>';
                echo '</tr>';
            }
        }
        ?>

        <tr>
            <td><br />
                <?php
                if ($confir == 0) {
                    echo '<form action="stock_req_view1.php" method="post">
        <input type="hidden" value="' . $req_code . '" name="conf" />
        <input type="hidden" name="user_id" value="' . $user_id . '">
        <button class="button" id="confirming"><span>Confirm</span></button>
        </form>';
                }
                ?>
            </td>
        </tr>

    </table>
</body>

</html>