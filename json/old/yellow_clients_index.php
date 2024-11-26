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
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'yellow_register.json';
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
            echo 'YELLOW REGISTER DELETED!';
        }
        else
        {
            echo file_get_contents("../../database/yellow_register.json");
        }
    }
    else
    {
        $i=0;
        $query_client = $link -> query("SELECT DISTINCT evaluations_yellow.client_id,insurance,chef,
        sex,sector,categorie,beneficiary,insurance_code,cellule,village,famille,department_aff,
        TIMESTAMPDIFF(MONTH,clients.age,evaluations_yellow.date) AS age,evaluations_yellow.date,
        evaluations_yellow.user_id FROM evaluations_yellow,clients 
        WHERE evaluations_yellow.client_id=clients.client_id AND  evaluations_yellow.date 
        BETWEEN '2022-08-01' AND '2022-08-30' ORDER BY evaluations_yellow.date");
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
                $user=$row_client['user_id'];
                $dep=$row_client['department_aff'];                
                
                // $date=$row_client['date'];
                $today=date('Y-m-d');
                $period=date('F-Y',strtotime($date));
                $from="YELLOW";

                    $query_user = "SELECT fullname,signature FROM users WHERE id=$user";
                    $ret_val_user = mysqli_query($link, $query_user);
                    if (!$ret_val_user) {	die('Could not get data: ' . mysqli_error($link));	}
                    while ($row_user = mysqli_fetch_array($ret_val_user, MYSQLI_ASSOC)) {
                        $use=$row_user['fullname'];
                        $sig=$row_user['signature'];
                    }
                
                $dat[]=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"user"=>$use,"signature"=>$sig,"items"=>["informations"=>["From"=>$from],'pcmi_yellow'=>[],"consultation"=>[]
                ,"medicines"=>[],"laboratoire"=>[],"soins"=>[],"hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],"verification"=>[]]];
                
                $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
            }
        } 
    }