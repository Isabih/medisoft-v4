<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'opd_register.json';
    $clt1 = json_decode(file_get_contents('../../database/opd_register.json'));
    if(file_exists($cashFile))
    {
        foreach($clt1 as $dn):endforeach;
        $deal_done=6000;
        // $deal_done=$_GET['don'];
        $deal=$dn->id;
        echo'<br>';
        $percent=100*$deal/$deal_done;
        echo'<html><head>';
        if($deal_done != $deal)
        {
            echo '<meta http-equiv="refresh" content="" ></head><body>';
            
            echo ' 
            <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">
            
            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $dn->id.'</i> </h2>';
            if($percent<=10){
                echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>'.round($percent) .'%</b>';
            }
            if($percent>=10 && $percent<=30){
                echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>'.round($percent) .'%</b>';
            }
            if($percent>=30 && $percent<=50){
                echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>'.round($percent) .'%</b>';
            }
            if($percent>=50 && $percent<=80){
                echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>'.round($percent) .'%</b>';
            }
            if($percent>=80 && $percent<=95){
                echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b style="text-align:center">'.round($percent) .'%</b>';
            }
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b style="left:50%;">'.round($percent) .'%</b>';
            }
        '</div>
        ';
    
        if($dn->id==1)
        $k=1;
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
}
    include '../link.php';
    require('pcmi_temp.class.php');
    // require 'pcmi/report.class.php';

    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'opd_register.json';
    $i=0;
    // $k=2; 
    echo $k;                              
    if(file_exists($cashFile))
    {            

        $cltt = json_decode(file_get_contents('../../database/opd_clients.json'));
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
                
            $data[]=["id"=>$i,"client_id"=> $cl_id,"day"=>$today,"insurance"=>$insurance,"chef"=>$chef,
            "bene_insu_code"=>$famile,"bene"=>$bene,"insurance_code"=>$insurance_code,
            "sex"=>$sex,"sector"=>$sector,"cellule"=>$cellule,"village"=>$village,"age"=>$age,
            "cat"=>$cat,"dep"=>$dep,"date"=>$date,"period"=>$period,"items"=>["informations"=>["From"=>"OPD"],
            'pcmi_white'=>[],"opd"=>[],"consultation"=>[],"medicines"=>[],"laboratoire"=>[],"soins"=>[],
            "hospitalisation"=>[],"ambulance"=>[],"consomables"=>[],"diagnostic"=>[],"verification"=>[]],
            ];
            $json = json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            $fh = fopen($cashFile, 'w');
            fwrite($fh,$json);
            fclose($fh);
        }
            
        $clt = json_decode(file_get_contents('../../database/opd_register.json'));
        $eval = json_decode(file_get_contents('../../database/evaluations_old.json'));
        $diags = json_decode(file_get_contents('../../database/opd_diagnostic.json'));
        $labo = json_decode(file_get_contents('../../database/opd_laboratoire.json'));
        $medecal = json_decode(file_get_contents('../../database/opd_medecine.json'));
        
        foreach($clt as $pcmi){
            
            $time = date('Y-m-d H:i:s');
            $code=$pcmi->client_id;
            $date=$pcmi->date;
            
            $pcmi = new Pcmi('../../database/opd_register.json');
            
            
            ///////////OPD////////////
            
            foreach($eval as $pc):
                $client_pcmi= $pc->client_id;
                $name_pcmi= $pc->indicator_id;
                $value_pcmi= $pc->value;
                $comment_pcmi= $pc->comment;
                $da= $pc->date;
                $user_id_pcmi= $pc->user;
                if($client_pcmi==$code){ 
                    
                    $data1=["indicator_id"=>$name_pcmi,"value"=>$value_pcmi,"comment"=>$comment_pcmi,
                    "date"=>$da,"user"=>$user_id_pcmi,"client_id"=>$client_pcmi];
                    $data=['opd'.$name_pcmi=>[$data1]];
                    $pcmi->updatepcmi_temp($client_pcmi,'opd',$da,$data);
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
        
            
            // ////////////////laboratoire////////////
            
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
        
    
    