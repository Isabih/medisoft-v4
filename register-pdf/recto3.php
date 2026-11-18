<?php
$mon=$_POST['periode'];
$connect = mysqli_connect("localhost","root","raymond1","rugarama");
// SELECT DISTINCT EXTRACT(MONTH FROM date) AS d FROM evaluations
$query14 = "SELECT DISTINCT evaluations.date FROM evaluations WHERE EXTRACT(MONTH FROM date)=$mon ORDER BY evaluations.date ASC ";
$result14 = mysqli_query($connect,$query14);
while ($row14 = mysqli_fetch_array($result14)) {    
    $date=$row14['date'];
    echo $date.'<br>';
}
?>