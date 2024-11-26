
<?php 



define ("DB_HOST", "localhost"); // set database host 
define ("DB_USER", "root"); // set database user
define ("DB_PASS","raymond1"); // set database password
define ("DB_NAME","rubungo"); // set database name


$dbh = new PDO("mysql:host=".DB_HOST.";dbname=".DB_NAME,DB_USER, DB_PASS,array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));

$con = mysqli_connect(DB_HOST, DB_USER, DB_PASS) or die("Couldn't make connection." . mysqli_connect_error());
$db = mysqli_select_db($con,DB_NAME) or die("Couldn't select database" . mysqli_error($con));
date_default_timezone_set('Africa/Kigali'); 

?>

