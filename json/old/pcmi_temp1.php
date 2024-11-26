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
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'register.json';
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
        }
        else
        {
            echo file_get_contents("../../database/register.json");
        }
    }
    else
    {
        $i=0;

        $cltt = json_decode(file_get_contents('../../database/pcmi_register.json'));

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
            $period=date('F-Y',strtotime($date)); 
            
            $dat[]=["id"=>$i,"client_id"=> $cl_id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
            "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
            "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
            "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>[["From"=>"PCMI"]],'pcmi_white'=>[],"opd"=>[],'consultation'=>[]
            ,"medicines"=>[],"soins"=>[],"hospitalisation"=>[],"laboratoire"=>[],"ambulance"=>[],"consommable"=>[],"verification"=>[],"users"=>[]]];
            
            $json = json_encode($dat,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
            echo $json;
        }
    } 
    
    
    $clt = json_decode(file_get_contents('../../database/register.json'));
    $eval = json_decode(file_get_contents('../../database/evaluations.json'));
    $consul = json_decode(file_get_contents('../../database/pcmi_consult.json'));
    $conso = json_decode(file_get_contents('../../database/pcmi_consumable.json'));
    $labo = json_decode(file_get_contents('../../database/pcmi_laboratoire.json'));
    $hosp = json_decode(file_get_contents('../../database/pcmi_hospitalisation.json'));
    $soin = json_decode(file_get_contents('../../database/pcmi_soins.json'));
    $medecal = json_decode(file_get_contents('../../database/pcmi_medecine.json'));
    $user = json_decode(file_get_contents('../../database/users.json'));
    foreach($clt as $pcmi){
        
        $time = date('Y-m-d H:i:s');
        $code=$pcmi->client_id;
        $clt = new Pcmi('../../database/register.json');
        
        if(file_exists($cashFile)){
            
            ///////////PCMI////////////
            
            foreach($eval as $pc):

                $client_pcmi= $pc->client_id;
                $name_pcmi= $pc->pcmid;
                $value_pcmi= $pc->value;
                $comment_pcmi= $pc->comment;
                $da= $pc->date;
                $user_id_pcmi= $pc->user;

                if($client_pcmi==$code){

                    $data1=["pcmid"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,"date"=>$da,"user"=>$user_id_pcmi];
                    $data=['pcmi'.$name_pcmi=>[$data1]];
                    $clt->updatepcmi_temp($client_pcmi,'pcmi_white',$da,$data);
                }
            endforeach;

            
            /////////////Consultation//////////////////

            // foreach($consul as $consult):
            //     $client_pcmi= $consult->client_id;
            //     $type= $consult->cons_type;
            //     $oid=$consult->cons_order_id;
            //     $tarif=$consult->cons_u_p;
            //     $prod=$consult->cons_item;
            //     $date=$consult->date;
            //     $period=date('F-Y',strtotime($date)); 
            //     $cases=$consult->cases;
            //     $insured=$consult->insured;
            //     $uid=$consult->user;

            //     if($client_pcmi==$code){

            //         $data=[["cons_type"=>$type,"cons_order_id"=>$oid,"cons_u_p"=>$tarif,
            //         "cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
            //         "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

            //         $clt->updatepcmi_temp($client_pcmi,'consultation',$date,$data);
            //     }
            // endforeach;

            ///////////consomables////////

            // foreach($conso as $consum):
            //     $client_pcmi= $consum->client_id;
            //     $type= $consum->type;
            //     $oid=$consum->consum_id;
            //     $tarif=$consum->unityp;
            //     $prod=$consum->item;
            //     $date=$consum->date;
            //     $period=date('F-Y',strtotime($date)); 
            //     $cases=$consum->cases;
            //     $insured=$consum->insured;
            //     $uid=$consum->user;

            //     if($client_pcmi==$code){

            //         $data=[["cons_type"=>$type,"cons_order_id"=>$oid,"cons_u_p"=>$tarif,
            //         "cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
            //         "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

            //         $clt->updatepcmi_temp($client_pcmi,'consommable',$date,$data);
            //     }
            // endforeach;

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

                    $data=[["lab_type"=>$type,"lab_order_id"=>$oid,"lab_u_p"=>$tarif,
                    "lab_quantity"=>1,"lab_item"=>$prod,"cases"=>$cases,"result"=>$res,"comment"=>$cmt,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

                    $clt->updatepcmi_temp($client_pcmi,'laboratoire',$date,$data);
                }
            endforeach;

            // ///////////hospitalisation////////

            // foreach($hosp as $hospo):
            //     $client_pcmi= $hospo->client_id;
            //     $type= $hospo->type;
            //     $oid=$hospo->hospo_id;
            //     $tarif=$hospo->unityp;
            //     $prod=$hospo->item;
            //     $date=$hospo->date;
            //     $period=date('F-Y',strtotime($date)); 
            //     $cases=$hospo->cases;
            //     $insured=$hospo->insured;
            //     $uid=$hospo->user;

            //     if($client_pcmi==$code){

            //         $data=[["cons_type"=>$type,"cons_order_id"=>$oid,"cons_u_p"=>$tarif,
            //         "cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
            //         "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

            //         $clt->updatepcmi_temp($client_pcmi,'hospitalisation',$date,$data);
            //     }
            // endforeach;

            // ///////////soins////////

            // foreach($soin as $soins):
            //     $client_pcmi= $soins->client_id;
            //     $type= $soins->type;
            //     $oid=$soins->soins_id;
            //     $tarif=$soins->unityp;
            //     $prod=$soins->item;
            //     $date=$soins->date;
            //     $period=date('F-Y',strtotime($date)); 
            //     $cases=$soins->cases;
            //     $insured=$soins->insured;
            //     $uid=$soins->user;

            //     if($client_pcmi==$code){

            //         $data=[["cons_type"=>$type,"cons_order_id"=>$oid,"cons_u_p"=>$tarif,
            //         "cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,
            //         "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

            //         $clt->updatepcmi_temp($client_pcmi,'soins',$date,$data);
            //     }
            // endforeach;

            // ///////////Medecines////////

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

                    $data=[["med_type"=>$type,"med_order_id"=>$oid,"med_u_p"=>$tarif,
                    "med_quantity"=>$qtty,"posologie"=>$posol,"med_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid]];

                    $clt->updatepcmi_temp($client_pcmi,'medicines',$date,$data);
                }
            endforeach;

            /////////////Users////////

            foreach($user as $users):
                $client_pcmi= $users->client_id;
                if($client_pcmi==$code){

                    $clt->updatepcmi_temp($client_pcmi,'users',$date,$data);
                }

            endforeach;

        }
    }
    
    
?>
        
    
    