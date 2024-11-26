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
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'yellow_clients.json';
    $i=0;
    $k=0;
    $dt1=$_GET['date'];
    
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
            echo '<h2 style="margin: 40px;">You have deleted all data from PCMI Register Json and reseted cache_opd for all clients to 0 </h2>';
            // $cache=$link -> query("UPDATE `clients` SET `cache_opd`= 0");

        }
        else
        {
            echo file_get_contents("../../../database/yellow_clients.json"); 
        }
    }
    else
    {
        $clients = json_decode(file_get_contents('../../../database/clients.json'));
        $eva_yellow = json_decode(file_get_contents('../../../database/evaluations_yellow.json'));

        $i=0;
        foreach($eva_yellow as $eva){
            $code=$eva->client_id;
            foreach($clients as $yellow){

                $i++;
                $id = $yellow->client_id;
                $bene=$yellow->bene;
                $cat=$yellow->cat;
                $age=$yellow->age;
                $date=$yellow->date;
                    // $insurance_code=$row_client['insurance_code'];
                    // $sex=$row_client['sex'];
                    // $chef=$row_client['chef'];
                    // $sector2=$row_client['sector'];
                    // $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
                    // $ret_val_sector = mysqli_query($link, $query_sector);
                    // if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
                    // while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
                    //     $sector=$row_sector['section'];
                    // }
                    // $cellule=$row_client['cellule'];
                    // $village=$row_client['village'];
                    // $famile=$row_client['famille'];
                    // $insurance=$row_client['insurance'];
                    // $dep=$row_client['department_aff'];
                    // $query_date = "SELECT DISTINCT date FROM evaluations WHERE client_id=$id";
                    // $ret_val_date = mysqli_query($link, $query_date);
                    // if (!$ret_val_date) {	die('Could not get data: ' . mysqli_error($link));	}
                    // while ($row_date = mysqli_fetch_array($ret_val_date, MYSQLI_ASSOC)) {
                    //     $date=$row_date['date'];

                    // } 
                    // $user=$row_client['user_id'];
                    // $query_user = "SELECT fullname,signature FROM users WHERE id=$user";
                    // $ret_val_user = mysqli_query($link, $query_user);
                    // if (!$ret_val_user) {	die('Could not get data: ' . mysqli_error($link));	}
                    // while ($row_user = mysqli_fetch_array($ret_val_user, MYSQLI_ASSOC)) {
                    //     $use=$row_user['fullname'];
                    //     $sig=$row_user['signature'];
                    // }
                $today=date('Y-m-d');
                $period=date('F-Y',strtotime($date));
                
                if($yellow->client_id==$code && $date==$dt1){

                    $dat[]=[
                        "id"=>$i,"client_id"=> $id,"day"=>$today,"bene"=>$bene,"cat"=>$cat,"age"=>$age,
                        "period"=>$period,
                    //     "insurance"=>$insurance,"chef"=>$chef,
                    // "bene_insu_code"=>$famile,
                    // "insurance_code"=>$insurance_code,
                    // "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,
                    // "dep"=>$dep,"date"=>$date,"user"=>$use,"signature"=>$sig
                    ];
                    
                    $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                    $fh = fopen($cashFile, 'w');
                    fwrite($fh,$json);
                    fclose($fh);
                }

                // $cache=$link -> query("UPDATE `clients` SET `cache_opd`= 0 ");

            }
        } 
        echo '<h2 style="margin: 40px;">You have created '.$dt1.' PCMI Register JSON Successfully</h2>';

    }