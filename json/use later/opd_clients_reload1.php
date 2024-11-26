<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    include '../../link.php';
    require('../pcmi_temp.class.php');

    $query_client = "SELECT count(DISTINCT evaluations_old.client_id) as done FROM evaluations_old,clients 
    WHERE evaluations_old.client_id=clients.client_id and clients.cache_opd = 0";
    $ret_val_client = mysqli_query($link, $query_client);
    if (!$ret_val_client) {	die('Could not get data: ' . mysqli_error($link));	}
    while ($row_client = mysqli_fetch_array($ret_val_client, MYSQLI_ASSOC)) {
        $done=$row_client['done'];
    }

    $clt1 = json_decode(file_get_contents('../../../database/opd_register.json'));
    foreach($clt1 as $dn):endforeach;

    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>';
    // '.$d.'
    echo '</html>';

    $start=microtime(true);
    
    $cashFile ='../../../database'.DIRECTORY_SEPARATOR. 'opd_register.json';
    $i=0;
    $k=0;
    
    $data = array(); 
    if(file_exists($cashFile))
    {
        echo $done;
        echo'<br>';
        echo $dn->regis;
        $i=0;
        $query_client = $link -> query("SELECT DISTINCT evaluations_old.client_id,insurance,chef,sex,sector,categorie,
        beneficiary,insurance_code,cellule,village,famille,department_aff,TIMESTAMPDIFF(YEAR,clients.age,evaluations_old.date) AS age,
        evaluations_old.date FROM evaluations_old,clients WHERE evaluations_old.client_id=clients.client_id AND 
        evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-30' ORDER BY evaluations_old.date limit 15");
        if($query_client->num_rows>0){
            while($row_client=$query_client->fetch_assoc()){
                $i++;
                $d++;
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
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"items"=>["informations"=>["From"=>$from],'pcmi_white'=>[],"opd"=>[],"consultation"=>[]
                ,"medicines"=>[],"laboratoire"=>[],"soins"=>[],"hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],"verification"=>[]]];
                
                // $cache=$link -> query("UPDATE `clients` SET `cache_opd`=1 WHERE client_id=$id ");
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                // echo $json;
            }
        } 
    }