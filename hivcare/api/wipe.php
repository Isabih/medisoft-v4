<?php
try {
    $conn = new PDO("mysql:host=192.168.1.199;dbname=medisoft_hiv;charset=utf8", "reception1", "raymond1");
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
    $conn->exec("TRUNCATE TABLE clients;");
    $conn->exec("TRUNCATE TABLE events;");
    $conn->exec("TRUNCATE TABLE labs;");
    $conn->exec("TRUNCATE TABLE viral_loads;");
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Successfully wiped all data!";
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
