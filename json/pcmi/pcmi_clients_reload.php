<?php
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    echo'<html><head>
    <meta http-equiv="refresh" content="" ></head>
        <h2 style="margin: 40px;"> 
            Ugiye Kwongera ummubare waba Client muri Json 
            <i style="color:red">nukanda Refresh</i>
        </h2>
    </html>';
    require 'report.class.php';
    include '../../link.php';
    require('../pcmi_temp.class.php');

    $start=microtime(true);

    $query_client = "SELECT count(client_id) as done FROM clients WHERE cache = 1";
    $ret_val_client = mysqli_query($link, $query_client);
    if (!$ret_val_client) {	die('Could not get data: ' . mysqli_error($link));	}
    while ($row_client = mysqli_fetch_array($ret_val_client, MYSQLI_ASSOC)) {
        $done=$row_client['done'];
        // $tot_number=$row_client['LAST_INSERT_ID(client_id)'];
    }
    $i=0;
    $kuva=$done+1;
    $kugera=$done+3;
    
    $query1 = $link -> query("SELECT DISTINCT evaluations.client_id,evaluations.date 
    FROM evaluations ORDER BY evaluations.date ASC limit $kuva,$kugera ");
    if($query1->num_rows>0)
    {
        while($row1=$query1->fetch_assoc())
        {
            $iii++;   
            $code=$row1['client_id'];
            $date = $row1['date'];
            $query = $link -> query("SELECT * FROM clients WHERE client_id=$code ");
            while($row_client=$query->fetch_assoc())
            {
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
                $dep=$row_client['department_aff'];
                $query_date = "SELECT DISTINCT date FROM evaluations WHERE client_id=$id";
                $ret_val_date = mysqli_query($link, $query_date);
                if (!$ret_val_date) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_date = mysqli_fetch_array($ret_val_date, MYSQLI_ASSOC)) {
                    $date=$row_date['date'];

                }
                $today=date('Y-m-d');
                $period=date('F-Y',strtotime($date));

                $data=["id"=>$i,"client_id"=> $id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>[["From"=>"PCMI"]],
                'pcmi_white'=>$evalu,"opd"=>[],'consultation'=>[],"medicines"=>[],"soins"=>[],"hospitalisation"=>[],
                "laboratoire"=>[],"ambulance"=>[],"consommable"=>[],"verification"=>[],"users"=>$user]];

                $cache=$link -> query("UPDATE `clients` SET `cache`=1 WHERE client_id=$id ");
            }
            $client = new Reports('../../../database/pcmi_clients.json');
            $client->insertNewClient($data);


        }
    }

    $clt1 = json_decode(file_get_contents('../../../database/pcmi_clients.json'));
    foreach($clt1 as $dn):endforeach;


    echo '<h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $dn->id.'</i> ugeze kuri tariki <i style="color:blue">'. $dn->date.'</i></h2>';
    
    echo '<div style="background:green;width: '.$done.'px;margin: 40px;height: 30px;">&nbsp;<br> </div>';