<?php

// $db = $_POST['db'];
$db = "gihogwe";
// echo $db=$_POST['dbname'];

$servername = "localhost"; // Replace with your server name
$username = "root"; // Replace with your username
$password = "raymond1"; // Replace with your password
$dbname = $db; // Replace with your database name
$conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password, array(PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES 'utf8'"));

$link = mysqli_connect($servername, $username, $password) or die("Couldn't make connection." . mysqli_connect_error());
$db = mysqli_select_db($link, $dbname) or die("Couldn't select database" . mysqli_error($link));
date_default_timezone_set('Africa/Kigali');

$conn1 = new mysqli($servername, $username, $password, $dbname);
