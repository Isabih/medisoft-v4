<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);

    $deal_done=$_GET['don'];
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';
    
    include '../../link.php';
    require('../pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'opd_consult.json';
    $i=0;
    $k=0;
    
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
            echo 'CONSULTATIONS FILE DELETED';
            // $cache=$link -> query("UPDATE `orders` SET `cache`= 0");

        }
        else
        {
            echo file_get_contents("../../../database/opd_consult.json");
        }
    }
    else
    {
        $i=0;
        $orders = json_decode(file_get_contents('../../database/orders.json'));
        $cltt = json_decode(file_get_contents('../../../database/opd_register.json'));
        foreach($cltt as $pcm){
            if ($pcm->regis ==1){
                $code=$pcm->client_id;
                $da=$pcm->date;
                foreach($orders as $order){
                    if($order->type=="consultation" && $order->client_id == $code && $order->date == $da){

                        $i++;
                        
                        $id=$row_consult['client_id'];
                        $type=$row_consult['type'];
                        $oid=$row_consult['order_id'];
                        $tarif=$row_consult['unityp'];
                        $prod=$row_consult['item'];
                        $date=$row_consult['date'];
                        $cases=$row_consult['cases'];
                        $insured=$row_consult['insured'];
                        $uid=$row_consult['user'];
                        $period=date('F-Y',strtotime($date));
                        
                        $data[]=["id"=>$i,"client_id"=>$id,"cons_type"=>$type,"cons_order_id"=>$oid,
                        "cons_u_p"=>$tarif,"cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases, 
                        "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>1];
                        
                        // $cache=$link -> query("UPDATE `orders` SET `cache`= 1 WHERE client_id = $id ");
                        
                        $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                        $fh = fopen($cashFile, 'w');
                        fwrite($fh,$json);
                        fclose($fh);
                        echo $json;
                        
                    } 
                }
                
            }
        }
    }
        