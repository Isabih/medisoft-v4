<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $ord = json_decode(file_get_contents('../../../database/tables/orders.json'));
    foreach($ord as $order):endforeach;
    $deal_done=$_GET['number'];
    $deal=$order->id+1;
    $percent=100*$deal/$deal_done;
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading data from database to Json you reach: <b style="color:blue">'. $order->id.'</b> orders</h2>';
            if($percent<=10){
                echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=10 && $percent<=30){
                echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=30 && $percent<=50){
                echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=50 && $percent<=80){
                echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=80 && $percent<=95){
                echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }

        '</div>
        ';
        if($order->id==1)
        $k=2;
        else
        $k=$order->regis+50;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $order->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$order->regis+10;

    }

    '</body></html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

    // require('pcmi_temp.class.php');
    require 'orders.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo$k=$order->id+10;
        echo'<br>';
        $incre=10; 
        
        $order = $link -> query("SELECT * FROM orders WHERE period='August-2022' LIMIT 50 OFFSET $k");

        if($order->num_rows>0){
            while($row1=$order->fetch_assoc()){
                $i++;
                $order_id= $row1['order_id'];
                $client_id=$row1['client_id']; 
                $type=$row1['type'] ;
                $unityp=$row1['unityp']; 
                $item=$row1['item'];
                $date=$row1['date'];
                $cases=$row1['cases']; 
                $insured=$row1['insured']; 
                $voucher_no=$row1['voucher_no']; 
                $quantity=$row1['quantity']; 
                $service=$row1['service']; 
                $time=$row1['time'];
                $period=$row1['period']; 
                $status=$row1['status']; 
                $user=$row1['user'];
                $verified=$row1['verified'];
                $total=$row1['total'];
                $done=$row1['done']; 
                $printed=$row1['printed'];
                $verifier=$row1['verifier'];
                $checked=$row1['checked']; 
                $data=["id"=>$i,"order_id"=>$order_id,"client_id"=>$client_id,"voucher_no"=>$voucher_no,
                "item"=>$item,"type"=>$type,"quantity"=>$quantity,"unityp"=>$unityp,"cases"=>$cases,
                "service"=>$service,"time"=>$time,"period"=>$period,"date"=>$date,"status"=>$status,
                "insured"=>$insured,"user"=>$user,"verified"=>$verified,"total"=>$total,
                "done"=>$done,"printed"=>$printed,"verifier"=>$verifier,"checked"=>$checked,"regis"=>$k];

                
                $cache=$link -> query("UPDATE `orders` SET `cache`=1 WHERE order_id=$order_id ");
                $client = new Reports('../../../database/tables/orders.json');
                $client->insertNewClient($data);
            }
        } 



