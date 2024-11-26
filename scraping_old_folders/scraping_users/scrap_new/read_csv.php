<?php   
include '../../link1.php';
$csv = 'C:\xampp\htdocs\registers\scraping_clients\scrap_new\info_csv.csv';
$fh = fopen($csv, 'r');
while(list($first_name,$last_name,$email) = fgetcsv($fh, 1024, ',')){
    echo 'first_name:'.$first_name.' last_name:'.$last_name.' email:'.$email.'<br>';
    // $insert = "INSERT INTO test_table(first_name, last_name, email) VALUES('$first_name', '$last_name','$email')";
    // mysqli_query($link, $insert);
}




?>