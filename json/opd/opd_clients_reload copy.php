<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $clt1 = json_decode(file_get_contents('../../../database/opd_register.json'));
    foreach($clt1 as $dn):endforeach;
    $deal_done=$_GET['don'];
    echo $deal=$dn->id;
    $percent=100*$deal/$deal_done;
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $consult->id.'</i> </h2>';
            if($percent<=10){
                echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=10 && $percent<=30){
                echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=30 && $percent<=50){
                echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=50 && $percent<=80){
                echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=80 && $percent<=95){
                echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            }

        '</div>
        ';
        if($dn->id==1)
        $k=2;
        else
        $k=$dn->regis+10;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $dn->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$dn->regis+10;

    }

    '</body></html>';
    
    include '../../link.php';
    require('../pcmi_temp.class.php');
    require '../pcmi/report.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo$k=$dn->id+10;
        echo'<br>';
        $incre=10; 

        $query_client = $link -> query("SELECT DISTINCT evaluations_old.client_id,insurance,chef,sex,sector,categorie,
        beneficiary,insurance_code,cellule,village,famille,department_aff,TIMESTAMPDIFF(YEAR,clients.age,evaluations_old.date) AS age,
        evaluations_old.date FROM evaluations_old,clients WHERE evaluations_old.client_id=clients.client_id AND 
        evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-30' ORDER BY evaluations_old.date LIMIT $incre OFFSET $k");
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
                
                $data=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"items"=>["informations"=>["From"=>$from],
                'pcmi_white'=>[],"opd"=>[],"consultation"=>[],"medicines"=>[],"laboratoire"=>[],
                "soins"=>[],"hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],
                "verification"=>[]],"regis"=>$k];

                
                $cache=$link -> query("UPDATE `clients` SET `cache_opd`=1 WHERE client_id=$id ");
                $client = new Reports('../../../database/opd_register.json');
                $client->insertNewClient($data);
            }
        } 



