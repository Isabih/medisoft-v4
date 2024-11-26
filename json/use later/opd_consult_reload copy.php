<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $consu = json_decode(file_get_contents('../../../database/opd_consult.json'));
    foreach($consu as $consult):endforeach;
    $cltt = json_decode(file_get_contents('../../../database/opd_register.json'));

    $deal_done=$_GET['don'];
    $deal=$consult->id;
    $percent=100*$deal/$deal_done;
    $k=0;
    echo'<html><head>';
    if($deal_done >= $deal){
        // foreach($cltt as $pcm):
        //     $k=$pcm->regis ;
        // endforeach;
        // echo $k=62+10;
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
        // foreach($cltt as $regis):
       
        //     if($regis->regis==2)
        //     {
        //         $kkk=$regis->regis;
        //         '<br>';
        //     }
        //     else
        //     {
        //          $kk=$regis->regis+50;
        //         'else <br>';
        //     }

        // endforeach;
        // echo $kkk;
        // if($deal_done>$k){echo $kk=$k+9;}

        if($deal==1)
        {$k=2 ;}
        else
        {$k=$consult->regis+10;}
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $consult->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$consult->regis+10;

    }
    $kk=0;
    if(isset($_POST['refresh']))
    {	
        // echo $k=62;
        $k+50;
        echo '<br><br><h4 style="margin:20px">you have refreshed</h4>';
        if($k==$consult->regis){
            echo $k=$consult->regis+100;
        }else
        echo $k;
    }

    echo '<br><div>
        <form method="POST" action="opd_consult_reload.php?don='.$deal_done.'">';
        if($k==$consult->regis){
            '<input type="text" name="insurance" value="PRIVE" />';  
        }
    echo'<button type="submit" name="refresh" style="background:salmon;margin:20px">Refresh</button>
        </form>
    </div>';
    '</body></html>';
    
    include '../../link.php';
    require('../pcmi_temp.class.php');
    require '../pcmi/report.class.php';

    $start=microtime(true);
    echo'<br>';
    $i=0;

    foreach($cltt as $pcm){
        $i++;
        if($pcm->regis==2)
        {$kk=$pcm->regis ;}
        else
        {
            if ($pcm->regis == ($kk-10)){ // 
                $code=$pcm->client_id;
                $da=$pcm->date;
                // echo $pcm->client_id.'<br>';
                $query_consult = $link -> query("SELECT order_id,client_id,item, type, quantity, unityp, date, 
                insured, user,time,cases,service FROM orders WHERE type='consultation' AND client_id='$code' AND 
                date='$da' ORDER BY client_id ");
                $query_consult->num_rows;
                if($query_consult->num_rows>0 ){
                    // $k+9;
                    while($row_consult=$query_consult->fetch_assoc()){ 
                        $i++;
                        
                        $id=$row_consult['client_id'];
                        $type=$row_consult['type'];
                        $oid=$row_consult['order_id'];
                        $tarif=$row_consult['unityp'];
                        $prod=$row_consult['item'];
                        $date=$row_consult['date'];
                        $cases=$row_consult['cases'];
                        $service=$row_consult['service'];
                        $insured=$row_consult['insured'];
                        $uid=$row_consult['user'];
                        $period=date('F-Y',strtotime($date));
                        
                        $data=["id"=>$i,"client_id"=>$id,"cons_type"=>$type,"cons_order_id"=>$oid,
                        "cons_u_p"=>$tarif,"cons_quantity"=>1,"cons_item"=>$prod,"cases"=>$cases,"service"=>$service, 
                        "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>$k];
                        
                        $cache=$link -> query("UPDATE `orders` SET `cache`= 1 WHERE client_id = $id ");
            
                        $client = new Reports('../../../database/opd_consult.json');
                        $client->insertNewClient($data);
                    }
                }else{
            
                    $client = new Reports('../../../database/opd_consult.json');
            
                    $last_code= $consult->client_id;
                    $last_id= $consult->id;
            
                    $k=$consult->regis+50;
                    $client->updateregis_temp($last_code,$k,$last_id);
                }
            }
            $kk=$pcm->regis+10 ;
            // echo ($kk-10).'--'.$pcm->regis.'<br>';
        } 
    }




