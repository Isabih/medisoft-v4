<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';
    
    include '../link.php';
    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'opd_consult1.json';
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

        }
        else
        {
            echo file_get_contents("../../database/opd_consult1.json");
        }
    }
    else
    {
        $cltt = json_decode(file_get_contents('../../database/opd_register.json'));
        $i=0;
        foreach($cltt as $pcm){
            $code=$pcm->client_id;
            $da=$pcm->date;
            
            $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, unityp, date, 
            insured, user,time,cases,service FROM orders WHERE type='consultation' AND client_id='$code' AND 
            date='$da' ORDER BY client_id ");
            if($query_consult->num_rows>0){

                while($row_consult=$query_consult->fetch_assoc()){ 
                    $i++;

                    $id=$row_consult['client_id'];
                    $type=$row_consult['type'];
                    $oid=$row_consult['order_id'];
                    $tarif=$row_consult['unityp'];
                    $prod=$row_consult['item'];
                    $date=$row_consult['date'];
                    $cases=$row_consult['cases'];
                    $service=$row_consult['service'];
                    $insured=$row_consult['insured'];
                    $uid=$row_consult['user'];
                    $period=date('F-Y',strtotime($date));
                    
                    $data[]=["id"=>$i,"client_id"=>$id,"cons_type"=>$type,"cons_order_id"=>$oid,
                    "cons_u_p"=>$tarif,"cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
                    "service"=>$service,"period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                    echo $json;
                    
                } 
            }
        }
    }
    