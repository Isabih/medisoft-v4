<?php
session_start();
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

    <script>
        function getVote(int) {
            if (window.XMLHttpRequest) {
                // code for IE7+, Firefox, Chrome, Opera, Safari
                xmlhttp = new XMLHttpRequest();
            } else {  // code for IE6, IE5
                xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
            }
            xmlhttp.onreadystatechange = function () {
                if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
                    document.getElementById("poll").innerHTML = xmlhttp.responseText;
                }
            }
            xmlhttp.open("GET", "consdetails1.php?product=" + int, true);
            xmlhttp.send();
        }
    </script>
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

    <?php

    include ('../../link.php');
    ////
    $usr = $_SESSION['name'];
    $select_query = "SELECT * FROM users WHERE fullname='$usr'";
    $select_query_run = mysqli_query($link, $select_query);
    if ($select_query_run) {
        if (mysqli_num_rows($select_query_run) > 0) {
            $row = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC);
            $use_id = $row['id'];
            $fullname = $row['fullname'];
            $post = $row['post'];
            $username = $row['username'];
            $password = $row['password'];
            $levels = $row['levels'];
        } else {
            die('Error in the SELECT query' . mysqli_error($link));
        }
    }
    ////	
    if (isset($_POST['comment'])) {
        $code = $_POST['code'];
        $date = $_POST['date'];
        $facility = 'Main';
        $comment = $_POST['comment'];
        $_SESSION['code'] = $code;
        $_SESSION['date'] = $date;
        $_SESSION['facility'] = $facility;
        $_SESSION['comment'] = $comment;
    } else {
        $code = $_SESSION['code'];
        $date = $_SESSION['date'];
        $facility = $_SESSION['facility'];
        $comment = $_SESSION['comment'];
    }

    if (isset($_POST['product']) && ($_POST['qtty'])) {
        $req_number = $_POST['code'];
        $product = $_POST['product'];
        $qtty = $_POST['qtty'];
        $med = "SELECT qtty  FROM consommables WHERE id='$product'";
        $retvalmed = mysqli_query($link, $med);
        if (!$retvalmed) {
            die('Could not get data: 137 ' . mysqli_error($link));
        }
        while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
            $prev = $rowmed['qtty'];
        }

        $newq = $qtty + $prev;//new qtty	
        $req_id = 1;
        $x = mysqli_query($link, "INSERT INTO req_consum_rec (req_id, req_number, consum_id, prev_qtty, order_qtty) 
                               VALUES ('$req_id','$req_number', '$product','$prev', '$qtty')");
        if (!$x) {
            die('Could not Insert data: 146 ' . mysqli_error($link));
        }
        $y = mysqli_query($link, "UPDATE consommables SET qtty ='$newq', date='$date'  WHERE id =$product");//update the stock qtty
        if (!$y) {
            die('Could not Update data: ' . mysqli_error($link));
        }
        echo '<font color="green"><strong>Added!</strong></font></br>';
        $per = "SELECT service_id  FROM internal WHERE location='$facility'";
        $retvalper = mysqli_query($link, $per);
        if (!$retvalper) {
            die('Could not get data: 154 ' . mysqli_error($link));
        }
        while ($rowper = mysqli_fetch_array($retvalper, MYSQLI_ASSOC)) {
            $loc_id = $rowper['service_id'];
        }
        $period = date("M-Y", strtotime($date));
        $z = mysqli_query($link, "INSERT INTO req_code_consum_rec (req_number,facility_id,consum_id, period, date, comment, user_id) 
                               VALUES ($req_number,'$loc_id', '$product', '$period', '$date','$comment', $use_id)");
        if (!$z) {
            die('Could not Insert data: 161 ' . mysqli_error($link));
        }
    }
    ?>
    <?php
    if (isset($_POST['conf'])) {
        $reqno = $_POST['conf'];
        $b = mysqli_query($link, "UPDATE req_consum_rec SET confirmed =1 WHERE req_number=$reqno");//confirms the order
        if (!$b) {
            die('Could not update data : 170 ' . mysqli_error($link));
        }
        $ba = mysqli_query($link, "UPDATE req_code_consum_rec SET confirmed =1 WHERE req_number=$reqno");//confirms the order
        if (!$ba) {
            die('Could not update data : 174 ' . mysqli_error($link));
        }
    }
    ?>
<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
</head>

<body>
    <?php include "../section/sidenav-reporting.html"; ?>
    <div class="container-fluid">
        <div class="container" style="height: 95vh; overflow: auto;">
            <!-- header section -->
            <?php
            require "../../php/header.php";
            createHeaderReporting('home', $_SESSION['name'], $_SESSION['post']);
            ?>
            <!-- header section end -->

            <!-- form content -->
            <font style="background-color:#CCC;" size="+1">Requisition No.: <strong><?php echo $code ?></strong>
            Date: <strong><?php echo $date ?></strong></font><br />
            <!-- <div class="row"> -->
                
                <form action="cons-req-rec.php" method="POST">
                    <table>
                        <tr>
                            <td>
                                <?php
                                $products = "SELECT * FROM consommables WHERE type='non-med' ORDER BY name_consommable ASC  ";
                                echo '<select style="width:300px; height:30px;" name="product" onchange="getVote(this.value)">';
                                echo '<option  value="">Select an item</option>';
                                $retval = mysqli_query($link, $products);
                                if (!$retval) {
                                    die('Could not get data: 175 ' . mysqli_error($link));
                                }
                                while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                    echo '<option  value="' . $row['id'] . '">' . $row['name_consommable'] . '</option>';
                                }
                                echo '</select>';
                                ?><br />
                            </td>
                            <input type="hidden" value="<?php echo $code; ?>" name="code" />
                            <input type="hidden" value="<?php echo $date; ?>" name="date" />
                            <td><input type="text" size="3" placeholder='Qtté' name="qtty" /></td>
                            <td><button class="button"><span>+</span></button> </td>
                            <td>
                                <div id="poll"></div>
                            </td>
                        </tr>
                    </table>
                </form>
                <hr />
                <iframe style="width:700px; height:350px; border:1px solid #069; overflow:auto;"
                    src="cons-request-rec.php?code=<?php echo $code; ?>"> </iframe><br />
                <table width="200" border="0">
                    <tr>
                        <td>
                            <form action="cons-req-rec.php" method="post">
                                <input type="hidden" value="<?php echo $code; ?>" name="conf" />
                                <button class="button"><span>Confirm</span></button>
                            </form>
                        </td>
                        <td>
                            <?php
                            /*if(isset($_POST['conf']))
                                {
                                   $b = mysqli_query ($link,"UPDATE cons_req_code SET confirmed =1 WHERE req_number=$code");//confirms the order
                                   if (! $b)
                                       { die('Could not update data :'.mysqli_error($link));	}		  
                               echo'<font color="green"><strong>Confirmed</strong></font></br>';	  
                                echo' <form action="print_req_cons.php" method="post" target="_top">';
                                              echo '<input type="hidden"  name="req_code" value="'.$code.'">';
                                              echo '<button class="button1" ><span>&nbsp;&nbsp;&nbsp;&nbsp;</span></button>';
                                               echo '</form>';
                                }*/
                            ?>
                        </td>
                    </tr>
                </table>
                <!-- &nbsp;&nbsp;&nbsp;UNDERCOSTRUCTION -->
            </div>

        </div>
    </div>
</body>

</html>

