<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    include '../link.php';
    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'register.json';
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
            echo file_get_contents("../../database/register.json");
        }
    }
    else
    {
        $i=0;

        $cltt = json_decode(file_get_contents('../../database/pcmi_clients.json'));
        foreach($cltt as $pcm){
            if($pcm->id==1){
    
                $i++;
                $id=$pcm->id;
                $cl_id=$pcm->client_id;
                $today=$pcm->day; 
                $insurance=$pcm->insurance; 
                $chef=$pcm->chef;
                $famile=$pcm->bene_insu_code;
                $bene=$pcm->bene; 
                $insurance_code=$pcm->insurance_code;
                $sex=$pcm->sex; 
                $sector=$pcm->sector; 
                $cellule=$pcm->cellule; 
                $village=$pcm->village;
                $age=$pcm->age; 
                $cat=$pcm->cat; 
                $dep=$pcm->dep;
                $date=$pcm->date; 
                $period=date('F-Y',strtotime($date)); 
                
                $data[]=["id"=>$i,"client_id"=> $cl_id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
                "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
                "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>[["From"=>"PCMI"]],
                'pcmi_white'=>[],"opd"=>[],'consultation'=>[],"medicines"=>[],"soins"=>[],"hospitalisation"=>[],
                "laboratoire"=>[],"ambulance"=>[],"consommable"=>[],"verification"=>[],"users"=>[]]];
                
                $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
                 echo'OKey';
            }
            // $client = new Reports('../../database/register.json');
            // $client->insertNewClient($data);
        }
    }
?>
        
    
    