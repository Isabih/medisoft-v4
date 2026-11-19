<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>Untitled Document</title>
</head>

<body>
        <?php
        session_start();
        include(__DIR__ . '/link.php');
        $code = $_REQUEST['product'];
        $products = "SELECT  qtty FROM consommables  WHERE id='$code'";
        $retval = mysqli_query($link, $products);
        if (! $retval) {
                die('Could not get data: ' . mysqli_error($link));
        }
        while ($row = mysqli_fetch_array($retval, MYSQLI_ASSOC)) {
                echo '<font color="#FF0000">';
                $prev = $row['qtty'];
                echo 'Distribution:<strong>' . $row['qtty'] . '</strong>&nbsp;&nbsp;&nbsp;';
                //echo 'Stock:<strong>'.$row['stock'].'</strong>';
                echo '</font>';
                $pe = "SELECT name_consommable,balance FROM stock_consum,consommables WHERE stock_consum.consum_id=consommables.id AND stock_consum.consum_id=$code ORDER BY stock_id DESC LIMIT 1";
                $retvalpe = mysqli_query($link, $pe);
                if (! $retvalpe) {
                        die('Could not get data: ' . mysqli_error($link));
                }
                while ($rowpe = mysqli_fetch_array($retvalpe, MYSQLI_ASSOC)) {
                        //echo $rowpe['description'].'<font color="#FF0000">----<strong>'.$rowpe['balance'].'</strong></font><br>'; 
                        echo 'Stock:<strong>' . $rowpe['balance'] . '</strong>';
                }
        }
        $_SESSION['prev'] = $prev;
        ?>
</body>

</html>