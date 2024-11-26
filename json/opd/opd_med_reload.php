<?php 
    ini_set('memory_limit', '5000M');
    ini_set('max_execution_time', 0); 
    error_reporting(1|0);
    
    $medecines = json_decode(file_get_contents('../../../database/opd_medecine.json'));
    foreach($medecines as $medoc):endforeach;
    $deal_done=$_GET['medoc'];
    $deal=$medoc->id+1;
    $percent=100*$deal/$deal_done;
    echo'<html><head>';
    if($deal_done != $deal){
        echo '<meta http-equiv="refresh" content="1" ></head><body>';

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px;box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">You are downloading data from database to Json you reach: <b style="color:blue">'. $medoc->id.'</b> orders</h2>';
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
        if($medoc->id==1)
        $k=2;
        else
        $k=$medoc->regis+50;
    }
    else{

        echo ' 
        <div style="background:whitesmoke;width: 900px;heigth: 60px;margin: 40px; box-shadow: 0px 0px 4px #888888; border-radius:5px;">

            <h2 style="margin: 40px;">Umaze kwinjiza aba Client muri Json <i style="color:blue">'. $medoc->id.'</i> </h2>';
            if($percent=100){
                echo'<div style="background:green;width: '.$percent.'%;margin-top: 40px;margin-left: 1px;margin-right: 2px;height: 30px;">&nbsp;<br> </div>';
                echo'<br><br><br><b>DEAL DONE</b>';
            }
        '</div>
        ';
        $k=$medoc->regis+10;

    }

    '</body></html>';
    
    include '../../link.php';
    require '../orders.class.php';

    $start=microtime(true);
 
        $i=0;
        // echo$k=$medoc->id+10;
        echo'<br>';
        $incre=10; 
        
        $query_consult = $link -> query("SELECT order_id,client_id,item, type, 
        quantity, unityp, date, insured, user,time,cases FROM orders WHERE 
        type='med' AND period='august-2022' LIMIT 50 OFFSET $k");
        if($query_consult->num_rows>0){
            while($row_consult=$query_consult->fetch_assoc()){ 

                $i++;
                $id=$row_consult['client_id'];
                $type=$row_consult['type'];
                $oid=$row_consult['order_id']; 
                $qtty=$row_consult['quantity'];
                $tarif=$row_consult['unityp'];
                $prod_idd=$row_consult['item'];
                $query_med = "SELECT description  FROM products WHERE prod_id=$prod_idd";
                $ret_val_med = mysqli_query($link, $query_med);
                if (!$ret_val_med) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_med = mysqli_fetch_array($ret_val_med, MYSQLI_ASSOC)) {
                    $prod=$row_med['description'];
                }
                $date=$row_consult['date'];
                $cases=$row_consult['cases'];
                $insured=$row_consult['insured'];
                $uid=$row_consult['user'];
                $period=date('F-Y',strtotime($date));

                $query_pos = "SELECT posologie FROM posologie WHERE prod_id='$prod_idd' AND client_id='$id' AND date='$date'";
                $ret_val_pos = mysqli_query($link, $query_pos);
                if (!$ret_val_pos) {	die('Could not get data: ' . mysqli_error($link));	}
                while ($row_pos = mysqli_fetch_array($ret_val_pos, MYSQLI_ASSOC)) {
                    $posol=$row_pos['posologie'];
                }
                // "count_numb"=>$num,

                $data=["id"=>$i,"client_id"=>$id,"med_type"=>$type,"order_id"=>$oid,"med_u_p"=>$tarif,
                "med_quantity"=>$qtty,"posologie"=>$posol,"med_item"=>$prod,"cases"=>$cases,
                "period"=>$period,"date"=>$date,"insured"=>$insured,"user"=>$uid,"regis"=>$k];
                
                $cache=$link -> query("UPDATE `orders` SET `cache`=1 WHERE order_id=$oid ");

                $client = new Reports('../../../database/opd_medecine.json');
                $client->insertNewClient($data);
            }
        } 



