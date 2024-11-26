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
    
    $cashFile ='../../../database/fetched'.DIRECTORY_SEPARATOR. 'diagnostic.json';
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
            echo"DIAGNONISTICS FILE DELETED";
            // $cache=$link -> query("UPDATE `diag_client` SET `cache`=0 ");

        }
        else
        {
            echo file_get_contents("../../../database/fetched/diagnostic.json");
        }
    }
    else
    {
        $i=0;
        $query_consult = $link -> query("SELECT client_id,id,diag_id,diag_id_sec,date,
            ref,user FROM diag_client WHERE date BETWEEN '2022-08-01' AND '2022-08-31' ORDER BY date LIMIT 1 OFFSET 0");
        if($query_consult->num_rows>0){
            while($row_consult=$query_consult->fetch_assoc()){ 
                $i++;
                $diag_id=$row_consult['id'];
                $id=$row_consult['client_id'];
                $did=$row_consult['diag_id'];
                $did_sec=$row_consult['diag_id_sec'];
                $date=$row_consult['date'];
                $ref=$row_consult['ref'];
                if($did!=0){
                    $query_diag = "SELECT diagnostic FROM diagnostic WHERE id=$did";
                    $ret_val_diag = mysqli_query($link, $query_diag);
                    if (!$ret_val_diag) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_diag = mysqli_fetch_array($ret_val_diag, MYSQLI_ASSOC)) {
                        $diagnostic=$row_diag['diagnostic'];
                    }
                }else{

                    $query_diag = "SELECT diagnostic FROM diagnostic WHERE id=$did_sec";
                    $ret_val_diag = mysqli_query($link, $query_diag);
                    if (!$ret_val_diag) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_diag = mysqli_fetch_array($ret_val_diag, MYSQLI_ASSOC)) {
                        $diagnostic=$row_diag['diagnostic'];
                    }
                }
                // $diagnostic=$row_consult['diagnostic'];
                $user=$row_consult['user'];                   
                $period=date('F-Y',strtotime($date));
                
                $data[]=["id"=>$i,"client_id"=>$id,"diagnosis_id"=>$diag_id,"main_diag_id"=>$did,
                "sec_diag_id"=>$did_sec,"diagnostic"=>$diagnostic,"ref"=>$ref,"date"=>$date,
                "period"=>$period,"user"=>$user,"regis"=>1];

                // $cache=$link -> query("UPDATE `diag_client` SET `cache`=1 WHERE id=$diag_id ");
                
                $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
            }
        }
    }
    
    