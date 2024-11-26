<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
    </html>';

    $eval_old = json_decode(file_get_contents('../../../database/evaluations_old.json'));
    $clt = json_decode(file_get_contents('../../../database/clients.json'));
    
    include '../../link.php';
    require('../pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'opd_clients.json';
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
            echo '<h2 style="margin: 40px;">You have deleted all data from OPD Register Json and reseted cache_opd for all clients to 0 </h2>';
            // $cache=$link -> query("UPDATE `clients` SET `cache_opd`= 0");

        }
        else
        {
            echo file_get_contents("../../../database/opd_clients.json");
        }
    }
    else
    { 
        $i=0;
        $query_client = $link -> query("SELECT DISTINCT evaluations_old.client_id,insurance,chef,sex,sector,categorie,
        beneficiary,insurance_code,cellule,village,famille,department_aff,TIMESTAMPDIFF(YEAR,clients.age,evaluations_old.date) AS age,
        evaluations_old.date FROM evaluations_old,clients WHERE evaluations_old.client_id=clients.client_id AND 
        evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-31' ORDER BY evaluations_old.date limit 1 ");
        if($query_client->num_rows>0){
            while($row_client=$query_client->fetch_assoc()){
                $i++;
                $id = $row_client['client_id'];
                $bene=$row_client['beneficiary'];
                $cat=$row_client['categorie'];
                $age=$row_client['age'];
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
                $date=$row_client['date'];
                $dep=$row_client['department_aff'];
                $today=date('Y-m-d');
                $from="OPD";
                
                $dat[]=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"items"=>["informations"=>["From"=>$from],
                'pcmi_white'=>[],"opd"=>[],"consultation"=>[],"medicines"=>[],"laboratoire"=>[],
                "soins"=>[],"hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],
                "verification"=>[]],"regis"=>61];
                
                $cache=$link -> query("UPDATE `clients` SET `cache_opd`=1 WHERE client_id=$id ");
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                // echo $json;
            }
        } 

        echo '<h2 style="margin: 40px;">You have created OPD Register JSON Successfully</h2>';
    }