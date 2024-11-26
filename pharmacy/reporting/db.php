<?php
$host = 'localhost';
$dbname = 'remerakgl';
$user = 'root';
$password = 'raymond1';

try {
    $link = new PDO("mysql:host=$host;dbname=$dbname", $user, $password);
    $link->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die('Connection failed: ' . $e->getMessage());
}
?>

