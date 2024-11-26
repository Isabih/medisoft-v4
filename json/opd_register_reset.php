<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    include '../link.php';
    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'opd_register.json';
    $i=0;
    $k=0;
    
    // $data = array(); 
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
            echo 'OPD REGISTER CLIENTS LIST DELETED!';
            // $cache=$link -> query("UPDATE `clients` SET `cache_opd`= 0");
        }
        else
        {
            echo file_get_contents("../../database/opd_register.json");
        }
    }
    else
    {
        $i=0;

        $query1 = $link -> query("SELECT DISTINCT evaluations_old.client_id,insurance,chef,sex,sector,
        categorie,beneficiary,insurance_code,cellule,village,famille,department_aff,
        TIMESTAMPDIFF(YEAR,clients.age,evaluations_old.date) AS age,evaluations_old.date 
        FROM evaluations_old,clients WHERE evaluations_old.client_id=clients.client_id 
        AND evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-30' LIMIT 1 OFFSET 0");
        if($query1->num_rows>0){
            while($row_client=$query1->fetch_assoc()){
                $i++;
                $id = $row_client['client_id'];
                $bene=$row_client['beneficiary'];
                $cat=$row_client['categorie'];
                $age=$row_client['age'];
                $insurance_code=$row_client['insurance_code'];
                $sex=$row_client['sex'];
                $chef=$row_client['chef'];
                $sector2=$row_client['sector'];
                $query_sector = $link -> query("SELECT section FROM sector WHERE sector_code=$sector2");
                while($row_sector=$query_sector->fetch_assoc()){
                    $sector=$row_sector['section'];
                }
                $cellule=$row_client['cellule'];
                $village=$row_client['village'];
                $famile=$row_client['famille'];
                $insurance=$row_client['insurance'];
                $date=$row_client['date'];
                $user=$row_client['user_id'];
                $dep=$row_client['department_aff'];                
                $today=date('Y-m-d');
                $period=date('F-Y',strtotime($date));   
            
                $dat[]=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,
                "chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>[["From"=>"OPD"]],
                'pcmi_white'=>[],"opd"=>[],"consultation"=>[],"medicines"=>[],"laboratoire"=>[],"soins"=>[],
                "hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],"verification"=>[]],
                "regis"=>1];           
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
                // break;
            }
        }
    }
?>
        
    
    