<?php
include(__DIR__ . '/../link.php');
if (isset($_REQUEST['age']) && isset($_REQUEST['name'])) {
    // $i = $_REQUEST['num'];
    $client_id = $_REQUEST['client_id'];
    $id = $_REQUEST['id'];
    $age = $_REQUEST['age'];
    $name = $_REQUEST['name'];
    $date = $_REQUEST['date'];
    $nurse = $_REQUEST['nurse'];
    $diag = $_REQUEST['diag'];
    $med = $_REQUEST['med'];
    $conso = $_REQUEST['conso'];
    $lab = $_REQUEST['lab'];
    $act = $_REQUEST['act'];
    $consu = $_REQUEST['consu'];
    $ref = $_REQUEST['ref'];
    $hosp = $_REQUEST['hosp'];
    $amb = $_REQUEST['amb'];
    $vn = $_REQUEST['voucher'];
    // echo $client_id.'--'.$id.'--'.$age.'--'.$name.'--'.$date;
    // echo $id.'--'.$age.'--'.$name.'--'.$date.'--'.$nurse.'--'.$diag.'--'.$med.'--'.$lab.'--'.$act.'--'.$conso.'--'.$consu.'--'.$ref.'--'.$hosp.'--'.$amb;

    $status = 1;
    $stmt = $dbh->prepare("UPDATE orders SET voucher_rssb = :voucher WHERE client_id = :client_id AND date = :date");
    $stmt->bindParam(':voucher', $vn, PDO::PARAM_INT);
    $stmt->bindParam(':date', $date, PDO::PARAM_STR);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        echo "Voucher: " . $vn . " For Client: " . $client_id . " Saved successfully! Today: " . $date;
    } else {
        $error = $stmt->errorInfo();
        echo "Error: " . $error[2];
    }

    // $env = "
    //     ID=" . $id . " 
    //     AGE=" . $age . " 
    //     CNAME=" . $name . " 
    //     DATE=" . $date . " 
    //     NURSE=" . $nurse . " 
    //     MED=" . $med . " 
    //     DIAG=" . $diag . " 
    //     CONSU=" . $consu . " 
    //     LAB=" . $lab . " 
    //     ACT=" . $act . " 
    //     CONSO=" . $conso . " 
    //     REF=" . $ref . " 
    //     HOSP=" . $hosp . " 
    //     AMB=" . $amb . "";

    //     $file = '.env_rssb'.$i;
    //     file_put_contents($file, $env);
}

// if(isset($_REQUEST['data']) && isset($_REQUEST['error'])){
//     echo $_REQUEST['data'];
// }
