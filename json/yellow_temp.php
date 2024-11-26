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
            echo'<h4>You have DELETED YELLOW Register</h4>';
        }
        else
        {
            echo file_get_contents("../../database/yellow_register.json");
        }
    }
    else
    {
        $i=0;

        $cltt = json_decode(file_get_contents('../../database/yellow_clients.json'));

        foreach($cltt as $pcm){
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
            $user=$pcm->user; 
            $period=date('F-Y',strtotime($date)); 
            
            $data[]=["id"=>$i,"client_id"=> $cl_id,"day"=>$today,"insurance"=>$insurance,
            "chef"=>$chef,"bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
            "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
            "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"user"=>$user,
            "items"=>["informations"=>[["From"=>"YELLOW"]],
            'pcmi_white'=>[],"opd"=>[],'pcmi_yellow'=>[],'consultation'=>[],"medicines"=>[],"soins"=>[],
            "hospitalisation"=>[],"laboratoire"=>[],"ambulance"=>[],"consommable"=>[],"verification"=>[]]];
            
            $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
            
            // $client = new PCMI('../../database/register.json');
            // $client->insertNewOPD($data);
        }
        echo '<h4>You have created YELLOW Register </h4>';
    }
    
    $clt = json_decode(file_get_contents('../../database/yellow_register.json'));
    $eval = json_decode(file_get_contents('../../database/evaluations_yellow.json'));
    $labo = json_decode(file_get_contents('../../database/yellow_laboratoire.json'));
    $medecal = json_decode(file_get_contents('../../database/yellow_medecine.json'));
    $diags = json_decode(file_get_contents('../../database/yellow_diagnostic.json'));
    foreach($clt as $pcmi){
        
        $time = date('Y-m-d H:i:s');
        $code=$pcmi->client_id;
        $pcmi = new Pcmi('../../database/yellow_register.json');
        
        if(file_exists($cashFile)){ 
            
            ///////////OPD////////////
            
            foreach($eval as $pc):
                $client_pcmi= $pc->client_id;
                $name_pcmi= $pc->pcmid;
                $value_pcmi= $pc->value;
                $comment_pcmi= $pc->comment;
                $da= $pc->date;
                $user_id_pcmi= $pc->user;
                if($client_pcmi==$code){
                    
                    $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user"=>$user_id_pcmi];
                    $data=['yellow'.$name_pcmi=>[$data1]];
                    $pcmi->updatepcmi_temp($client_pcmi,'pcmi_yellow',$da,$data);
                }
            endforeach;

            // /////////////medicines////////

            foreach($medecal as $med):
                $client_pcmi= $med->client_id;
                $type= $med->med_type;
                $oid=$med->med_order_id;
                $tarif=$med->med_u_p;
                $prod=$med->med_item;
                $qtty=$med->med_quantity;
                $posol=$med->posologie;
                $date=$med->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$med->cases;
                $insured=$med->insured;
                $uid=$med->user;

                if($client_pcmi==$code){

                    $data=["med_type"=>$type,"med_order_id"=>$oid,"med_u_p"=>$tarif,
                    "med_quantity"=>$qtty,"posologie"=>$posol,"med_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    $pcmi->updateorders_temp($client_pcmi,'medicines',$date,$data);
                }
            endforeach;
            
            // ///////////laboratoire////////
            
            foreach($labo as $lab):
                $client_pcmi= $lab->client_id;
                $type= $lab->lab_type;
                $oid=$lab->lab_order_id;
                $tarif=$lab->lab_u_p;
                $prod=$lab->lab_item;
                $res=$lab->result;
                $cmt=$lab->comment;
                $date=$lab->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$lab->cases;
                $insured=$lab->insured;
                $uid=$lab->user;
                
                if($client_pcmi==$code){
                    
                    $data=["lab_type"=>$type,"lab_order_id"=>$oid,"lab_u_p"=>$tarif,
                    "lab_quantity"=>1,"lab_item"=>$prod,"cases"=>$cases,"result"=>$res,"comment"=>$cmt,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    $pcmi->updateorders_temp($client_pcmi,'laboratoire',$date,$data);
                }
            endforeach;
            
            // ///////////diagnostics////////
            
            foreach($diags as $diag):
                $client= $diag->client_id;
                $main= $diag->main_diag_id;
                $sec=$diag->sec_diag_id;
                $diag=$diag->diagnostic;                
                $ref=$diag->ref;                
                $date=$diag->date;                
                $period=$diag->$period;                
                $user=$diag->user;
                
                if($client==$code){
                    
                    $data=["client_id"=>$client,"main_diag_id"=>$main,"sec_diag_id"=>$sec,
                    "diagnostic"=>$diag,"ref"=>$ref,"date"=>$date,"period"=>$period,"user"=>$user];
                    
                    $pcmi->updateorders_temp($client,'diagnostic',$date,$data);
                }
            endforeach;

        }
        
    }
    
?>
        
    
    