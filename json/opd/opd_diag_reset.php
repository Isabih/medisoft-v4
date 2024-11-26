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
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'opd_diagnostic.json';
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
            echo'DIAGNOSTIC DELETED';
        }
        else
        {
            echo file_get_contents("../../../database/opd_diagnostic.json");
        }
    }
    else
    {
        $cltt = json_decode(file_get_contents('../../../database/opd_clients.json'));
        foreach($cltt as $pcm){
            $code=$pcm->client_id;
            $da=$pcm->date;
            
            $i=0;
            $query_consult = $link -> query("SELECT client_id,diag_id,diag_id_sec,date,ref,user,diagnostic 
            FROM diag_client,diagnostic WHERE (diagnostic.id=diag_client.diag_id OR 
            diagnostic.id=diag_client.diag_id_sec) AND client_id='$code' AND diag_client.date='$da' 
            ORDER BY date ");
            if($query_consult->num_rows>0){
                while($row_consult=$query_consult->fetch_assoc()){ 

                    $id=$row_consult['client_id'];
                    $did=$row_consult['diag_id'];
                    $did_sec=$row_consult['diag_id_sec'];
                    $date=$row_consult['date'];
                    $ref=$row_consult['ref'];
                    $diagnostic=$row_consult['diagnostic'];
                    $user=$row_consult['user'];                   
                    $period=date('F-Y',strtotime($date));
                    
                    $data[]=["client_id"=>$id,"main_diag_id"=>$did,"sec_diag_id"=>$did_sec,"diagnostic"=>$diagnostic,"ref"=>$ref,"date"=>$date,"period"=>$period,"user"=>$user];
                    
                    $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                    echo $json; 
                }
            }
        }
    }
    