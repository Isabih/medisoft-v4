<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $clt1 = json_decode(file_get_contents('../../database/opd_register.json'));
    foreach($clt1 as $dn):endforeach;
    $deal_done=$_GET['don'];
    $deal=$dn->id;
    echo'<br>';
    $percent=100*$deal/$deal_done;
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $dn->id.'</i> </h2>';
            if($percent<=10){
            echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b>'.round($percent) .'%</b>';}
            if($percent>=10 && $percent<=30){
            echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b>'.round($percent) .'%</b>';}
            if($percent>=30 && $percent<=50){
            echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b>'.round($percent) .'%</b>';}
            if($percent>=50 && $percent<=80){
            echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b>'.round($percent) .'%</b>';}
            if($percent>=80 && $percent<=95){
            echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b style="text-align:center">'.round($percent) .'%</b>';}
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b style="left:50%;">'.round($percent) .'%</b>';}

        '</div>
        ';
    
        // foreach($clt1 as $dn):
        
        //     if($dn->regis == 1){
    
        //         echo'<br>';
        //         echo $int_one=$dn->regis;
        //         echo'<br>';
        //         echo $int_two=$dn->regis+2;
        //         echo'<br>';
        //         echo $dn->regis.'id';
        //     }
        //     if($dn->regis == 2){
    
        //         echo'<br>';
        //         echo $int_one=$dn->regis;
        //         echo $int_two=$dn->regis +3;
    
        //     }
            
        // endforeach;

        // echo $k=$dn->id+10;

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
    
    include '../link.php';
    require('pcmi_temp.class.php');
    $start=microtime(true);
    
    $cashFile ='../../database'.DIRECTORY_SEPARATOR. 'opd_register.json';
    $i=0;
    $k=0;
    
    echo $int_one.'{==} =)';

    $clt = json_decode(file_get_contents('../../database/opd_register.json'));
    $eval = json_decode(file_get_contents('../../database/evaluations_old.json'));
    $order = json_decode(file_get_contents('../../database/orders.json'));
    $consum = json_decode(file_get_contents('../../database/opd_consumable.json'));
    $labo = json_decode(file_get_contents('../../database/opd_laboratoire.json'));
    $hospit = json_decode(file_get_contents('../../database/opd_hospitalisation.json'));
    $soin = json_decode(file_get_contents('../../database/opd_soins.json'));
    $medecal = json_decode(file_get_contents('../../database/opd_medecine.json'));
    $users = json_decode(file_get_contents('../../database/users.json'));
    $diags = json_decode(file_get_contents('../../database/opd_diagnostic.json'));
 
    foreach($clt as $pcmi){

        $time = date('Y-m-d H:i:s');
        $code=$pcmi->client_id;
        $da=$pcm->date;
        $pcmi = new Pcmi('../../database/opd_register.json');
        
        if(file_exists($cashFile)){
            
            ///////////OPD////////////
            
            foreach($eval as $pc):
                $client_pcmi= $pc->client_id;
                $name_pcmi= $pc->indicator_id;
                $value_pcmi= $pc->value;
                $comment_pcmi= $pc->comment;
                $da= $pc->date;
                $user_id_pcmi= $pc->user;
                    if($client_pcmi==$code){ 

                        $data1=["indicator_id"=>$name_pcmi,"value"=>$value_pcmi,
                        "comment"=>$comment_pcmi, "date"=>$da,"user"=>$user_id_pcmi];
                        $data=['opd'.$name_pcmi=>[$data1]];
                        $pcmi->updatepcmi_temp($client_pcmi,'opd',$da,$int_one,$int_two,$data);
                    }
            endforeach;
            
            // /////////////Consultation//////////////////

            foreach($soin as $soins):
                $client_pcmi= $soins->client_id;
                $type= $soins->act_med_type;
                $oid=$soins->act_med_order_id;
                $tarif=$soins->act_med_u_p;
                $prod=$soins->act_med_item;
                $date=$soins->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$soins->cases;
                $insured=$soins->insured;
                $uid=$soins->user;
                
                if($order->type=="consultation" && $order->client_id == $code && $order->date == $da){
                    
                    $data=["act_med_type"=>$type,"act_med_order_id"=>$oid,"act_med_u_p"=>$tarif,
                    "act_med_quantity"=>1,"act_med_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    $pcmi->updateorders_temp($client_pcmi,'consultation',$date,$int_one,$int_two,$data);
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
                    
                    $pcmi->updateorders_temp($client_pcmi,'medicines',$date,$int_one,$int_two,$data);
                }
            endforeach;

            // /////////////soins////////
            
            foreach($soin as $soins):
                $client_pcmi= $soins->client_id;
                $type= $soins->act_med_type;
                $oid=$soins->act_med_order_id;
                $tarif=$soins->act_med_u_p;
                $prod=$soins->act_med_item;
                $date=$soins->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$soins->cases;
                $insured=$soins->insured;
                $uid=$soins->user;
                
                if($client_pcmi==$code){
                    
                    $data=["act_med_type"=>$type,"act_med_order_id"=>$oid,"act_med_u_p"=>$tarif,
                    "act_med_quantity"=>1,"act_med_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    // $pcmi->updateorders_temp($client_pcmi,'soins',$date,$data);
                }
            endforeach;

            // /////////////hospitalisation/////////////////

            foreach($hospit as $hosp):
                $client_pcmi= $hosp->client_id;
                $type= $hosp->hosp_type;
                $oid=$hosp->hosp_order_id;
                $tarif=$hosp->hosp_u_p;
                $prod=$hosp->hosp_item;
                $date=$hosp->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$hosp->cases;
                $insured=$hosp->insured;
                $uid=$hosp->user;
                
                if($client_pcmi==$code){
                    
                    $data=["hosp_type"=>$type,"hosp_order_id"=>$oid,"hosp_u_p"=>$tarif,
                    "hosp_quantity"=>1,"hosp_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    // $pcmi->updateorders_temp($client_pcmi,'hospitalisation',$date,$data);
                }
            endforeach;
            
            // ///////////consomables////////
            foreach($consum as $conso):
                $client_pcmi= $conso->client_id;
                $type= $conso->conso_type;
                $oid=$conso->conso_order_id;
                $tarif=$conso->conso_u_p;
                $prod=$conso->conso_item;
                $date=$conso->date;
                $period=date('F-Y',strtotime($date)); 
                $cases=$conso->cases;
                $insured=$conso->insured;
                $uid=$conso->user;
                
                if($client_pcmi==$code){
                    
                    $data=["conso_type"=>$type,"conso_order_id"=>$oid,"conso_u_p"=>$tarif,
                    "conso_quantity"=>1,"conso_item"=>$prod,"cases"=>$cases,
                    "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid];
                    
                    // $pcmi->updateorders_temp($client_pcmi,'consomables',$date,$data);
                }
            endforeach;
            // /////////////////ambulance////////////// 
              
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
                    
                    // $pcmi->updateorders_temp($client_pcmi,'laboratoire',$date,$data);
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

                    $data=["client_id"=>$client,"main_diag_id"=>$main,"sec_diag_id"=>$sec,"diagnostic"=>$diag,"ref"=>$ref,"date"=>$date,"period"=>$period,"user"=>$user];
                    
                    // $pcmi->updateorders_temp($client,'diagnostic',$date,$data);
                }
            endforeach;

            /////////////Users////////
            
            foreach($user as $users):
                $client_pcmi= $users->client_id;
                if($client_pcmi==$code){
                    
                    // $pcmi->updatepcmi_temp($client_pcmi,'users',$date,$data);
                }
                
            endforeach;
        }
        
    }
    
?>
        
    
    