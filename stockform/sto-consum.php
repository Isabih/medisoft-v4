<?php
error_reporting(E_PARSE | E_ERROR);
include(__DIR__ . '/../link.php');
session_start();
if (!$_SESSION['name']) {
    header("Location: login.php");
    exit;
}
////////////////////////
$idletime = 900;
if (isset($_SESSION['timeout'])) {
    $session_life = time() - $_SESSION['timeout'];
    if ($session_life > $idletime) {
        header("Location: logout.php");
    }
}
$_SESSION['timeout'] = time();
/////////////////////
$name = $_SESSION['name'];
$usr = $_SESSION['name'];
$select_query = "SELECT * FROM users WHERE fullname='$usr'";
$select_query_run = mysqli_query($link, $select_query);
if (!$select_query_run) {
    die('Error in the SELECT query' . mysqli_error($link));
}
while ($rowx = mysqli_fetch_array($select_query_run, MYSQLI_ASSOC)) {
    $use_id = $rowx['id'];
}
?>
<?php
$pid = $_GET['product'];
$msg = $_GET['msg'];
if (isset($_POST['product'])) {
    $id = $_POST['id'];
    $prodid = $_POST['product'];
    $procode = $_POST['procode'];
    $mxsk = $_POST['mxsk'];
    $emopx = $_POST['emopx'];
    $unissue = $_POST['unissue'];
    $stocond = $_POST['stocond'];
    $date = date('Y-m-d');
    $user = $_POST['user'];

    $zi = mysqli_query($link, "UPDATE infoconsum SET prod_code='$procode', max_stock='$mxsk', emop='$emopx', unit_issue='$unissue', storage_cond='$stocond' WHERE consum_id=$prodid AND id=$id");
    if (! $zi) {
        die('Could not Update data: line 44 ' . mysqli_error($link));
    }
    $msge = 'Updated Successfully !';
    header('location:sto-consum.php?product=' . $prodid . '&msg=' . $msge);
}
?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<title>.::Product Information</title>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="refresh" content="">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <link rel="shortcut icon" href="../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../style.css" type="text/css" media="screen" />
    <script type="text/javascript" src="../highslide/highslide-with-html.js"></script>
    <link rel="stylesheet" type="text/css" href="../highslide/highslide.css" />

    <script type="text/javascript">
        hs.graphicsDir = '../highslide/graphics/';
        hs.outlineType = 'rounded-white';
        hs.wrapperClassName = 'draggable-header';
    </script>
    <style>
        .blink {
            animation: blinkingText 1.2s infinite;
        }

        @keyframes blinkingText {
            0% {
                background-color: #ff0;
            }

            49% {
                background-color: #ff0;
            }

            60% {
                background-color: transparent;
            }

            99% {
                background-color: transparent;
            }

            100% {
                background-color: #ff0;
            }
        }
    </style>
    <script type="text/javascript" src="script.js"></script>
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

        .contentx {
            width: 785px;
            opacity: 1;
            background-image: url(../images/content2.png);
            background-repeat: no-repeat;
            background-color: #FFF;
            position: absolute;
            left: 58px;
            top: 14px;
            box-shadow: 0px 0px 0px #888888;
            padding: 2px;
            margin: 1px 0;
            border: 0px solid #000;
            box-shadow: inset 5px 5px 5px rgba(0, 0, 0, .2);
            border-radius: 0px 0px 0px 0px;
            -webkit-box-shadow: inset 0 1px 4px rgba(0, 0, 0, .2);
            -webkit-border-radius: 10px;
            border-color: #000;
            box-shadow: 0px 0px 5px #000;
            height: 306px;
            overflow: auto;
        }

        input,
        select {
            border: 1px solid #069;
            height: 22px;
            padding-left: 30px;
            font-size: 16px;
        }

        input.xyz {
            border: 1px solid #069;
            height: 22px;
            padding-left: 2px;
            font-size: 16px;
        }
    </style>
</head>

<body>
    <div class="all_container">
        <div class="show"></div>
        <div class="show">
            <div style="position:absolute;">
            </div>
        </div>
    </div>
    <div class="contentx">
        <div style="width: 231px; height: 24px; position: absolute; background-color: #F00; border-radius: 10px 10px 0px 0px; left: 546px; top: 27px;"> &nbsp;&nbsp;<b>ITEM INFORMATION</b>
            <div style="background-color: #C2E7FC; border: 1px solid #09F; box-shadow: 0px 0px 5px 0px #000; border-radius: 5px 5px 5px 5px; width: 766px; height: 250px; position: absolute; left: -534px; top: 25px;">
                <center><br />
                    <form method="POST" action="sto-consum.php?product=<?php echo $pid ?>" name="form1">
                        <table>
                            <?php
                            $products = "SELECT * FROM infoconsum WHERE consum_id=$pid";
                            $retval = mysqli_query($link, $products);
                            if (! $retval) {
                                die('Could not get data: ' . mysqli_error($link));
                            }
                            while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                                $id = $row['id'];
                                $prodid = $row['consum_id'];
                                $procode = $row['prod_code'];
                                $mxsk = $row['max_stock'];
                                $emopx = $row['emop'];
                                $unissue = $row['unit_issue'];
                                $stocond = $row['storage_cond'];
                                $use = $row['user'];
                            }
                            ?>
                            <tr>
                                <td align="right">Product Code</td>
                                <td><input type="text" size="50" placeholder="" value="<?php echo $procode; ?>" name="procode" /></td>
                            </tr>
                            <tr>
                                <td align="right"><strong>Maximum Stock</strong></td>
                                <td><input type="text" size="50" placeholder="" value="<?php echo $mxsk; ?>" name="mxsk" /></td>
                            </tr>
                            <tr>
                                <td align="right">Emergency Order Point</td>
                                <td><input autocomplete="off" type="text" size="50" value="<?php echo $emopx; ?>" name="emopx" /></td>
                            </tr>
                            <tr>
                                <td align="right"><strong>Unit of Issue</strong></td>
                                <td><input type="text" size="50" placeholder="" value="<?php echo $unissue; ?>" name="unissue" /></td>
                            </tr>
                            <tr>
                                <td align="right">Storage Condition</td>
                                <td><input autocomplete="off" type="text" size="50" value="<?php echo $stocond; ?>" name="stocond" /></td>
                            </tr>
                            <tr>
                                <td></td>
                                <td>
                                    <input type="hidden" name="id" value="<?php echo $id; ?>" />
                                    <input type="hidden" name="product" value="<?php echo $prodid; ?>" />
                                    <input type="hidden" name="user" value="<?php echo $use; ?>" />
                                    <button class="button"><span>Update</span></button>
                                    <font color="#009900" size="+1"><?php echo $msg; ?></font>
                                </td>
                            </tr>
                        </table>
                    </form>
                </center>
            </div>
        </div><br /><br /><br />
        <h3></h3>
        <iframe src="sync.php" style="position:100px; border: 0px solid #069;  left:500px;  height:100px; width:100px;"></iframe>
    </div>
    <div id="poll2" style="position:absolute; border: 0px solid #069;  left:820px;  height:100px; width:120px; top:50px"></div>
    <div id="footer"></div>
    </div>
</body>

</html>