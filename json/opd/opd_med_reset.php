<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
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
        }
        else
        {
            echo file_get_contents("../../../database/opd_medecine.json");
        }
    }
    else
    {
        $cltt = json_decode(file_get_contents('../../../database/opd_clients.json'));
        foreach($cltt as $pcm){
            $code=$pcm->client_id;
            $da=$pcm->date;
            echo $code.'..,';
            $i=0;
            $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, 
            unityp, date, insured, user,time,cases FROM orders WHERE type='med' 
            AND client_id='$code' AND date='$da' ORDER BY client_id ");
            if($query_consult->num_rows>0){
                while($row_consult=$query_consult->fetch_assoc()){ 
                    
                    $id=$row_consult['client_id'];
                    $type=$row_consult['type'];
                    $oid=$row_consult['order_id'];
                    $qtty=$row_consult['quantity'];
                    $tarif=$row_consult['unityp'];
                    $prod_idd=$row_consult['item'];
                    $query_med = "SELECT description  FROM products WHERE prod_id=$prod_idd";
                    $ret_val_med = mysqli_query($link, $query_med);
                    if (!$ret_val_med) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_med = mysqli_fetch_array($ret_val_med, MYSQLI_ASSOC)) {
                        $prod=$row_med['description'];
                    }
                    $date=$row_consult['date'];
                    $cases=$row_consult['cases'];
                    $insured=$row_consult['insured'];
                    $uid=$row_consult['user'];
                    $period=date('F-m',strtotime($date));

                    $query_pos = "SELECT posologie FROM posologie WHERE prod_id='$prod_idd' AND client_id='$id' AND date='$date'";
                    $ret_val_pos = mysqli_query($link, $query_pos);
                    if (!$ret_val_pos) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_pos = mysqli_fetch_array($ret_val_pos, MYSQLI_ASSOC)) {
                        $posol=$row_pos['posologie'];
                    }

                    $data[]=["client_id"=>$id,"med_type"=>$type,"med_order_id"=>$oid,"med_u_p"=>$tarif,
                    "med_quantity"=>$qtty,"posologie"=>$posol,"med_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                    echo $json;
                    
                } 
            }
        }
    }
    