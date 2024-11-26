<?php
    $cashFile = '../../../database'.DIRECTORY_SEPARATOR.'yellow.json'; 
    if(file_exists($cashFile))
    {

        $a = file_get_contents('../../../database/yellow.json');
        $b = file_get_contents('../../../database/yellow_register.json');
    
        echo $merg=json_encode(array_merge(json_decode($a, true),json_decode($b, true)));

    }
    else{
        
        $i=0;

        $cltt = json_decode(file_get_contents('../../../database/yellow_clients.json'));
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
                "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>[["From"=>"yellow"]],
                'yellow_white'=>[],"opd"=>[],'consultation'=>[],"medicines"=>[],"soins"=>[],"hospitalisation"=>[],
                "laboratoire"=>[],"ambulance"=>[],"consommable"=>[],"verification"=>[],"users"=>[]]];
                
                $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
                $fh = fopen($cashFile, 'w');
                fwrite($fh,$json);
                fclose($fh);
                echo $json;
                 echo'';
            }
            // $client = new Reports('../../database/register.json');
            // $client->insertNewClient($data);
        }
    }


?>