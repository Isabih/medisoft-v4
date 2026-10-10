<?php
include(__DIR__ . '/./link.php');
$sig = file_get_contents("php://input");
$id = $_POST['client'];
$img = $_POST['image'];
$today = $_POST['date'];
// $today=date('Y-m-d');
echo $sig;
$query = "SELECT * FROM signatures WHERE client_id=$id AND date='$today'";
$qryrun = mysqli_query($link, $query);
if (!$qryrun) {
    die('Sorry, couldn\'t SELECT data' . mysqli_error($link));
}
if (mysqli_num_rows($qryrun) > 0) {
} else {
    $qry = "INSERT INTO signatures (client_id, signature,date) values($id,'$sig','$today')";
    $qrrun = mysqli_query($link, $qry);
    if (!$qrrun) {
        die('Sorry, couldn\'t INSERT data' . mysqli_error($link));
    }
}
