<?php 
ini_set('memory_limit', '5000M');
ini_set('max_execution_time', 0); 
error_reporting(1|0);

echo'<html><head>
<meta http-equiv="refresh" content="" ></head>
</html>';

// include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

$start=microtime(true);

$cashFile ='../../../database/tables'.DIRECTORY_SEPARATOR. 'orders.json';
$i=0;
$k=0;
$query1 = $link -> query("SELECT * FROM orders WHERE period='August-2022' LIMIT 1");

$data = array(); 
if(file_exists($cashFile))
{
    $fh = fopen($cashFile, 'r');
    $file_created_time = strtotime(date("H:i:s",filemtime($cashFile)));
    $current_time = strtotime(date("H:i:s"));
    $interval = abs($current_time - $file_created_time);
    $minutes = round($interval / 2);

    if($minutes>1)
    {
        fclose($fh); 
        unlink($cashFile);
        echo '<h2 style="margin: 40px;">You have deleted all data from OPD Register Json 
        and reseted cache for all orders to 0 </h2>';
        $cache=$link -> query("UPDATE `orders` SET `cache`= 0");
    }
    else
    {
        echo file_get_contents("../../../database/tables/orders.json");
    }
}
else
{
    $i=0;
    if($query1->num_rows>0){
        while($row1=$query1->fetch_assoc()){
            $i++;
            $order_id= $row1['order_id'];
            $client_id=$row1['client_id']; 
            $voucher_no=$row1['voucher_no']; 
            $item=$row1['item'];
            $type=$row1['type'] ;
            $quantity=$row1['quantity']; 
            $unityp=$row1['unityp']; 
            $cases=$row1['cases']; 
            $service=$row1['service']; 
            $time=$row1['time'];
            $period=$row1['period']; 
            $date=$row1['date'];
            $status=$row1['status']; 
            $insured=$row1['insured']; 
            $user=$row1['user'];
            $verified=$row1['verified'];
            $total=$row1['total'];
            $done=$row1['done']; 
            $printed=$row1['printed'];
            $verifier=$row1['verifier'];
            $checked=$row1['checked']; 
            $data[]=["id"=>$i,"order_id"=>$order_id,"client_id"=>$client_id,"voucher_no"=>$voucher_no,"item"=>$item,"type"=>$type,
            "quantity"=>$quantity,"unityp"=>$unityp,"cases"=>$cases,"service"=>$service,"time"=>$time,"period"=>$period,
            "date"=>$date,"status"=>$status,"insured"=>$insured,"user"=>$user,"verified"=>$verified,"total"=>$total,
            "done"=>$done,"printed"=>$printed,"verifier"=>$verifier,"checked"=>$checked,"regis"=>1];

            $cache=$link -> query("UPDATE `orders` SET `cache`=1 WHERE order_id=$order_id ");

        }
    }
    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
    $fh = fopen($cashFile, 'w');
    fwrite($fh,$json);
    fclose($fh);
    echo $json;

    echo '<h2 style="margin: 40px;">You have created Orders JSON Successfully</h2>';

}



 






