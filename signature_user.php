<?php 
include ('./link.php');
$sig = file_get_contents("php://input");
$id = $_POST['user'];
$img = $_POST['image'];
echo $sig;
$qry = "UPDATE users SET signature='$sig' WHERE id=$id";
$qrrun = mysqli_query($link,$qry);
if(!$qrrun){ die('Sorry, couldn\'t UPDATE data' . mysqli_error($link)); }
//header('location:details.php?id='.$id);
?>