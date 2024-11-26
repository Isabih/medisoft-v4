<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $consu = json_decode(file_get_contents('../../../database/opd_consult.json'));
    foreach($consu as $consult):endforeach;
    $deal_done=$_GET['don'];
    $deal=$consult->id;
    $percent=100*$deal/$deal_done;
    $k=0;
    echo'<html><head>';
    if($deal_done != $deal){

        echo '<meta http-equiv="refresh" content="" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $consult->id.'</i> </h2>';
            if($percent<=10){
            echo'<div style="background:red;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            // echo'<br><br><br><b>'.round($percent) .'%</b>';
            }
            if($percent>=10 && $percent<=30){
            echo'<div style="background:salmon;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            // echo'<br><br><br><b>'.round($percent) .'%</b>';
        }
            if($percent>=30 && $percent<=50){
            echo'<div style="background:orange;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            // echo'<br><br><br><b>'.round($percent) .'%</b>';
        }
            if($percent>=50 && $percent<=80){
            echo'<div style="background:lightgreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:#333;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            // echo'<br><br><br><b>'.round($percent) .'%</b>';
        }
            if($percent>=80 && $percent<=95){
            echo'<div style="background:seagreen;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
            // echo'<br><br><br><b style="text-align:center">'.round($percent) .'%</b>';
        }
            if($percent>=95 && $percent<=99){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px; text-align:center;color:white;">&nbsp;<b syle="color:white"><br>'.round($percent) .'%</b> &nbsp;</div>';
                // echo'<br><br><br><b>'.round($percent) .'%</b>';
            }

        '</div>
        ';
        if($consult->id==1)
        $k=1;
        else
        echo $k=$consult->regis+50;
        // if($deal_done>$k){echo $kk=$k+9;}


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
    $kkk=0;
    if(isset($_POST['refresh']))
    {	
        $kkk+50;
        echo '<br><br><h4 style="margin:20px">you have refreshed</h4>';
        if($k==$consult->regis){
            echo $k=$consult->regis+100;
        }else
        echo $k=20;
        // echo $kkk;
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
 
        $i=0;
        // echo$k=$consult->id+10;
        echo'<br>';
        $incre=10; 

        $query_consult = $link -> query("SELECT DISTINCT evaluations_old.client_id,order_id,item, type, quantity, unityp, orders.date,service 
        insured, user,time,cases FROM evaluations_old,orders WHERE evaluations_old.client_id=orders.client_id AND type='consultation' AND
        evaluations_old.date BETWEEN '2022-08-01' AND '2022-08-30' ORDER BY evaluations_old.date  LIMIT 50 OFFSET $k");
        echo $query_consult->num_rows;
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




