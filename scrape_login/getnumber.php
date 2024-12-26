<?php
include('../link.php');
    $vn = 0;
    $ins = 'MUSA';
    // $stmt = $dbh->prepare("SELECT COUNT(DISTINCT client_id) as num FROM orders WHERE date = :date AND voucher_rssb = :voucher_rssb");
    $stmt = $dbh->prepare("SELECT COUNT(DISTINCT orders.client_id) as num FROM orders,clients WHERE clients.client_id=orders.client_id AND insurance = :musa AND voucher_rssb = :voucher_rssb");
    $stmt->bindParam(':voucher_rssb', $vn, PDO::PARAM_INT);
    $stmt->bindParam(':musa', $ins, PDO::PARAM_STR);
    if ($stmt->execute()) {
        $result = $stmt->fetch(PDO::FETCH_ASSOC);      
            $num = $result['num'];
            echo $num;
    } else {
        $error = $stmt->errorInfo();
        echo "Error: " . $error[2];
    }
?>