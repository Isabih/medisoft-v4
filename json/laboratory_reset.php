<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';
    
    // include '../link.php';
$link = mysqli_connect("localhost","root","raymond1","rubungo");

    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../../database/fetched'.DIRECTORY_SEPARATOR. 'examins.json';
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
            echo 'LABORATORIES FILE DELETED';
            $cache=$link -> query("UPDATE `orders` SET `cache`=0");

        }
        else
        {
            echo file_get_contents("../../../database/fetched/examins.json");
        }
    }
    else
    {
        $i=0;
        $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, 
        unityp, date, insured, user,time,cases 
        FROM orders WHERE type='laboratoire' AND period='august-2022' ORDER BY date LIMIT 1 OFFSET 0 ");
        if($query_consult->num_rows>0){
            while($row_consult=$query_consult->fetch_assoc()){ 
                $i++;
                $id=$row_consult['client_id'];
                $type=$row_consult['type'];
                $oid=$row_consult['order_id'];
                $tarif=$row_consult['unityp'];
                $prod_idd=$row_consult['item'];

                $query_act = "SELECT act  FROM acts WHERE act_id=$prod_idd";
                $ret_val_act = mysqli_query($link, $query_act);
                if (!$ret_val_act) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_act = mysqli_fetch_array($ret_val_act, MYSQLI_ASSOC)) {
                    $prod=$row_act['act'];
                }
                
                $date=$row_consult['date'];
                $cases=$row_consult['cases'];
                $insured=$row_consult['insured'];

                $query_result = "SELECT pos_neg_result,comment FROM acts,lab_results 
                WHERE acts.act_id=lab_results.exam_id AND lab_results.client_id=$id 
                AND lab_results.date='$date' AND lab_results.exam_id=$prod_idd";
                $ret_val_result = mysqli_query($link, $query_result);
                if (!$ret_val_result) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_result = mysqli_fetch_array($ret_val_result, MYSQLI_ASSOC)) {
                    $res=$row_result['pos_neg_result'];
                    $cmt=$row_result['comment'];
                } 

                $uid=$row_consult['user'];
                $period=date('F-Y',strtotime($date));
                
                $data[]=["id"=>$i,"client_id"=>$id,"lab_type"=>$type,"order_id"=>$oid,"lab_u_p"=>$tarif,
                "lab_quantity"=>1,"lab_item"=>$prod,"cases"=>$cases,"result"=>$res,"comment"=>$cmt,
                "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>1];
                
                $cache=$link -> query("UPDATE `orders` SET `cache`=1 WHERE order_id=$oid ");

                $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
                
            } 
        }
    }

    