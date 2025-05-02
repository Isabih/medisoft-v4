<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $medicament = json_decode(file_get_contents('../../../database/opd_medecine.json'));
    foreach($medicament as $medis):endforeach;
    $cltt = json_decode(file_get_contents('../../../database/opd_register.json'));
    $orders = json_decode(file_get_contents('../../../database/orders.json'));
    
    $deal_done=$_GET['don'];
    $deal=$medis->id;
    $percent=100*$deal/$deal_done;
    $k=0;
    echo'<html><head>';
    if($deal_done >= $deal){
        // foreach($cltt as $pcm):
        //     $k=$pcm->id ;
        // endforeach;
        // echo $k=62+10;
        echo '<meta http-equiv="refresh" content="1" ></head><body>';
        
        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">
        
        <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $medis->id.'</i> </h2>';
        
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
        // foreach($cltt as $regis):
        //     if($regis->id==2)
        //     {
            //         $kkk=$regis->id;
            //         '<br>';
            
            //     }
            //     else
            //     {
                //          $kk=$regis->id+50;
                //         'else <br>';
                //     }
                
                // endforeach;
                // echo $kkk;
                // if($deal_done>$k){echo $kk=$k+9;}
                
        if($deal==1)
        {$k=2 ;}
        else
        {$k=$medis->id+1;}
    }
    else{
        
        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">
        
        <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $medis->id.'</i> </h2>';
        if($percent=100){
            echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
            echo'<br><br><br><b>DEAL DONE</b>';
        }
        '</div>
        ';
        $k=$medis->id+1;
        
    }
    $kk=0;
    // if(isset($_POST['refresh']))
    // {	
    //     // echo $k=62;
    //     $k+50;
    //     echo '<br><br><h4 style="margin:20px">you have refreshed</h4>';
    //     if($k==$medis->id){
    //         echo $k=$medis->id+100;
    //     }else
    //     echo $k;
    // }
    
    // echo '<br><div>
    //     <form method="POST" action="opd_med_reload.php?don='.$deal_done.'">';
    //     if($k==$medis->id){
    //         '<input type="text" name="insurance" value="PRIVE" />';  
    //     }
    // echo'<button type="submit" name="refresh" style="background:salmon;margin:20px">Refresh</button>
    //     </form>
    // </div>';
    '</body></html>';
    
    include '../../link.php';
    require('../pcmi_temp.class.php');
    require '../pcmi/report.class.php';
    
    $start=microtime(true);
    echo'<br>';
    $i=0;
    
    foreach($cltt as $pcm){
        $i++;
        if($pcm->id==2)
        {$kk=$pcm->id ;}
        else
        {
            if ($pcm->id == ($kk-10)){ //  
                $code=$pcm->client_id;
                $da=$pcm->date;
                $i++;
                foreach($orders as $order){
                    if($order->type=="med" && $order->client_id == $code && $order->date == $da){
                        
                        $i++;
                        $id=$order->client_id;
                        $type=$order->type;
                        $oid=$order->order_id;
                        $tarif=$order->unityp;
                        $prod=$order->item;
                        $date=$order->date;
                        $cases=$order->cases;
                        $insured=$order->insured;
                        $uid=$order->user;
                        $period=date('F-Y',strtotime($date));
                        
                        $data=["id"=>$i,"client_id"=>$id,"cons_type"=>$type,"cons_order_id"=>$oid,
                        "cons_u_p"=>$tarif,"cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases, 
                        "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>$k];
                        
                        // $cache=$link -> query("UPDATE `orders` SET `cache`= 1 WHERE client_id = $id ");
                        
                        $client = new Reports('../../../database/opd_medecine.json');
                        $client->insertNewClient($data);
                        
                    } 
                }
            }
            $kk=$pcm->id+10 ;
            // echo ($kk-10).'--'.$pcm->id.'<br>';
        } 
    }