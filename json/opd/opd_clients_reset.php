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
    
    $cashFile ='../../../database/'.DIRECTORY_SEPARATOR. 'opd_clients.json';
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
            echo 'REGISTER FILE DELETED';
        }
        else
        {
            echo file_get_contents("../../../database/opd_clients.json");
        }
    }
    else
    { 
        $i=0;
        $query_eval ="SELECT DISTINCT client_id,date,user_id FROM evaluations_old WHERE date='$dt1' ORDER BY date";
        $ret_val_eval = mysqli_query($link, $query_eval);
        if (!$ret_val_eval) {	die('Could not get data: ' . mysqli_error($link));	}
        while ($row_eval = mysqli_fetch_array($ret_val_eval, MYSQLI_ASSOC)) {
            $code = $row_eval['client_id'];
            $datee = $row_eval['date'];
            $user=$row_eval['user_id'];

            $query_client ="SELECT * FROM clients WHERE client_id=$code ";
            $ret_val_client = mysqli_query($link, $query_client);
            if (!$ret_val_client) {	die('Could not get data: ' . mysqli_error($link));	}
            while ($row_client = mysqli_fetch_array($ret_val_client, MYSQLI_ASSOC)) {
                $i++;
                $id = $row_client['client_id'];
                $bene=$row_client['beneficiary'];
                $cat=$row_client['categorie'];
                $agee=$row_client['age'];
                $agek=date_diff(date_create($agee), date_create($datee));
                $age=$agek->format('%y');
                $insurance_code=$row_client['insurance_code'];
                $sex=$row_client['sex'];
                $chef=$row_client['chef'];
                $sector2=$row_client['sector'];
                $query_sector = "SELECT section FROM sector WHERE sector_code=$sector2";
                $ret_val_sector = mysqli_query($link, $query_sector);
                if (!$ret_val_sector) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_sector = mysqli_fetch_array($ret_val_sector, MYSQLI_ASSOC)) {
                    $sector=$row_sector['section'];
                }
                $cellule=$row_client['cellule'];
                $village=$row_client['village'];
                $famile=$row_client['famille'];
                $insurance=$row_client['insurance'];
                $dep=$row_client['department_aff'];
                $query_date = "SELECT DISTINCT date FROM evaluations_old WHERE client_id=$id";
                $ret_val_date = mysqli_query($link, $query_date);
                if (!$ret_val_date) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_date = mysqli_fetch_array($ret_val_date, MYSQLI_ASSOC)) {
                    $date=$row_date['date'];
                } 
                $today=date('Y-m-d');
                $period=date('F-Y',strtotime($date));
                $query_user = "SELECT fullname FROM users WHERE id=$user";
                $ret_val_user = mysqli_query($link, $query_user);
                if (!$ret_val_user) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_user = mysqli_fetch_array($ret_val_user, MYSQLI_ASSOC)) {
                    $usename=$row_user['fullname'];
                }
                $dat[]=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$datee,"period"=>$period,"user"=>$usename,
                "items"=>["informations"=>["From"=>"OPD"],'pcmi_white'=>[],"opd"=>[],"consultation"=>[],
                "medicines"=>[],"laboratoire"=>[],"soins"=>[],"hospitalisation"=>[],"ambulance"=>[],
                "consomables"=>[],"diagnostic"=>[],"verification"=>[]]];
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
    
                $cache=$link -> query("UPDATE `evaluations_old` SET `cache`=1 WHERE client_id=$id AND date='$dt1'");
    
            }
        }
        echo '<h2 style="margin: 40px;">You have created '.$dt1.' OPD Register JSON Successfully</h2>';
    }