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
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'opd_medecine.json';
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
            echo 'MEDECINES FILE DELETED';
            // $cache=$link -> query("UPDATE `orders` SET `cache`= 0");

        }
        else
        {
            echo file_get_contents("../../../database/opd_medecine.json");
        }
    }
    else
    {
        $i=0;
        $orders = json_decode(file_get_contents('../../../database/orders.json'));
        $cltt = json_decode(file_get_contents('../../../database/opd_register.json'));
        foreach($cltt as $pcm){
            $code=$pcm->client_id;
            // echo'<br>';
            $da=$pcm->date;
            // echo'<br>';
            foreach($orders as $order){
                if($order->type=="med" && $order->client_id == $code && $order->date == $da){

                    $i++;
                    $id=$order->client_id;
                    $type=$order->type;
                    $oid=$order->order_id;
                    $tarif=$order->unityp;
                    $qtty=$order->unityp;
                    $prod=$order->item;
                    $date=$order->date;
                    $cases=$order->cases;
                    $insured=$order->insured;
                    $uid=$order->user;
                    $period=date('F-Y',strtotime($date));
                    
                    $data[]=["id"=>$i,"client_id"=>$id,"med_type"=>$type,"order_id"=>$oid,
                    "med_u_p"=>$tarif,"med_quantity"=>$qtty,"med_item"=>$prod,"cases"=>$cases, 
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>1];
                    
                    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                    echo $json;
                    
                    // break;
                } 
            }
                
        }
    }
        