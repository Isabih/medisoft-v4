<?php
/*include ('./link.php');
$sig = file_get_contents("php://input");
$id = $_POST['client'];
$img = $_POST['image'];
echo $sig;
$query = "SELECT * FROM signatures WHERE client_id=$id";
$qryrun = mysqli_query($link,$query);
if(!$qryrun){ die('Sorry, couldn\'t SELECT data' . mysqli_error($link)); }
if(mysqli_num_rows($qryrun)>0){}else{
$qry = "INSERT INTO signatures (client_id, signature) values($id,'$sig')";
$qrrun = mysqli_query($link,$qry);
if(!$qrrun){ die('Sorry, couldn\'t INSERT data' . mysqli_error($link)); }
}*/
?>


<?php
include(__DIR__ . '/./link.php');
$sig = file_get_contents("php://input");
$id = $_POST['client'];
$img = $_POST['image'];
$date = $_POST['date'];
$today = date('Y-m-d');
echo $sig;
$qry = "UPDATE signatures SET signature='$sig' WHERE client_id=$id AND date='$date'";
$qrrun = mysqli_query($link, $qry);
if (!$qrrun) {
    die('Sorry, couldn\'t UPDATE data' . mysqli_error($link));
}
//header('location:details.php?id='.$id);
?>