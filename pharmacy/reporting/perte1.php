<!DOCTYPE html
    PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
    <link rel="stylesheet" href="../../bootstrap/css/bootstrap.min.css">
    <script src="../../bootstrap/js/jquery.min.js"></script>
    <script src="../../bootstrap/js/bootstrap.min.js"></script>
    <link href="../../dist/css/icons/font-awesome/css/fontawesome-all.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css" rel="stylesheet">
    <link href="../../dist/css/icons/themify-icons/themify-icons.css" rel="stylesheet">
    <link rel="shortcut icon" href="../../img/favicon.ico" type="image/x-icon" />
    <link rel="stylesheet" href="../../css/sidenav-home.css">
    <link rel="stylesheet" href="../../css/home-sidenav.css">
</head>

<body>
    <?php
    session_start();
    include('../../link.php');
    /*if(isset($_GET['code']))
{
$code=$_GET['code'];
$_SESSION['code1']=$code;
}
else
{
$code=$_SESSION['code1'];
}
*/
    //echo $code;
    if (isset($_POST['perte_id'])) {
        $perte_id = $_POST['perte_id'];
        $prod_id = $_POST['prod_id'];
        $qttyp = $_POST['qtty'];
        mysqli_query($link, "UPDATE products SET qtty=qtty+$qttyp WHERE prod_id =$prod_id"); //update the distribution qtty
        mysqli_query($link, "DELETE FROM perte WHERE id_perte =$perte_id "); //update the distribution qtty
    }
    ?>
    <table class="table table-bordered table-striped table-sm align-middle">
        <thead class="table-secondary">
            <tr>
                <th>No</th>
                <th>DESIGNATION</th>
                <th>DATE</th>
                <th>COMMENTS</th>
                <th>QTY</th>
                <th>UNIT PRICE</th>
                <th>VALUE IN RWF</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <?php
            $i = 0;
            $total = 0;
            $med = "SELECT products.description, products.unit_price, perte.id_perte, perte.comment, perte.date, perte.prod_id, perte.qtty  
                FROM perte 
                JOIN products ON perte.prod_id = products.prod_id  
                ORDER BY perte.time DESC  
                LIMIT 200";
            $retvalmed = mysqli_query($link, $med);
            if (!$retvalmed) {
                die('Could not get data: ' . mysqli_error($link));
            }
            while ($rowmed = mysqli_fetch_array($retvalmed, MYSQLI_ASSOC)) {
                $i++;
                $value = $rowmed['unit_price'] * $rowmed['qtty'];
                $total += $value;
            ?>
            <tr class="<?php echo ($i % 2 == 0) ? 'table-success' : ''; ?>">
                <form action="perte1.php" method="post">
                    <td><?php echo $i; ?></td>
                    <td><?php echo $rowmed['description']; ?></td>
                    <td><?php echo $rowmed['date']; ?></td>
                    <td><?php echo $rowmed['comment']; ?></td>
                    <td><?php echo $rowmed['qtty']; ?></td>
                    <td><?php echo $rowmed['unit_price']; ?></td>
                    <td><?php echo $value; ?></td>
                    <td>
                        <input type="hidden" name="perte_id" value="<?php echo $rowmed['id_perte']; ?>">
                        <input type="hidden" name="prod_id" value="<?php echo $rowmed['prod_id']; ?>">
                        <input type="hidden" name="qtty" value="<?php echo $rowmed['qtty']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">×</button>
                    </td>
                </form>
            </tr>
            <?php } ?>
        </tbody>
        <tfoot class="table-secondary">
            <tr>
                <th>TOTAL</th>
                <td colspan="5"></td>
                <th><?php echo $total; ?></th>
                <td></td>
            </tr>
        </tfoot>
    </table>

</body>

</html>