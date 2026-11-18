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
    <title>DATA COLLECTION TOOL ON UTMS-AUGUST 2019</title>
    <?php
    include(__DIR__ . '/../link.php');
    // include(__DIR__ . '/function.php') 
    if (isset($_POST['period'])) {
        $period = $_POST['period'];
    }
    ?>
</head>

<body>
    <?php
    echo '<form action="journal3.php" method="POST" target="_blank">
          <center><table width="0" bgcolor="#CCCCCC" border="0" style="font-size:15px; border-collapse: collapse;" cellspacing="0" cellpadding="0">
          <tr>
          <td>MONTH:&nbsp;&nbsp;&nbsp;</td>';
    echo "<td><select name='period' >";
    $med = "SELECT DISTINCT period FROM orders ORDER BY date DESC"; // get the date 
    $retval = mysqli_query($link, $med);
    if (! $retval) {
        die('Could not get data1: ' . mysqli_error($link));
    }
    while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
        echo '<option value="' . $row['period'] . '">' . $row['period'] . '</option>';
    }

    /*if(isset($_POST['period']))
            {  $period=$_POST['period'];  }*/

    echo '</select></td>
          <td><button class="button" ><span>Go </span></button></form>&nbsp;&nbsp;</td>
          </tr></table></center><hr />';
    ?>
</body>