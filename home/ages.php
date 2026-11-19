<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Untitled Document</title>
</head>
<?php

session_start();
if (!$_SESSION['name']) {
    header("Location: login.php");
    exit;
}
$name = $_SESSION['name'];
include(__DIR__ . '/../link.php');
?>

<body>
    <!--9999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999999-->



    <?php

    //include(__DIR__ . '/link.php');
    $age = $_REQUEST['age'];
    $thisyear = date('Y');
    $old = $thisyear - $age;
    if ($old > 19) {
        echo '<td id="poll4"><input class="form-control form-control-sm" autocomplete="off" type="text" size="50" placeholder="Enter the Id Number..." name="famille" onKeyup="getVote2(this.value)" required/></td>';
    } else {
        echo '<td id="poll4"><input class="form-control form-control-sm" autocomplete="off" type="text" size="50" name="famille"/></td>';
    }
    ?>
</body>

</html>